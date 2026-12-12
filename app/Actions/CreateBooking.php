<?php

namespace App\Actions;

use App\Enums\CarStatus;
use App\Exceptions\BookingConflict;
use App\Models\Booking;
use App\Models\User;
use App\Repositories\Contracts\BookingRepository;
use App\Repositories\Contracts\CarRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class CreateBooking
{
    public function __construct(
        private CarRepository $cars,
        private BookingRepository $bookings,
    ) {}

    /**
     * @throws BookingConflict when the car is not free for the whole range
     */
    public function handle(User $user, int $carId, CarbonImmutable $startsAt, CarbonImmutable $endsAt): Booking
    {
        // The transaction lives here, not in a repository, because it spans two of them.
        return DB::transaction(function () use ($user, $carId, $startsAt, $endsAt): Booking {
            // Lock the car row. A second request for the same car waits here until
            // this transaction commits, so the check below and the insert act as one step.
            $car = $this->cars->findAndLock($carId);

            $isTaken = $car->status !== CarStatus::Active
                || $this->bookings->carIsTakenBetween($car->id, $startsAt, $endsAt);

            if ($isTaken) {
                throw BookingConflict::carUnavailable();
            }

            return $this->bookings->createPending(
                userId: $user->id,
                carId: $car->id,
                startsAt: $startsAt,
                endsAt: $endsAt,
                totalFils: $this->rentalDays($startsAt, $endsAt) * $car->daily_rate_fils,
            );
        });
    }

    /**
     * Every started 24-hour period is charged as a full day.
     */
    private function rentalDays(CarbonImmutable $startsAt, CarbonImmutable $endsAt): int
    {
        return max(1, (int) ceil($startsAt->diffInMinutes($endsAt) / (24 * 60)));
    }
}
