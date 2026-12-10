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
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // A related model. Import App\Models\Branch.
            'branch_id' => Branch::factory(),
            'plate' => fake()->unique()->regexify('[A-Z]{2}[0-9]{4}'),
            'model' => fake()->randomElement(['Toyota Camry', 'Honda Accord', 'Ford Mustang', 'Chevrolet Malibu', 'Nissan Altima']),
            'daily_rate_fils' => fake()->numberBetween(10000, 50000),

            // An enum. Import App\Enums\CarStatus.
            'status' => CarStatus::Active,
        ];
    }

    public function maintenance(): static
    {
        return $this->state(fn() => ['status' => CarStatus::Maintenance]);
    }
}
