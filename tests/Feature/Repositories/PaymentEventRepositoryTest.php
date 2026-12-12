<?php

use App\Models\Booking;
use App\Models\PaymentEvent;
use App\Repositories\Contracts\PaymentEventRepository;

it('records an event once and keeps the first version of it', function () {
    $paymentEvents = app(PaymentEventRepository::class);
    $bookingId = Booking::factory()->create()->id;

    $first = $paymentEvents->recordOnce('evt_1', 'payment.succeeded', $bookingId, ['attempt' => 1]);
    $second = $paymentEvents->recordOnce('evt_1', 'payment.succeeded', $bookingId, ['attempt' => 2]);

    expect($first)->toBeInstanceOf(PaymentEvent::class)
        ->and($second)->toBeNull()
        ->and(PaymentEvent::sole()->payload)->toBe(['attempt' => 1]);
});
