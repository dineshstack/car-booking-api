<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Exceptions\BookingConflict;
use App\Models\Booking;

final class CancelBooking
{
    /**
     * @throws BookingConflict when the booking left a cancellable status after the policy check
     */
    public function handle(Booking $booking): Booking
    {
        // A conditional update, not read-then-write: if the payment webhook marked the
        // booking paid a moment ago, no row matches and we never overwrite "paid".
        $cancelled = Booking::query()
            ->whereKey($booking->id)
            ->whereIn('status', BookingStatus::cancellable())
            ->update(['status' => BookingStatus::Cancelled]);

        if ($cancelled === 0) {
            throw BookingConflict::notCancellable();
        }

        return $booking->refresh();
    }
}
