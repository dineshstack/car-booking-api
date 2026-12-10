<?php

namespace App\Actions;

use App\Jobs\MarkBookingAsPaid;
use App\Models\PaymentEvent;
use Illuminate\Support\Facades\DB;

final class RecordPaymentEvent
{
    /**
     * Store a webhook event once and queue its processing.
     *
     * @param  array<string, mixed>  $payload  the full body, kept for audit
     * @return bool false when this event_id was already received
     */
    public function handle(string $eventId, string $type, int $bookingId, array $payload): bool
    {
        return DB::transaction(function () use ($eventId, $type, $bookingId, $payload): bool {
            // The unique index on event_id is the real guard. createOrFirst() tries the
            // INSERT first and, on a unique violation, returns the row already there,
            // so two simultaneous deliveries of one event cannot both get through.
            $event = PaymentEvent::createOrFirst(
                ['event_id' => $eventId],
                ['type' => $type, 'booking_id' => $bookingId, 'payload' => $payload],
            );

            if (! $event->wasRecentlyCreated) {
                return false;
            }

            // With the database queue the job row is written in this same transaction,
            // so the event and its job are committed together or not at all.
            MarkBookingAsPaid::dispatch($event);

            return true;
        });
    }
}
