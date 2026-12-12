<?php

namespace App\Repositories\Contracts;

use App\Models\PaymentEvent;
use Illuminate\Database\Eloquent\ModelNotFoundException;

interface PaymentEventRepository
{
    /**
     * Store an event the first time its event_id is seen.
     *
     * @param  array<string, mixed>  $payload
     * @return PaymentEvent|null null when this event_id is already stored
     */
    public function recordOnce(string $eventId, string $type, int $bookingId, array $payload): ?PaymentEvent;

    /**
     * Lock the event until the surrounding transaction ends. Call it inside DB::transaction().
     *
     * @throws ModelNotFoundException
     */
    public function findAndLock(int $id): PaymentEvent;

    public function markProcessed(PaymentEvent $event): void;
}
