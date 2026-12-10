<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('lets the owner cancel a pending or confirmed booking', function (BookingStatus $status) {
    $booking = Booking::factory()->create(['status' => $status]);
    Sanctum::actingAs($booking->user);

    $this->postJson("/api/bookings/{$booking->id}/cancel")
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
})->with([BookingStatus::Pending, BookingStatus::Confirmed]);

it('does not let another user cancel the booking', function () {
    $booking = Booking::factory()->create();
    Sanctum::actingAs(User::factory()->create());

    $this->postJson("/api/bookings/{$booking->id}/cancel")->assertForbidden();

    expect($booking->fresh()->status)->toBe(BookingStatus::Pending);
});

it('returns 409 when the booking can no longer be cancelled', function (BookingStatus $status) {
    $booking = Booking::factory()->create(['status' => $status]);
    Sanctum::actingAs($booking->user);

    $this->postJson("/api/bookings/{$booking->id}/cancel")
        ->assertConflict()
        ->assertJsonPath('message', 'Only pending or confirmed bookings can be cancelled.');
})->with([BookingStatus::Paid, BookingStatus::Cancelled, BookingStatus::Expired]);

it('returns 404 for a booking that does not exist', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/bookings/999/cancel')->assertNotFound();
});
