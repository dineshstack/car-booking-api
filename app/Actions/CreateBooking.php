<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Exceptions\BookingConflict;
use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class CreateBooking
{
    /**
     * @throws BookingConflict when the car is not free for the whole range
     */
    public function handle(User $user, int $carId, CarbonImmutable $startsAt, CarbonImmutable $endsAt): Booking
    {
        return DB::transaction(function () use ($user, $carId, $startsAt, $endsAt): Booking {
            // Lock the car row. A second request for the same car waits here until
            // this transaction commits, so the check below and the insert act as one step.
            $car = Car::query()->lockForUpdate()->findOrFail($carId);

            $isTaken = $car->status !== CarStatus::Active
                || $car->bookings()->blocking()->overlapping($startsAt, $endsAt)->exists();

            if ($isTaken) {
                throw BookingConflict::carUnavailable();
            }

            return $user->bookings()->create([
                'car_id' => $car->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'total_fils' => $this->rentalDays($startsAt, $endsAt) * $car->daily_rate_fils,
                'status' => BookingStatus::Pending,
            ]);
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
