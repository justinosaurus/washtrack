<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed default Administrator and Staff accounts.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Shop Administrator',
                'email' => 'admin@washtrack.local',
                'password' => Hash::make('password'),
                'role' => UserRole::Administrator,
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'staff'],
            [
                'name' => 'Counter Staff',
                'email' => 'staff@washtrack.local',
                'password' => Hash::make('password'),
                'role' => UserRole::Staff,
                'is_active' => true,
            ]
        );
    }
}
