<?php

namespace App\Repositories\Contracts;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;

interface BookingRepository
{
    /**
     * @throws ModelNotFoundException
     */
    public function findOrFail(int $bookingId): Booking;

    /**
     * Whether a booking that still holds the car overlaps the given range.
     */
    public function carIsTakenBetween(int $carId, CarbonInterface $startsAt, CarbonInterface $endsAt): bool;

    public function createPending(
        int $userId,
        int $carId,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        int $totalFils,
    ): Booking;

    /**
     * Change the status in one atomic step, only if it is currently one of $from.
     *
     * @param  list<BookingStatus>  $from
     * @return bool false when the booking was in any other status, and so was left alone
     */
    public function transition(int $bookingId, array $from, BookingStatus $to): bool;

    /**
     * Expire bookings still pending that were created at or before the cutoff.
     *
     * @return int how many were expired
     */
    public function expirePendingCreatedBefore(CarbonInterface $cutoff): int;
}
