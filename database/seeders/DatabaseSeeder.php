<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $branch = \App\Models\Branch::factory()->create([
            'name' => 'Main Branch',
            'city' => 'Dubai',
        ]);

        Car::factory(10)->for($branch)->create();

        foreach (['alice@example.com', 'bob@example.com'] as $email) {
            $user = User::factory()->create(['email' => $email]);
            $token = $user->createToken('dev')->plainTextToken;

            $this->command->info("{$email} → {$token}");
        }
    }
}
