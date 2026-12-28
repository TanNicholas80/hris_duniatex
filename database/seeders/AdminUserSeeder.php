<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@hris.local'],
            [
                'name' => 'Super Admin HRIS',
                'password' => Hash::make('password123'),
                'role' => UserRole::SuperAdmin,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'karyawan@hris.local'],
            [
                'name' => 'Karyawan Demo',
                'password' => Hash::make('password123'),
                'role' => UserRole::Karyawan,
                'is_active' => true,
            ]
        );
    }
}
