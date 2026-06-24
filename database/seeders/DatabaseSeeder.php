<?php

namespace Database\Seeders;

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

        User::firstOrCreate([
            'email' => 'hatdog@example.com',
        ], ['name' => 'Mon', 'password' => 'z']);

        if (User::count('id') < 50) {


            $users = User::factory(50)->create();

            $this->command->info("50 Users has been added to database");
        }
    }
}
