<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-12-01 09:00:00');

    $this->car = Car::factory()->create(['daily_rate_fils' => 25_000]);
    Sanctum::actingAs($this->user = User::factory()->create());
});

function bookCar(Car $car, string $startsAt, string $endsAt)
{
    return test()->postJson('/api/v1/bookings', [
        'car_id' => $car->id,
        'starts_at' => $startsAt,
        'ends_at' => $endsAt,
    ]);
}

it('creates a pending booking and charges every started day', function () {
    // 2 days and 1 hour is charged as 3 days.
    bookCar($this->car, '2026-12-10T10:00:00Z', '2026-12-12T11:00:00Z')
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.total_fils', 75_000);

    $this->assertDatabaseHas('bookings', [
        'user_id' => $this->user->id,
        'car_id' => $this->car->id,
        'total_fils' => 75_000,
        'status' => BookingStatus::Pending->value,
    ]);
});

it('stores the dates in UTC', function () {
    bookCar($this->car, '2026-12-10T14:00:00+04:00', '2026-12-11T14:00:00+04:00')->assertCreated();

    $this->assertDatabaseHas('bookings', [
        'starts_at' => '2026-12-10 10:00:00',
        'ends_at' => '2026-12-11 10:00:00',
    ]);
});

it('returns 409 when the dates overlap an existing booking', function (string $startsAt, string $endsAt) {
    Booking::factory()->for($this->car)->create([
        'starts_at' => '2026-12-10 10:00:00',
        'ends_at' => '2026-12-12 10:00:00',
    ]);

    bookCar($this->car, $startsAt, $endsAt)
        ->assertConflict()
        ->assertJsonPath('message', 'The car is not available for the selected dates.');

    expect(Booking::count())->toBe(1);
})->with([
    'overlaps the start' => ['2026-12-09T10:00:00Z', '2026-12-11T10:00:00Z'],
    'overlaps the end' => ['2026-12-11T10:00:00Z', '2026-12-13T10:00:00Z'],
    'inside it' => ['2026-12-10T12:00:00Z', '2026-12-11T12:00:00Z'],
    'covers it' => ['2026-12-09T10:00:00Z', '2026-12-13T10:00:00Z'],
    'same dates' => ['2026-12-10T10:00:00Z', '2026-12-12T10:00:00Z'],
]);

it('allows a booking that starts exactly when the previous one ends', function () {
    Booking::factory()->for($this->car)->create([
        'starts_at' => '2026-12-10 10:00:00',
        'ends_at' => '2026-12-12 10:00:00',
    ]);

    bookCar($this->car, '2026-12-12T10:00:00Z', '2026-12-13T10:00:00Z')->assertCreated();
});

it('ignores cancelled and expired bookings in the overlap check', function () {
    Booking::factory()->for($this->car)->cancelled()->create([
        'starts_at' => '2026-12-10 10:00:00',
        'ends_at' => '2026-12-12 10:00:00',
    ]);
    Booking::factory()->for($this->car)->expired()->create([
        'starts_at' => '2026-12-10 10:00:00',
        'ends_at' => '2026-12-12 10:00:00',
    ]);

    bookCar($this->car, '2026-12-10T10:00:00Z', '2026-12-12T10:00:00Z')->assertCreated();
});

it('returns 422 for bad dates', function (array $dates, string $invalidField) {
    $this->postJson('/api/v1/bookings', ['car_id' => $this->car->id, ...$dates])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($invalidField);
})->with([
    'start in the past' => [['starts_at' => '2026-11-30T10:00:00Z', 'ends_at' => '2026-12-02T10:00:00Z'], 'starts_at'],
    'end before start' => [['starts_at' => '2026-12-10T10:00:00Z', 'ends_at' => '2026-12-09T10:00:00Z'], 'ends_at'],
    'end equals start' => [['starts_at' => '2026-12-10T10:00:00Z', 'ends_at' => '2026-12-10T10:00:00Z'], 'ends_at'],
    'not a date' => [['starts_at' => 'soon', 'ends_at' => '2026-12-12T10:00:00Z'], 'starts_at'],
    'missing end' => [['starts_at' => '2026-12-10T10:00:00Z'], 'ends_at'],
]);

it('returns 422 for a car in maintenance', function () {
    $car = Car::factory()->maintenance()->create();

    bookCar($car, '2026-12-10T10:00:00Z', '2026-12-12T10:00:00Z')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('car_id');
});

it('requires an API token', function () {
    $this->app['auth']->forgetGuards();

    bookCar($this->car, '2026-12-10T10:00:00Z', '2026-12-12T10:00:00Z')->assertUnauthorized();
});

it('rate limits booking attempts to 10 a minute per user', function () {
    foreach (range(1, 10) as $attempt) {
        expect(bookCar($this->car, '2026-12-10T10:00:00Z', '2026-12-12T10:00:00Z')->status())->not->toBe(429);
    }

    bookCar($this->car, '2026-12-10T10:00:00Z', '2026-12-12T10:00:00Z')->assertTooManyRequests();
});
