<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Exceptions\BookingConflict;
use App\Models\Booking;
use App\Repositories\Contracts\BookingRepository;

final readonly class CancelBooking
{
    public function __construct(private BookingRepository $bookings) {}

    /**
     * @throws BookingConflict when the booking left a cancellable status after the policy check
     */
    public function handle(Booking $booking): Booking
    {
        $cancelled = $this->bookings->transition(
            $booking->id,
            from: BookingStatus::cancellable(),
            to: BookingStatus::Cancelled,
        );

        if (! $cancelled) {
            throw BookingConflict::notCancellable();
        }

        return $this->bookings->findOrFail($booking->id);
    }
}
