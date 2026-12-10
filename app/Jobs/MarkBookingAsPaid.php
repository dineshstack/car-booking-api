<?php

namespace App\Jobs;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\PaymentEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MarkBookingAsPaid implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300];

    public function __construct(public PaymentEvent $paymentEvent) {}

    /**
     * Safe to run more than once: a retried job sees processed_at and stops.
     */
    public function handle(): void
    {
        DB::transaction(function (): void {
            $event = PaymentEvent::query()->lockForUpdate()->findOrFail($this->paymentEvent->id);

            if ($event->processed_at !== null) {
                return;
            }

            if ($event->type === PaymentEvent::PAYMENT_SUCCEEDED) {
                $this->markBookingPaid($event);
            }

            $event->update(['processed_at' => now()]);
        });
    }

    private function markBookingPaid(PaymentEvent $event): void
    {
        $updated = Booking::query()
            ->whereKey($event->booking_id)
            ->whereIn('status', BookingStatus::payable())
            ->update(['status' => BookingStatus::Paid]);

        if ($updated === 0) {
            // Paid after it was cancelled or expired: we hold the money but not the car.
            Log::warning('Payment received for a booking that cannot be marked paid; refund needed.', [
                'event_id' => $event->event_id,
                'booking_id' => $event->booking_id,
            ]);
        }
    }
}
