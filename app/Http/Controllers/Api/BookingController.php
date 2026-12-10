<?php

namespace App\Http\Controllers\Api;

use App\Actions\CancelBooking;
use App\Actions\CreateBooking;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;

class BookingController extends Controller
{
    /**
     * Returns 201: Laravel sets it because the booking was just created.
     */
    public function store(StoreBookingRequest $request, CreateBooking $createBooking): BookingResource
    {
        $booking = $createBooking->handle(
            $request->user(),
            $request->integer('car_id'),
            $request->startsAt(),
            $request->endsAt(),
        );

        return BookingResource::make($booking);
    }

    /**
     * BookingPolicy::cancel() runs before this, via ->can() on the route.
     */
    public function cancel(Booking $booking, CancelBooking $cancelBooking): BookingResource
    {
        return BookingResource::make($cancelBooking->handle($booking));
    }
}
