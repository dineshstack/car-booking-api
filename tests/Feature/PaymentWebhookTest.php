<?php

use App\Enums\BookingStatus;
use App\Jobs\MarkBookingAsPaid;
use App\Models\Booking;
use App\Models\PaymentEvent;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    config(['services.payments.webhook_secret' => 'test-secret']);

    $this->booking = Booking::factory()->create();
});

function sendWebhook(array $payload, ?string $signature = null)
{
    $body = json_encode($payload);

    return test()->call('POST', '/api/v1/webhooks/payments', server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_SIGNATURE' => $signature ?? hash_hmac('sha256', $body, 'test-secret'),
    ], content: $body);
}

function paymentSucceeded(Booking $booking, string $eventId = 'evt_123'): array
{
    return ['event_id' => $eventId, 'type' => 'payment.succeeded', 'booking_id' => $booking->id];
}

it('marks the booking paid for a signed payment.succeeded event', function () {
    sendWebhook(paymentSucceeded($this->booking))
        ->assertOk()
        ->assertJson(['received' => true, 'duplicate' => false]);

    expect($this->booking->fresh()->status)->toBe(BookingStatus::Paid)
        ->and(PaymentEvent::sole()->processed_at)->not->toBeNull();
});

it('rejects a request without a valid signature', function (string $signature) {
    sendWebhook(paymentSucceeded($this->booking), $signature)->assertUnauthorized();

    expect(PaymentEvent::count())->toBe(0)
        ->and($this->booking->fresh()->status)->toBe(BookingStatus::Pending);
})->with([
    'wrong signature' => hash_hmac('sha256', 'something else', 'test-secret'),
    'missing signature' => '',
]);

it('rejects every request when the webhook secret is not configured', function () {
    config(['services.payments.webhook_secret' => null]);

    // With no secret, anyone can compute an HMAC with an empty key. It must still fail.
    $payload = paymentSucceeded($this->booking);
    $signedWithEmptyKey = hash_hmac('sha256', json_encode($payload), '');

    sendWebhook($payload, $signedWithEmptyKey)->assertUnauthorized();

    expect(PaymentEvent::count())->toBe(0)
        ->and($this->booking->fresh()->status)->toBe(BookingStatus::Pending);
});

it('stores and queues a duplicate delivery only once', function () {
    Queue::fake();

    sendWebhook(paymentSucceeded($this->booking))->assertJson(['duplicate' => false]);
    sendWebhook(paymentSucceeded($this->booking))->assertOk()->assertJson(['duplicate' => true]);

    expect(PaymentEvent::count())->toBe(1);
    Queue::assertPushed(MarkBookingAsPaid::class, 1);
});

it('does nothing when the job runs again for a processed event', function () {
    sendWebhook(paymentSucceeded($this->booking));
    $processedAt = PaymentEvent::sole()->processed_at;

    $this->travel(1)->hour();
    MarkBookingAsPaid::dispatchSync(PaymentEvent::sole());

    expect(PaymentEvent::sole()->processed_at->equalTo($processedAt))->toBeTrue();
});

it('does not mark a cancelled booking paid', function () {
    $this->booking->update(['status' => BookingStatus::Cancelled]);

    sendWebhook(paymentSucceeded($this->booking))->assertOk();

    expect($this->booking->fresh()->status)->toBe(BookingStatus::Cancelled)
        ->and(PaymentEvent::sole()->processed_at)->not->toBeNull();
});

it('returns 422 for a booking that does not exist', function () {
    sendWebhook(['event_id' => 'evt_404', 'type' => 'payment.succeeded', 'booking_id' => 999])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('booking_id');
});
