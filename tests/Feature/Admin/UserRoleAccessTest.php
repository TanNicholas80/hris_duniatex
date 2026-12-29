<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_thirteen_user_roles_exist_with_expected_admin_privileges(): void
    {
        $this->assertCount(13, UserRole::cases());

        $adminRoles = [
            UserRole::SuperAdmin,
            UserRole::ItDivision,
            UserRole::HrManager,
            UserRole::Personalia,
            UserRole::AdminPersonalia,
        ];

        $profileOnlyRoles = [
            UserRole::Owner,
            UserRole::Direktur,
            UserRole::KoordinatorAkunting,
            UserRole::VpScm,
            UserRole::VpQuality,
            UserRole::FactoryManager,
            UserRole::Payroll,
            UserRole::Karyawan,
        ];

        foreach ($adminRoles as $role) {
            $this->assertTrue($role->isAdmin(), "{$role->value} should be admin");
        }

        foreach ($profileOnlyRoles as $role) {
            $this->assertFalse($role->isAdmin(), "{$role->value} should only access My Profile");
        }
    }

    public function test_non_admin_roles_only_access_my_profile_and_are_blocked_from_admin_menus(): void
    {
        $nonAdminRoles = [
            UserRole::Owner,
            UserRole::Direktur,
            UserRole::KoordinatorAkunting,
            UserRole::VpScm,
            UserRole::VpQuality,
            UserRole::FactoryManager,
            UserRole::Payroll,
            UserRole::Karyawan,
        ];

        foreach ($nonAdminRoles as $index => $role) {
            $employeeCode = str_pad((string) ($index + 100), 9, '0', STR_PAD_LEFT);
            $user = User::factory()->create([
                'role' => $role,
                'password' => Hash::make('secret123'),
            ]);
            $user->profile()->create([
                'employee_code' => $employeeCode,
            ]);

            $this->post('/login', [
                'nik' => $employeeCode,
                'password' => 'secret123',
            ])->assertRedirect(route('profile.edit'));

            $this->actingAs($user)->get(route('profile.edit'))->assertOk();
            $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($user)->get('/master-data/genders')->assertForbidden();

            $this->post('/logout');
        }
    }

    public function test_admin_roles_can_access_user_management_and_master_data(): void
    {
        foreach ([UserRole::SuperAdmin, UserRole::ItDivision, UserRole::HrManager, UserRole::Personalia, UserRole::AdminPersonalia] as $role) {
            $admin = User::factory()->create(['role' => $role]);

            $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
            $this->actingAs($admin)->get('/master-data/genders')->assertOk();
        }
    }
}
