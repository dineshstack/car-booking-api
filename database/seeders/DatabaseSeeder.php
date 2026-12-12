<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Car;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $branch = Branch::factory()->create([
            'name' => 'Dubai Marina',
            'city' => 'Dubai',
        ]);

        Car::factory()->count(5)->for($branch)->create();

        foreach (['alice@example.com', 'bob@example.com'] as $email) {
            $user = User::factory()->create(['email' => $email]);
            $token = $user->createToken('dev')->plainTextToken;

            $this->command->info("{$email} → {$token}");
        }

        // Bob has none, so there is someone to create a profile for.
        Profile::factory()->for(User::firstWhere('email', 'alice@example.com'))->create();
    }
}
