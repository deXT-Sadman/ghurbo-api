<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        // Password is hashed automatically by the User model's "hashed" cast.
        User::updateOrCreate(
            ['email' => 'traveler@ghurbo.demo'],
            [
                'name' => 'Demo Traveler',
                'password' => 'password',
                'role' => User::ROLE_TRAVELER,
            ],
        );

        User::updateOrCreate(
            ['email' => 'admin@ghurbo.demo'],
            [
                'name' => 'Demo Admin',
                'password' => 'password',
                'role' => User::ROLE_ADMIN,
            ],
        );
    }
}
