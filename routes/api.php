<?php

use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Middleware\VerifyPaymentSignature;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('bookings', [BookingController::class, 'store'])
        ->middleware('throttle:bookings')
        ->name('bookings.store');

    Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])
        ->can('cancel', 'booking')
        ->name('bookings.cancel');
});

Route::post('webhooks/payments', PaymentWebhookController::class)
    ->middleware(VerifyPaymentSignature::class)
    ->name('webhooks.payments');
