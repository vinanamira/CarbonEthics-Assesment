<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@carbonethics.com'],
            [
                'name'              => 'Admin CarbonEthics',
                'password'          => Hash::make('password'),
                'role'              => User::ROLE_ADMIN,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'user@carbonethics.com'],
            [
                'name'              => 'User CarbonEthics',
                'password'          => Hash::make('password'),
                'role'              => User::ROLE_USER,
                'email_verified_at' => now(),
            ]
        );

        if (Product::count() === 0) {
            Product::factory()->count(8)->create();
            Product::factory()->inactive()->count(2)->create();
        }
    }
}
