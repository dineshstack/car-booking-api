<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\Profile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+9715########'),
            'birthday' => fake()->dateTimeBetween('-70 years', '-21 years')->format('Y-m-d'),
            'age' => fn (array $attributes) => Carbon::parse($attributes['birthday'])->age,
            'gender' => fake()->randomElement(Gender::cases()),
            'nationality' => fake()->randomElement(['AE', 'EG', 'GB', 'IN', 'LK', 'PH', 'PK']),
            'profile_picture_path' => null,
        ];
    }
}
