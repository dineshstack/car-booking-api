<?php

namespace App\Jobs;

use App\Enums\BookingStatus;
use App\Models\PaymentEvent;
use App\Repositories\Contracts\BookingRepository;
use App\Repositories\Contracts\PaymentEventRepository;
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
     *
     * Repositories are injected here and not in the constructor, because the
     * constructor's arguments are serialized onto the queue.
     */
    public function handle(PaymentEventRepository $paymentEvents, BookingRepository $bookings): void
    {
        DB::transaction(function () use ($paymentEvents, $bookings): void {
            $event = $paymentEvents->findAndLock($this->paymentEvent->id);

            if ($event->processed_at !== null) {
                return;
            }

            if ($event->type === PaymentEvent::PAYMENT_SUCCEEDED) {
                $this->markBookingPaid($event, $bookings);
            }

            $paymentEvents->markProcessed($event);
        });
    }

    private function markBookingPaid(PaymentEvent $event, BookingRepository $bookings): void
    {
        $paid = $bookings->transition(
            $event->booking_id,
            from: BookingStatus::payable(),
            to: BookingStatus::Paid,
        );

        if (! $paid) {
            // Paid after it was cancelled or expired: we hold the money but not the car.
            Log::warning('Payment received for a booking that cannot be marked paid; refund needed.', [
                'event_id' => $event->event_id,
                'booking_id' => $event->booking_id,
            ]);
        }
    }
}
