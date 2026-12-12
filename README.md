# Mini car-booking API

A small car-rental API built with Laravel. Customers search for free cars, book one and cancel it. A payment provider's webhook marks the booking paid, and unpaid bookings expire after 30 minutes. Each user can also have a profile with contact details and a picture, managed from Blade and jQuery pages that call the API.

It is also a worked example of the **repository pattern** in Laravel, and of problems real booking systems have: two people booking the same car at once, webhooks delivered twice, and a payment arriving while a booking is being cancelled.

**Built with:** PHP 8.4.1+, Laravel 13, Sanctum (API tokens), MySQL 8 and Pest. The pages use Blade, jQuery 4, Tailwind 4 and Vite.

**Contents:** [Run it](#run-it) · [Endpoints](#endpoints) · [Response format](#response-format) · [Architecture](#architecture) · [Profiles](#profiles-columns-and-validation) · [Profile pages](#profile-pages-blade-and-jquery) · [Assumptions](#assumptions) · [Design notes](#design-notes) · [What I'd add next](#what-id-add-next)

## Run it

Create two MySQL databases, one for development and one for the tests:

```sql
CREATE DATABASE car_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE car_booking_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then:

```bash
composer install
cp .env.example .env            # then set DB_PORT, DB_USERNAME, DB_PASSWORD and PAYMENT_WEBHOOK_SECRET
php artisan key:generate
php artisan migrate --seed      # prints an API token for alice@ and bob@example.com. Put one in .env as API_TOKEN
npm install && npm run build    # builds the profile pages
php artisan serve               # then open http://localhost:8000/profiles
php artisan queue:work          # processes payment webhooks
php artisan schedule:work       # runs bookings:expire every minute
php artisan test
```

## Endpoints

| Method | Path | Auth | Responses |
|---|---|---|---|
| GET | `/api/v1/cars/available?starts_at=&ends_at=&per_page=` | Bearer token | 200 (paginated), 422 |
| POST | `/api/v1/bookings` `{car_id, starts_at, ends_at}` | Bearer token | 201, 409 car taken, 422, 429 |
| POST | `/api/v1/bookings/{id}/cancel` | Bearer token | 200, 403 not yours, 409 not cancellable, 404 |
| GET | `/api/v1/profiles?per_page=` | Bearer token | 200 (paginated), 422 |
| POST | `/api/v1/profiles` | Bearer token | 201, 409 duplicate, 422 |
| GET | `/api/v1/profiles/{id}` | Bearer token | 200, 404 |
| PUT, PATCH | `/api/v1/profiles/{id}` | Bearer token | 200, 404, 409 duplicate, 422 |
| DELETE | `/api/v1/profiles/{id}` | Bearer token | 200, 404 |
| POST | `/api/v1/webhooks/payments` | `X-Signature` HMAC | 200 (new or duplicate), 401, 422 |

**Versioning.** Every URL starts with `/api/v1`. Adding a field or an endpoint stays in v1. A change that would break existing clients goes in a new `v2` route group with its own controllers and resources, while actions and repositories are shared.

Creating a profile with a picture:

```bash
curl -X POST localhost:8000/api/v1/profiles \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F first_name=Sara -F last_name=Perera -F email=sara@example.com -F phone=+971501234567 \
  -F birthday=1990-05-20 -F age=36 -F gender=female -F nationality=LK -F profile_picture=@photo.jpg
```

Sending a signed webhook by hand:

```bash
BODY='{"event_id":"evt_123","type":"payment.succeeded","booking_id":1}'
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "$PAYMENT_WEBHOOK_SECRET" | awk '{print $NF}')
curl -X POST localhost:8000/api/v1/webhooks/payments \
  -H 'Content-Type: application/json' -H "X-Signature: $SIG" -d "$BODY"
