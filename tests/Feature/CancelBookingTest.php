<?php

use App\Actions\CancelBooking;
use App\Enums\BookingStatus;
use App\Exceptions\BookingConflict;
use App\Models\Booking;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('lets the owner cancel a pending or confirmed booking', function (BookingStatus $status) {
    $booking = Booking::factory()->create(['status' => $status]);
    Sanctum::actingAs($booking->user);

    $this->postJson("/api/v1/bookings/{$booking->id}/cancel")
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
})->with([BookingStatus::Pending, BookingStatus::Confirmed]);

it('does not let another user cancel the booking', function () {
    $booking = Booking::factory()->create();
    Sanctum::actingAs(User::factory()->create());

    $this->postJson("/api/v1/bookings/{$booking->id}/cancel")->assertForbidden();

    expect($booking->fresh()->status)->toBe(BookingStatus::Pending);
});

it('returns 409 when the booking can no longer be cancelled', function (BookingStatus $status) {
    $booking = Booking::factory()->create(['status' => $status]);
    Sanctum::actingAs($booking->user);

    $this->postJson("/api/v1/bookings/{$booking->id}/cancel")
        ->assertConflict()
        ->assertJsonPath('message', 'Only pending or confirmed bookings can be cancelled.');
})->with([BookingStatus::Paid, BookingStatus::Cancelled, BookingStatus::Expired]);

it('returns 404 for a booking that does not exist', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/bookings/999/cancel')->assertNotFound();
});

it('does not overwrite a payment that lands after the policy check', function () {
    // $booking still says pending in memory, as it would right after the policy ran.
    $booking = Booking::factory()->create();
    Booking::whereKey($booking->id)->update(['status' => BookingStatus::Paid]);

    expect(fn () => app(CancelBooking::class)->handle($booking))->toThrow(BookingConflict::class)
        ->and($booking->fresh()->status)->toBe(BookingStatus::Paid);
});
