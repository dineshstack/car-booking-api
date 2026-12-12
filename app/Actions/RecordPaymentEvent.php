<?php

namespace App\Actions;

use App\Jobs\MarkBookingAsPaid;
use App\Repositories\Contracts\PaymentEventRepository;
use Illuminate\Support\Facades\DB;

final readonly class RecordPaymentEvent
{
    public function __construct(private PaymentEventRepository $paymentEvents) {}

    /**
     * Store a webhook event once and queue its processing.
     *
     * @param  array<string, mixed>  $payload  the full body, kept for audit
     * @return bool false when this event_id was already received
     */
    public function handle(string $eventId, string $type, int $bookingId, array $payload): bool
    {
        return DB::transaction(function () use ($eventId, $type, $bookingId, $payload): bool {
            $event = $this->paymentEvents->recordOnce($eventId, $type, $bookingId, $payload);

            if ($event === null) {
                return false;
            }

            // With the database queue the job row is written in this same transaction,
            // so the event and its job are committed together or not at all.
            MarkBookingAsPaid::dispatch($event);

            return true;
        });
    }
}