```

## Response format

Every response has `success` and `message`, so a client can handle all endpoints the same way.

A success has `data`, which is `null` when there is nothing to return:

```json
{ "success": true, "message": "Profile retrieved.", "data": { "id": 1, "first_name": "Sara" } }
```

A list also has `links` and `meta` for paging. An error has no `data`, and a 422 adds `errors` with the messages for each field:

```json
{ "success": false, "message": "The age does not match the birthday.", "errors": { "age": ["The age does not match the birthday."] } }
```

| Status | When |
|---|---|
| 200, 201 | It worked. 201 means something was created |
| 401 | No API token, a wrong one, or a bad webhook signature |
| 403 | Logged in, but not allowed |
| 404 | The record or URL does not exist |
| 405 | The URL exists, but not with this method |
| 409 | The input is fine, but the current state does not allow it, such as a car that is already booked |
| 422 | The input is wrong |
| 429 | Too many requests. The `Retry-After` header says how many seconds to wait |
| 500 | A bug. The details are logged and never sent to the client |

How the code does it:

- **`ApiResponse`** is the only class that knows the format. Controllers call `ApiResponse::success('Profile created.', ProfileResource::make($profile), 201)`.
- **`ApiExceptionHandler`** turns every exception into an error response. Controllers and actions never build one, they throw: `throw BookingConflict::carUnavailable()`, or `abort(403, 'Reason')`.
- **Why a class and not a trait?** Most errors happen outside controllers, for example in validation or the token check. A static method can be called from anywhere.
- **With `APP_DEBUG=true`,** a 500 shows Laravel's full error and stack trace instead, to help while developing.

## Architecture

The code is split into layers, and each layer has one job. A request passes through them in this order:

```
HTTP request
  → Middleware and Policy    who is calling, and are they allowed?
  → Form Request             is the input valid?
  → Controller               passes the input on, returns the response
  → Action                   the business rules and the transaction
  → Repository interface     what the app needs from the database
  → Eloquent repository      the actual query
  → API Resource             picks the fields to return
  → ApiResponse              wraps them in the standard format
