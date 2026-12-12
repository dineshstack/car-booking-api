# Mini car-booking API

Laravel 13, Sanctum, SQLite, Pest.

## Run it

```bash
composer install
cp .env.example .env            # then set PAYMENT_WEBHOOK_SECRET
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed      # prints an API token for alice@ and bob@example.com
php artisan serve
php artisan queue:work          # processes payment webhooks
php artisan schedule:work       # runs bookings:expire every minute
php artisan test
```

## Endpoints

| Method | Path | Auth | Responses |
|---|---|---|---|
| GET | `/api/cars/available?starts_at=&ends_at=&per_page=` | Bearer token | 200 (paginated), 422 |
| POST | `/api/bookings` `{car_id, starts_at, ends_at}` | Bearer token | 201, 409 car taken, 422, 429 |
| POST | `/api/bookings/{id}/cancel` | Bearer token | 200, 403 not yours, 409 not cancellable, 404 |
| POST | `/api/webhooks/payments` | `X-Signature` HMAC | 200 (new or duplicate), 401, 422 |

Sending a signed webhook by hand:

```bash
BODY='{"event_id":"evt_123","type":"payment.succeeded","booking_id":1}'
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "$PAYMENT_WEBHOOK_SECRET" | awk '{print $NF}')
curl -X POST localhost:8000/api/webhooks/payments \
  -H 'Content-Type: application/json' -H "X-Signature: $SIG" -d "$BODY"
```

## Assumptions

- **Time.** Stored and returned in UTC. Clients send ISO 8601; an offset such as `+04:00` is converted, and a time without one is read as UTC.
- **Ranges are half-open** `[starts_at, ends_at)`. A car returned at 10:00 can be picked up again at 10:00.
- **Price** = days × `daily_rate_fils`, where every started 24-hour period is a day (minimum 1). Money is AED, stored as integer fils.
- **Which bookings hold a car:** `pending`, `confirmed` and `paid`. `cancelled` and `expired` free it. An unpaid booking holds the car for at most 30 minutes, plus up to 1 minute until the scheduler runs.
- **Statuses.** New bookings start `pending`, and a successful payment moves them to `paid`. `confirmed` is for bookings confirmed without online payment (for example corporate accounts); no endpoint sets it here.
- **Cancel** is for the owner only (403 for anyone else), and only while the booking is `pending` or `confirmed` (409 otherwise). Cancelling a paid booking needs a refund flow, which is out of scope.
- **Webhook.** Only `payment.succeeded` changes a booking; other event types are stored and marked processed. A payment for a booking that is already cancelled or expired is not applied. It is logged as a warning so someone can issue a refund.
- **Limits.** Cars in `maintenance` are neither listed nor bookable. Booking attempts are limited to 10 a minute per user.

## Design notes

- **Thin controllers.** Validation lives in Form Requests, authorization in `BookingPolicy` (on the route via `->can()`), business rules in `app/Actions`, database queries in `app/Repositories`, and output shape in API Resources.
- **Repositories.** Actions, the job, the command and the search controller depend on the interfaces in `app/Repositories/Contracts`. `AppServiceProvider::$bindings` maps each one to its Eloquent class.
  - Methods are named after what the app needs (`carIsTakenBetween`, `transition`, `recordOnce`), so there is no generic `all()`/`update()` base class.
  - Transactions stay in the actions and the job, because one transaction spans more than one repository call.
  - Repositories return Eloquent models, which API Resources, policies and the queue already work with. The interfaces hide the queries, not Eloquent itself.
  - Route model binding and the `exists` validation rules still query through Laravel directly.
- **No double booking.** `CreateBooking` locks the car row (`CarRepository::findAndLock()`, which uses `lockForUpdate`) inside `DB::transaction()`, re-checks for overlaps, then inserts.
  - It locks the car rather than the bookings because you cannot lock a row that does not exist yet. The car row works as a per-car mutex.
  - SQLite has no row locks (Laravel drops `FOR UPDATE`), but it allows only one writer at a time. A concurrent duplicate therefore fails rather than double-booking. On MySQL or Postgres the row lock turns it into a clean 409.
- **One overlap rule.** The `Booking::blocking()` and `Booking::overlapping()` scopes are shared by the booking and car repositories, so booking and search apply the same rule. The `(car_id, starts_at, ends_at)` index serves that query, and `(status, created_at)` serves the expire command.
- **Idempotent webhook.**
  - The HMAC is checked with `hash_equals` against the raw body, and a missing secret rejects every request.
  - `event_id` has a unique index. `createOrFirst()` inserts first and falls back to the existing row on a unique violation, so two simultaneous deliveries cannot both pass.
  - The job is queued in the same transaction. With the database queue, the event and its job commit together.
  - The job itself is safe to retry: it locks the event and skips it if `processed_at` is already set.
- **Race-safe status changes.** Cancel and mark-paid go through `BookingRepository::transition()`, a conditional `UPDATE … WHERE status IN (…)`, and expire uses the same kind of update. One of them never overwrites another's result.
- **No N+1.** `Model::shouldBeStrict()` outside production makes lazy loading throw, and a test checks that the search runs the same number of queries for 2 cars as for 10.

## What I'd add next

- Postgres exclusion constraint (`EXCLUDE USING gist (car_id WITH =, tsrange(starts_at, ends_at) WITH &&)`) as a database-level guarantee.
- An `Idempotency-Key` header on `POST /bookings`, so a client retrying after a timeout doesn't create a second booking.
- A timestamp in the webhook signature to reject replays older than 5 minutes.
- If the queue moves to Redis or SQS: dispatch `afterCommit()` plus a sweeper that re-queues events with no `processed_at`.
- A refund flow for late payments and for cancelling paid bookings.
- Booking rules: maximum length, minimum lead time, branch opening hours, one-way rentals.
- Return 404 instead of 403 for other users' bookings, or use UUIDs, so IDs can't be enumerated.
- A concurrency test against MySQL in CI that fires parallel requests.
- OpenAPI docs, a `/api/v1` prefix, and Sanctum token abilities and expiry.
