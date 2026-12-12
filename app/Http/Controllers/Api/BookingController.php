<?php

namespace App\Http\Controllers\Api;

use App\Actions\CancelBooking;
use App\Actions\CreateBooking;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Http\Responses\ApiResponse;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, CreateBooking $createBooking): JsonResponse
    {
        $booking = $createBooking->handle(
            $request->user(),
            $request->integer('car_id'),
            $request->startsAt(),
            $request->endsAt(),
        );

        return ApiResponse::success('Booking created.', BookingResource::make($booking), 201);
    }

    /**
     * BookingPolicy::cancel() runs before this, via ->can() on the route.
     */
    public function cancel(Booking $booking, CancelBooking $cancelBooking): JsonResponse
    {
        $booking = $cancelBooking->handle($booking);

        return ApiResponse::success('Booking cancelled.', BookingResource::make($booking));
    }
}
