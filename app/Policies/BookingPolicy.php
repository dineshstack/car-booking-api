<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BookingPolicy
{
    public function cancel(User $user, Booking $booking): Response
    {
        if (! $booking->user()->is($user)) {
            return Response::deny('You can only cancel your own bookings.');
        }

        if (! $booking->status->isCancellable()) {
            return Response::denyWithStatus(409, 'Only pending or confirmed bookings can be cancelled.');
        }

        return Response::allow();
    }
}
