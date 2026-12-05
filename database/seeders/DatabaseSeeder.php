<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Admin
        User::updateOrCreate(
            ['email' => 'admin@flipshotel.com'],
            [
                'name' => 'Administrator Flips Hotel',
                'phone' => '081200000001',
                'role' => User::ROLE_ADMIN,
                'password' => Hash::make('password'),
            ]
        );

        // Resepsionis
        User::updateOrCreate(
            ['email' => 'resepsionis@flipshotel.com'],
            [
                'name' => 'Rina Kusuma',
                'phone' => '081200000011',
                'role' => User::ROLE_RECEPTIONIST,
                'password' => Hash::make('password'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'resepsionis2@flipshotel.com'],
            [
                'name' => 'Dimas Pratama',
                'phone' => '081200000012',
                'role' => User::ROLE_RECEPTIONIST,
                'password' => Hash::make('password'),
            ]
        );
    }
}
