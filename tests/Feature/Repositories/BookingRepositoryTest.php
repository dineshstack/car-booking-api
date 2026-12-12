<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use App\Repositories\Contracts\BookingRepository;

beforeEach(function () {
    $this->bookings = app(BookingRepository::class);
});

it('changes only the given booking', function () {
    $booking = Booking::factory()->create();
    $other = Booking::factory()->create();

    $changed = $this->bookings->transition($booking->id, [BookingStatus::Pending], BookingStatus::Paid);

    expect($changed)->toBeTrue()
        ->and($booking->fresh()->status)->toBe(BookingStatus::Paid)
        ->and($other->fresh()->status)->toBe(BookingStatus::Pending);
});

it('leaves a booking alone when its status is not in the allowed list', function () {
    $booking = Booking::factory()->paid()->create();

    $changed = $this->bookings->transition($booking->id, BookingStatus::cancellable(), BookingStatus::Cancelled);

    expect($changed)->toBeFalse()
        ->and($booking->fresh()->status)->toBe(BookingStatus::Paid);
});

it('expires every stale booking when there are more than one chunk of them', function () {
    Booking::factory()
        ->count(1001)
        ->for(Car::factory())
        ->for(User::factory())
        ->create(['created_at' => now()->subHour()]);

    expect($this->bookings->expirePendingCreatedBefore(now()->subMinutes(30)))->toBe(1001)
        ->and(Booking::where('status', BookingStatus::Pending)->count())->toBe(0);
});
