<?php

use App\Models\Booking;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    config(['app.debug' => false]);
    Sanctum::actingAs($this->user = User::factory()->create());
});

it('sends one record as success, message and data', function () {
    $profile = Profile::factory()->create();

    $body = $this->getJson("/api/v1/profiles/{$profile->id}")->assertOk()->json();

    expect(array_keys($body))->toBe(['success', 'message', 'data'])
        ->and($body['success'])->toBeTrue()
        ->and($body['message'])->toBe('Profile retrieved.')
        ->and($body['data']['id'])->toBe($profile->id);
});

it('adds links and meta to a list', function () {
    $body = $this->getJson('/api/v1/profiles')->assertOk()->json();

    expect(array_keys($body))->toBe(['success', 'message', 'data', 'links', 'meta'])
        ->and($body['data'])->toBe([]);
});

it('sends data as null when there is nothing to return', function () {
    $profile = Profile::factory()->create();

    $this->deleteJson("/api/v1/profiles/{$profile->id}")
        ->assertOk()
        ->assertExactJson(['success' => true, 'message' => 'Profile deleted.', 'data' => null]);
});

it('sends 422 with the messages for each field', function () {
    $this->getJson('/api/v1/profiles?per_page=500')
        ->assertUnprocessable()
        ->assertExactJson([
            'success' => false,
            'message' => 'The per page field must be between 1 and 50.',
            'errors' => ['per_page' => ['The per page field must be between 1 and 50.']],
        ]);
});

it('sends every other error as success and message', function (Closure $request, int $status, string $message) {
    $request->call($this)
        ->assertStatus($status)
        ->assertExactJson(['success' => false, 'message' => $message]);
})->with([
    'record not found' => [fn () => $this->getJson('/api/v1/profiles/999999'), 404, 'Profile not found.'],
    'unknown URL' => [fn () => $this->getJson('/api/v1/nope'), 404, 'The route api/v1/nope could not be found.'],
    'wrong method' => [
        fn () => $this->putJson('/api/v1/bookings'), 405,
        'The PUT method is not supported for route api/v1/bookings. Supported methods: POST.',
    ],
    'not allowed' => [
        fn () => $this->postJson('/api/v1/bookings/'.Booking::factory()->create()->id.'/cancel'), 403,
        'You can only cancel your own bookings.',
    ],
    'conflict' => [
        fn () => $this->postJson('/api/v1/bookings/'.Booking::factory()->paid()->for($this->user)->create()->id.'/cancel'), 409,
        'Only pending or confirmed bookings can be cancelled.',
    ],
    'bad webhook signature' => [fn () => $this->postJson('/api/v1/webhooks/payments'), 401, 'Invalid signature.'],
]);

it('sends 401 without a token, even when the client does not ask for JSON', function () {
    $this->app['auth']->forgetGuards();

    $this->get('/api/v1/profiles')
        ->assertUnauthorized()
        ->assertExactJson(['success' => false, 'message' => 'A valid API token is required.']);
});

it('tells a rate limited client when to try again', function () {
    foreach (range(1, 10) as $attempt) {
        $this->postJson('/api/v1/bookings');
    }

    $this->postJson('/api/v1/bookings')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertExactJson(['success' => false, 'message' => 'Too Many Attempts.']);
});

it('hides the details of an unexpected error', function () {
    Route::get('/api/v1/broken', fn () => throw new RuntimeException('SQLSTATE password=secret'));

    $this->getJson('/api/v1/broken')
        ->assertInternalServerError()
        ->assertExactJson(['success' => false, 'message' => 'Something went wrong. Please try again later.']);
});

it('logs unexpected errors but not normal conflicts', function () {
    Exceptions::fake();
    Route::get('/api/v1/broken', fn () => throw new RuntimeException('a bug'));
    $booking = Booking::factory()->for($this->user)->create();
    $sameDates = ['car_id' => $booking->car_id, 'starts_at' => $booking->starts_at, 'ends_at' => $booking->ends_at];

    $this->postJson('/api/v1/bookings', $sameDates)->assertConflict();
    Exceptions::assertNothingReported();

    $this->getJson('/api/v1/broken');
    Exceptions::assertReported(RuntimeException::class);
});
