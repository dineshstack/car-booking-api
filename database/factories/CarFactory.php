<?php

namespace Database\Factories;

use App\Enums\CarStatus;
use App\Models\Branch;
use App\Models\Car;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Car>
 */
class CarFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'plate' => fake()->unique()->regexify('[A-Z]{1}-[0-9]{5}'),
            'model' => fake()->randomElement(['Toyota Camry', 'Nissan Patrol', 'Kia Pegas', 'Hyundai Tucson', 'Mitsubishi Attrage']),
            'daily_rate_fils' => fake()->numberBetween(10_000, 50_000),
            'status' => CarStatus::Active,
        ];
    }

    public function maintenance(): static
    {
        return $this->state(fn () => ['status' => CarStatus::Maintenance]);
    }
}
