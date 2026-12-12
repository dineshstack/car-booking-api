<?php

namespace App\Providers;

use App\Repositories\Contracts\BookingRepository;
use App\Repositories\Contracts\CarRepository;
use App\Repositories\Contracts\PaymentEventRepository;
use App\Repositories\Contracts\ProfileRepository;
use App\Repositories\Eloquent\EloquentBookingRepository;
use App\Repositories\Eloquent\EloquentCarRepository;
use App\Repositories\Eloquent\EloquentPaymentEventRepository;
use App\Repositories\Eloquent\EloquentProfileRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The implementation the container injects for each repository interface.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        CarRepository::class => EloquentCarRepository::class,
        BookingRepository::class => EloquentBookingRepository::class,
        PaymentEventRepository::class => EloquentPaymentEventRepository::class,
        ProfileRepository::class => EloquentProfileRepository::class,
    ];

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Outside production, lazy loading throws, so an N+1 query fails the tests.
        Model::shouldBeStrict(! $this->app->isProduction());

        RateLimiter::for('bookings', fn (Request $request) => Limit::perMinute(10)
            ->by($request->user()?->id ?: $request->ip()));
    }
}