```

| Folder | What goes there |
|---|---|
| `app/Http` | Controllers, Form Requests, Resources, the response format and the webhook signature middleware |
| `app/Exceptions` | Business errors such as `BookingConflict`, and the handler that turns exceptions into responses |
| `app/Policies` | Who may do what to a booking |
| `app/Actions` | One class per use case: such as `CreateBooking` or `UpdateProfile` |
| `app/Repositories/Contracts` | The repository interfaces |
| `app/Repositories/Eloquent` | The classes that implement them with Eloquent |
| `app/Jobs`, `app/Console/Commands` | Background work, which uses the same repositories |
| `app/Rules`, `app/Support` | The country code rule, and storage of profile pictures |
| `app/Models`, `app/Enums` | Relations, casts, shared query scopes and the booking statuses |

### The repository pattern

A repository is the one place that knows how a piece of data is stored and queried. The rest of the app asks for what it needs through an interface, and Laravel's service container supplies the class that does the work.

| Interface | Methods |
|---|---|
| `CarRepository` | `paginateAvailableBetween()`, `findAndLock()` |
| `BookingRepository` | `findOrFail()`, `carIsTakenBetween()`, `createPending()`, `transition()`, `expirePendingCreatedBefore()` |
| `PaymentEventRepository` | `recordOnce()`, `findAndLock()`, `markProcessed()` |
| `ProfileRepository` | `paginate()`, `create()`, `update()`, `delete()` |

`AppServiceProvider` connects each interface to its class:

```php
public array $bindings = [
    CarRepository::class => EloquentCarRepository::class,
    BookingRepository::class => EloquentBookingRepository::class,
    PaymentEventRepository::class => EloquentPaymentEventRepository::class,
    ProfileRepository::class => EloquentProfileRepository::class,
];
```

### Example: what happens on `POST /api/v1/bookings`

1. `auth:sanctum` checks the token, and the rate limiter counts the attempt.
2. `StoreBookingRequest` validates the car and the dates (422 if they are wrong).
3. `BookingController::store()` passes them to the `CreateBooking` action.
4. `CreateBooking` opens a transaction and calls the repositories:
   - `CarRepository::findAndLock()` locks the car, so a second request for it has to wait.
   - `BookingRepository::carIsTakenBetween()` checks for an overlapping booking (409 if there is one).
   - `BookingRepository::createPending()` saves the booking with its price.
5. `BookingResource` picks the fields, and `ApiResponse::success()` sends them with a 201.

### Adding a query

Say you want to list a customer's bookings:

1. Add the method to the interface, `app/Repositories/Contracts/BookingRepository.php`:

   ```php
   /** @return LengthAwarePaginator<int, Booking> */
   public function paginateForUser(int $userId, int $perPage): LengthAwarePaginator;
   ```

2. Write the query in `app/Repositories/Eloquent/EloquentBookingRepository.php`:

   ```php
   public function paginateForUser(int $userId, int $perPage): LengthAwarePaginator
   {
       return Booking::query()->where('user_id', $userId)->latest()->paginate($perPage);
   }
   ```

   Both files import `Illuminate\Contracts\Pagination\LengthAwarePaginator`.

3. Type-hint `BookingRepository` in your controller or action. The container injects the Eloquent class.

For a new repository, create the interface and its class, then add one line to `$bindings`.

### Rules this code follows

- **Depend on the interface,** never on the Eloquent class. `tests/Unit/ArchitectureTest.php` fails if anything outside the providers uses one.
- **Name methods after what the app needs.** There is no base repository with a generic `update()`, because that would let code skip the status check in `transition()`. Profiles have no such rule, so `ProfileRepository` does have plain `create()`, `update()` and `delete()`.
- **Transactions belong to the action or job,** because one transaction spans more than one repository call.
- **Simple reads can skip the action.** The car search and the profile list have no business rules, so their controllers call the repository directly.
- **Repositories return Eloquent models,** which Resources, policies and the queue already work with. The interfaces hide the queries, not Eloquent itself.
- **Laravel's own lookups stay as they are.** Route model binding and the `exists` validation rules query the database directly.

### Is it worth it?

- **What you gain:** queries live in one place, actions read as business rules, and a rule can be tested with stand-in repositories and no database rows (see `tests/Feature/Actions/CreateBookingPriceTest.php`).
- **What it costs:** an extra interface and class per model. Eloquent already hides much of the database, so for an app this small, actions and model scopes alone would also work. The pattern pays off as more features share the same queries.

## Profiles: columns and validation

| Field | Column | Validation | Why |
|---|---|---|---|
| `user_id` | `BIGINT`, unique, foreign key | Must exist and have no profile yet. Defaults to the caller | The unique index guarantees one profile per user. It is set once, and updates ignore it. |
| `first_name`, `last_name` | `VARCHAR(100)` | Required, up to 100 characters | No pattern check, because real names contain Arabic, Sinhala, spaces, hyphens and apostrophes. |
| `email` | `VARCHAR(254)`, unique | Valid address, not used by another profile | 254 is the longest valid address. It is lowercased first, so `Sara@` and `sara@` count as the same one. |
| `phone` | `VARCHAR(16)` | E.164, such as `+971501234567` | A number type would lose the `+`. Spaces, dashes, dots and brackets are removed and `00` becomes `+`, so every number is stored one way. |
| `birthday` | `DATE` | `YYYY-MM-DD`, before today, within the last 120 years | A birthday has no time or time zone. |
| `age` | `TINYINT UNSIGNED` | Whole number from 0 to 120 that matches the birthday | The client's form fills it in from the birthday and sends it. `TINYINT` holds 0 to 255 in one byte. |
| `gender` | `VARCHAR(20)` | `male`, `female`, `other`, `prefer_not_to_say` | The PHP enum holds the list, so a new value needs no `ALTER TABLE`, unlike a MySQL `ENUM`. |
| `nationality` | `CHAR(2)` | One of the 249 ISO 3166-1 codes, such as `AE` | Free text would give "UAE", "Emirati" and "U.A.E." for one country. The client turns the code into a name in its own language. |
| `profile_picture` | `VARCHAR(255)` path, nullable | Optional JPG, PNG or WebP, up to 2 MB, 100 to 4000 pixels a side | The file is on a storage disk and the database keeps only its path. The type is read from the content, and SVG is refused because it can carry scripts. |

- **The profile email is not the login email.** It is contact information. Any logged-in user can edit profiles, so if this field changed the login email, one user could take over another's account.
- **Age and birthday must agree.** A mismatch gets a 422, and changing the birthday means sending the new age too. The client's date can be a day away from the server's UTC date, so within a day of a birthday either age is accepted.
- **A saved age goes out of date.** It is right when the profile is saved and is not updated on later birthdays. For rules such as a minimum driver age, use the birthday.
- **Pictures are private.** `profile_picture_url` is a signed link that works for 30 minutes. File names are random, and the client's file name is never used.
- **Updates are partial.** PUT and PATCH both change only the fields that are sent. Sending `profile_picture` as null removes the picture, and leaving it out keeps it.
- **Deleting is permanent.** The row and the picture are both removed, because this is personal data. A soft delete would keep it, and would also block the user and email from being used again.
- **Simultaneous requests.** Two requests can pass the duplicate check at the same moment. The unique index stops the second one, which gets a 409 and has its uploaded file removed.

## Profile pages (Blade and jQuery)

![The profile list, with a picture or initials, contact details, birthday, age, gender and nationality for each person](docs/images/profile-list.png)

| Edit a profile | Delete asks first |
|---|---|
| ![The edit form, filled in with one person's details](docs/images/profile-form.png) | ![A window asking to confirm before a profile is deleted](docs/images/delete-profile.png) |

| Page | What it does |
|---|---|
| `/profiles` | Lists the profiles, page by page, and deletes one after asking |
| `/profiles/create` | Adds a profile |
| `/profiles/{id}/edit` | Changes a profile |

Blade draws the empty page. jQuery then loads and saves the data through `/api/v1`, like any other client of the API.

### How the token reaches the API

There is no login page. The pages use one token, printed by the seeder:

```
.env                     API_TOKEN="1|abc..."        in quotes
  → config/services.php  'token' => env('API_TOKEN')
  → layout.blade.php     window.API_TOKEN = @js(config('services.api.token'));
  → api.js               $.ajaxSetup({ headers: { Authorization: `Bearer ${window.API_TOKEN}` } })
