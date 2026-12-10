<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'car_id' => Car::factory(),
            'starts_at' => now()->addDay()->startOfHour(),
            'ends_at' => fn (array $attributes) => Carbon::parse($attributes['starts_at'])->addDays(2),
            'total_fils' => fake()->numberBetween(20_000, 100_000),
            'status' => BookingStatus::Pending,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Confirmed]);
    }

    public function paid(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Paid]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Cancelled]);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Expired]);
    }
}
