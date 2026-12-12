<?php

namespace App\Repositories\Eloquent;

use App\Models\PaymentEvent;
use App\Repositories\Contracts\PaymentEventRepository;

final class EloquentPaymentEventRepository implements PaymentEventRepository
{
    public function recordOnce(string $eventId, string $type, int $bookingId, array $payload): ?PaymentEvent
    {
        // The unique index on event_id is the real guard. createOrFirst() tries the
        // INSERT first and, on a unique violation, returns the row already there,
        // so two simultaneous deliveries of one event cannot both get through.
        $event = PaymentEvent::query()->createOrFirst(
            ['event_id' => $eventId],
            ['type' => $type, 'booking_id' => $bookingId, 'payload' => $payload],
        );

        return $event->wasRecentlyCreated ? $event : null;
    }

    public function findAndLock(int $id): PaymentEvent
    {
        return PaymentEvent::query()->lockForUpdate()->findOrFail($id);
    }

    public function markProcessed(PaymentEvent $event): void
    {
        $event->update(['processed_at' => now()]);
    }
}