```

`$.ajaxSetup` adds the header to every `$.ajax` call, so no other file deals with the token. Seeding again makes new tokens, so update `.env` afterwards. If you cached the config, run `php artisan config:clear`.

> **For local use and demos only.** The token is in the page source, so anyone who can open the page can copy it and use the API as that user. A public site needs a login, for example Sanctum's cookie login, which keeps tokens out of the page.

### The files

| File | Job |
|---|---|
| `resources/views/components/layout.blade.php` | The page frame, and the token |
| `resources/views/components/field.blade.php` | A label, an input and the place for its error |
| `resources/views/profiles/` | The list, and one form shared by add and edit |
| `resources/js/api.js` | Calls the API, and shows messages |
| `resources/js/helpers.js` | Works out the age, and turns `AE` into a country name |
| `resources/js/profile-list.js` | List, paging and delete |
| `resources/js/profile-form.js` | Add and edit |

- **The API does the validation.** On a 422, `profile-form.js` puts each message from `errors` under the field with the same name. The rules are not repeated in JavaScript.
- **Age fills in from the birthday** and can still be typed over. When editing, it is worked out again, because the saved age may be out of date.
- **Values go into the page with `.text()`, never `.html()`,** so a name containing HTML is shown as text and cannot run as a script.
- **Deleting asks first,** in a `<dialog>`. Cancel has the focus, so pressing Enter by accident deletes nothing.

## Assumptions

- **Time.** Stored and returned in UTC. Clients send ISO 8601; an offset such as `+04:00` is converted, and a time without one is read as UTC.
- **Ranges are half-open** `[starts_at, ends_at)`. A car returned at 10:00 can be picked up again at 10:00.
- **Price** = days × `daily_rate_fils`, where every started 24-hour period is a day (minimum 1). Money is AED, stored as integer fils.
- **Which bookings hold a car:** `pending`, `confirmed` and `paid`. `cancelled` and `expired` free it. An unpaid booking holds the car for at most 30 minutes, plus up to 1 minute until the scheduler runs.
- **Statuses.** New bookings start `pending`, and a successful payment moves them to `paid`. `confirmed` is for bookings confirmed without online payment (for example corporate accounts); no endpoint sets it here.
- **Cancel** is for the owner only (403 for anyone else), and only while the booking is `pending` or `confirmed` (409 otherwise). Cancelling a paid booking needs a refund flow, which is out of scope.
- **Webhook.** Only `payment.succeeded` changes a booking; other event types are stored and marked processed. A payment for a booking that is already cancelled or expired is not applied. It is logged as a warning so someone can issue a refund.
- **Profile access.** Any logged-in user can list, view, change and delete every profile. That keeps the demo simple, but profiles hold personal data, so a real app would limit this to the owner and admins.
- **No minimum age** on a profile, since a minimum age to rent is a booking rule.
- **Limits.** Cars in `maintenance` are neither listed nor bookable. Booking attempts are limited to 10 a minute per user.

## Design notes

- **No double booking.** `CreateBooking` locks the car row (`CarRepository::findAndLock()`, which uses `lockForUpdate`) inside `DB::transaction()`, re-checks for overlaps, then inserts.
  - It locks the car rather than the bookings because you cannot lock a row that does not exist yet. The car row works as a per-car mutex.
  - The tests and development both use MySQL, because SQLite ignores `lockForUpdate`. With several simultaneous requests for one car, the first gets a 201 and the others wait for the lock and then get a 409.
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
- A CI test that fires parallel booking requests. So far that has only been checked by hand.
- Profiles: a policy limiting access to the owner and admins, phone and email verification, and a queued job that resizes pictures and strips their location data.
- A minimum driver age, checked against the profile's birthday when booking.
- A daily command that updates the saved age of everyone whose birthday it is.
- OpenAPI docs, and Sanctum token abilities and expiry.
