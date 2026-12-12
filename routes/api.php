<?php

use App\Http\Controllers\Api\AvailableCarsController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Middleware\VerifyPaymentSignature;
use Illuminate\Support\Facades\Route;

// A breaking change goes in a new 'v2' group beside this one, so v1 clients keep working.
Route::prefix('v1')->name('v1.')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('cars/available', AvailableCarsController::class)
            ->name('cars.available');

        Route::post('bookings', [BookingController::class, 'store'])
            ->middleware('throttle:bookings')
            ->name('bookings.store');

        Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])
            ->can('cancel', 'booking')
            ->name('bookings.cancel');

        Route::apiResource('profiles', ProfileController::class);
    });

    Route::post('webhooks/payments', PaymentWebhookController::class)
        ->middleware(VerifyPaymentSignature::class)
        ->name('webhooks.payments');
});
