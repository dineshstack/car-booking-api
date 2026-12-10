<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Car;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // A related model. Import App\Models\User.
            'user_id' => User::factory(),
            'car_id' => Car::factory(),
            'starts_at' => now()->addDay()->startOfHour(),

            // A value that depends on another attribute. copy() matters: now() is mutable,
            // so without it you'd also shift starts_at.
            'ends_at' => fn(array $attributes) => $attributes['starts_at']->copy()->addDays(2),
            'total_fils' => fake()->numberBetween(20000, 100000),

            // An enum. Import App\Enums\BookingStatus.
            'status' => BookingStatus::Pending,
        ];
    }
}
