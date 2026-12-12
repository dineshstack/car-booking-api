<?php

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-12-01 09:00:00');
    Sanctum::actingAs(User::factory()->create());
});

function searchCars(array $query = [])
{
    return test()->getJson('/api/v1/cars/available?'.http_build_query([
        'starts_at' => '2026-12-10T10:00:00Z',
        'ends_at' => '2026-12-12T10:00:00Z',
        ...$query,
    ]));
}

it('lists only active cars with no blocking booking in the range', function () {
    $free = Car::factory()->create();
    $booked = Car::factory()->create();
    $inMaintenance = Car::factory()->maintenance()->create();
    $cancelledBooking = Car::factory()->create();
    $backToBack = Car::factory()->create();

    Booking::factory()->for($booked)->create(['starts_at' => '2026-12-11 10:00:00', 'ends_at' => '2026-12-13 10:00:00']);
    Booking::factory()->for($cancelledBooking)->cancelled()->create(['starts_at' => '2026-12-10 10:00:00', 'ends_at' => '2026-12-12 10:00:00']);
    Booking::factory()->for($backToBack)->create(['starts_at' => '2026-12-08 10:00:00', 'ends_at' => '2026-12-10 10:00:00']);

    $ids = searchCars()->assertOk()->json('data.*.id');

    expect($ids)->toBe([$free->id, $cancelledBooking->id, $backToBack->id])
        ->not->toContain($booked->id, $inMaintenance->id);
});

it('paginates the results', function () {
    Car::factory()->count(3)->create();

    searchCars(['per_page' => 2])
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);
});

it('loads branches with the same number of queries however many cars there are', function () {
    $queriesFor = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        searchCars()->assertOk()->assertJsonStructure(['data' => [['branch' => ['name']]]]);

        return count(DB::getQueryLog());
    };

    Car::factory()->count(2)->create();
    $withTwoCars = $queriesFor();

    Car::factory()->count(8)->create();

    expect($queriesFor())->toBe($withTwoCars);
});

it('returns 422 when the dates are invalid', function () {
    searchCars(['ends_at' => '2026-12-09T10:00:00Z'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ends_at');
});
