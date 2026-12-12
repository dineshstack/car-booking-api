<?php

use App\Actions\CreateBooking;
use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use App\Repositories\Contracts\BookingRepository;
use App\Repositories\Contracts\CarRepository;
use Carbon\CarbonImmutable;

/**
 * The action only knows the repository interfaces, so its pricing rule
 * can be tested with stand-ins and no rows in the database.
 */
it('charges every started 24 hours as a day', function (string $endsAt, int $totalFils) {
    $car = Car::factory()->make(['id' => 7, 'branch_id' => 1, 'daily_rate_fils' => 10_000]);
    $user = User::factory()->make(['id' => 3]);

    $this->mock(CarRepository::class)
        ->shouldReceive('findAndLock')->once()->with(7)->andReturn($car);

    $bookings = $this->mock(BookingRepository::class);
    $bookings->shouldReceive('carIsTakenBetween')->once()->andReturnFalse();
    $bookings->shouldReceive('createPending')->once()->andReturnUsing(
        fn (int $userId, int $carId, $startsAt, $endsAt, int $totalFils) => new Booking([
            'user_id' => $userId, 'car_id' => $carId, 'total_fils' => $totalFils,
        ]),
    );

    $booking = app(CreateBooking::class)->handle(
        $user,
        7,
        CarbonImmutable::parse('2026-12-10 10:00:00'),
        CarbonImmutable::parse($endsAt),
    );

    expect($booking->total_fils)->toBe($totalFils)
        ->and($booking->user_id)->toBe(3)
        ->and($booking->car_id)->toBe(7);
})->with([
    'one hour' => ['2026-12-10 11:00:00', 10_000],
    'exactly one day' => ['2026-12-11 10:00:00', 10_000],
    'one day and one minute' => ['2026-12-11 10:01:00', 20_000],
    'exactly three days' => ['2026-12-13 10:00:00', 30_000],
]);
