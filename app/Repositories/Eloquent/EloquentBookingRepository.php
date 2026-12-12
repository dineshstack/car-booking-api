<?php

namespace App\Repositories\Eloquent;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Repositories\Contracts\BookingRepository;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

final class EloquentBookingRepository implements BookingRepository
{
    private const int EXPIRE_CHUNK_SIZE = 500;

    public function findOrFail(int $bookingId): Booking
    {
        return Booking::query()->findOrFail($bookingId);
    }

    public function carIsTakenBetween(int $carId, CarbonInterface $startsAt, CarbonInterface $endsAt): bool
    {
        return Booking::query()
            ->where('car_id', $carId)
            ->blocking()
            ->overlapping($startsAt, $endsAt)
            ->exists();
    }

    public function createPending(
        int $userId,
        int $carId,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        int $totalFils,
    ): Booking {
        return Booking::query()->create([
            'user_id' => $userId,
            'car_id' => $carId,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'total_fils' => $totalFils,
            'status' => BookingStatus::Pending,
        ]);
    }

    public function transition(int $bookingId, array $from, BookingStatus $to): bool
    {
        // One conditional UPDATE, not read-then-write: if another process changed the
        // status a moment ago, no row matches and its result is never overwritten.
        return Booking::query()
            ->whereKey($bookingId)
            ->whereIn('status', $from)
            ->update(['status' => $to]) > 0;
    }

    public function expirePendingCreatedBefore(CarbonInterface $cutoff): int
    {
        $expired = 0;

        // chunkById() pages with "id > last seen id", so updating rows we already read
        // cannot make it skip rows, as offset-based chunk() would.
        Booking::query()
            ->select('id')
            ->where('status', BookingStatus::Pending)
            ->where('created_at', '<=', $cutoff)
            ->chunkById(self::EXPIRE_CHUNK_SIZE, function (Collection $bookings) use (&$expired): void {
                $expired += Booking::query()
                    ->whereKey($bookings->modelKeys())
                    ->where('status', BookingStatus::Pending) // a payment may have landed meanwhile
                    ->update(['status' => BookingStatus::Expired]);
            });

        return $expired;
    }
}
