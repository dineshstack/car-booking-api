<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Console\Scheduling\Schedule;

it('expires pending bookings older than 30 minutes and leaves the rest', function () {
    $this->freezeTime();

    $stale = Booking::factory()->create(['created_at' => now()->subMinutes(31)]);
    $recent = Booking::factory()->create(['created_at' => now()->subMinutes(29)]);
    $paid = Booking::factory()->paid()->create(['created_at' => now()->subHour()]);

    $this->artisan('bookings:expire')
        ->expectsOutput('Expired 1 pending booking.')
        ->assertSuccessful();

    expect($stale->fresh()->status)->toBe(BookingStatus::Expired)
        ->and($recent->fresh()->status)->toBe(BookingStatus::Pending)
        ->and($paid->fresh()->status)->toBe(BookingStatus::Paid);
});

it('is scheduled to run every minute', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'bookings:expire'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *');
});
