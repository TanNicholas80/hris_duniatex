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
        $admin = User::updateOrCreate(
            ['email' => 'admin@hris.local'],
            [
                'name' => 'Super Admin HRIS',
                'password' => Hash::make('password123'),
                'role' => UserRole::SuperAdmin,
                'is_active' => true,
            ]
        );
        $admin->profile()->updateOrCreate(
            ['user_id' => $admin->id],
            [
                'full_name' => 'Super Admin HRIS',
                'employee_code' => '000000001',
                'ktp_number' => '3171010000000001',
            ]
        );

        $karyawan = User::updateOrCreate(
            ['email' => 'karyawan@hris.local'],
            [
                'name' => 'Karyawan Demo',
                'password' => Hash::make('password123'),
                'role' => UserRole::Karyawan,
                'is_active' => true,
            ]
        );
        $karyawan->profile()->updateOrCreate(
            ['user_id' => $karyawan->id],
            [
                'full_name' => 'Karyawan Demo',
                'employee_code' => '000000002',
                'ktp_number' => '3171010000000002',
            ]
        );
    }
}
