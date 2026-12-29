<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\MasterEthnicity;
use App\Models\MasterGender;
use App\Models\MasterJobTitle;
use App\Models\MasterMaritalStatus;
use App\Models\MasterMpp;
use App\Models\MasterNationality;
use App\Models\MasterPlant;
use App\Models\MasterReligion;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_karyawan_cannot_access_user_management_routes(): void
    {
        $karyawan = User::factory()->karyawan()->create();
        $other = User::factory()->karyawan()->create();

        $this->actingAs($karyawan)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($karyawan)->get("/users/{$other->id}/profile")->assertForbidden();
        $this->actingAs($karyawan)->get("/users/{$other->id}/profile/edit")->assertForbidden();
        $this->actingAs($karyawan)->post('/users', [])->assertForbidden();
        $this->actingAs($karyawan)->delete("/users/{$other->id}")->assertForbidden();
    }

    public function test_admin_can_list_filter_create_update_toggle_and_delete_users_with_private_file_cleanup(): void
    {
        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
        $other = User::factory()->karyawan()->create(['name' => 'Bambang NonMatch', 'email' => 'bambang@hris.local']);
        $employee = User::factory()->karyawan()->create(['name' => 'Andi Wijaya', 'email' => 'andi@hris.local']);
        $employee->profile()->create([
            'full_name' => 'Andi Wijaya',
            'ktp_number' => '3171019988776655',
            'photo_path' => "employees/{$employee->id}/photo-sample.jpg",
            'profile_completion_percentage' => 100,
            'is_profile_complete' => true,
        ]);
        Storage::disk('local')->put("employees/{$employee->id}/photo-sample.jpg", 'fake-bytes');

        // List & search by KTP
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => '3171019988776655']))
            ->assertOk()
            ->assertSee('Andi Wijaya')
            ->assertDontSee($other->name);

        // Filter by completeness header filter (number operator)
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['filters' => ['completion' => ['op' => 'equals', 'val' => '100']]]))
            ->assertOk()
            ->assertSee('Andi Wijaya')
            ->assertDontSee($other->name);

        // Create user with Upload Data (HR) fields
        $wni = MasterNationality::where('name', 'WNI')->firstOrFail();
        $mpp = MasterMpp::where('name', 'Produksi')->firstOrFail();
        $job = MasterJobTitle::where('name', 'Operator')->firstOrFail();
        $plant = MasterPlant::where('name', 'DMST 1')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Dewi Lestari',
                'email' => 'dewi@hris.local',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => UserRole::Karyawan->value,
                'is_active' => '1',
                'ktp_number' => '3171014455667788',
                'employee_code' => '001234567',
                'nationality_id' => $wni->id,
                'contract_start_date' => '2026-01-01',
                'contract_end_date' => '2027-01-01',
                'salary' => 5500000,
                'bank_name' => 'BCA',
                'bank_account_number' => '0012345678',
                'join_date' => '2026-01-01',
                'mpp_id' => $mpp->id,
                'job_title_id' => $job->id,
                'payroll_plant_id' => $plant->id,
                'work_plant_id' => $plant->id,
                'unit_plant_id' => $plant->id,
                'is_blacklisted' => '0',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $dewi = User::where('email', 'dewi@hris.local')->firstOrFail();
        $this->assertSame(UserRole::Karyawan, $dewi->role);
        $this->assertSame('3171014455667788', $dewi->profile->ktp_number);
        $this->assertSame('001234567', $dewi->profile->employee_code);
        $this->assertSame('0012345678', $dewi->profile->bank_account_number);
        $this->assertSame($plant->id, $dewi->profile->unit_plant_id);

        // Update user
        $this->actingAs($admin)
            ->put(route('admin.users.update', $dewi), [
                'name' => 'Dewi Lestari Updated',
                'email' => 'dewi@hris.local',
                'role' => UserRole::HrManager->value,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame(UserRole::HrManager, $dewi->fresh()->role);

        // Toggle active
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $employee))
            ->assertRedirect();
        $this->assertFalse($employee->fresh()->is_active);

        // Hard delete removes user and private storage directory
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $employee))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $employee->id]);
        Storage::disk('local')->assertMissing("employees/{$employee->id}/photo-sample.jpg");
    }

    public function test_admin_cannot_delete_deactivate_or_demote_self_or_lock_out_sole_active_admin(): void
    {
        $soleAdmin = User::factory()->admin()->create();

        // Cannot delete self
        $this->actingAs($soleAdmin)
            ->delete(route('admin.users.destroy', $soleAdmin))
            ->assertForbidden();

        // Cannot toggle-deactivate self
        $this->actingAs($soleAdmin)
            ->patch(route('admin.users.toggle-status', $soleAdmin))
            ->assertForbidden();

        // Cannot demote or deactivate self via update
        $this->actingAs($soleAdmin)
            ->put(route('admin.users.update', $soleAdmin), [
                'name' => $soleAdmin->name,
                'email' => $soleAdmin->email,
                'role' => UserRole::Karyawan->value,
                'is_active' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $soleAdmin->refresh();
        $this->assertSame(UserRole::SuperAdmin, $soleAdmin->role);
        $this->assertTrue($soleAdmin->is_active);
    }

    public function test_admin_can_view_and_edit_employee_profile_sections(): void
    {
        $this->seed(MasterDataSeeder::class);

        $admin = User::factory()->admin()->create();
        $employee = User::factory()->karyawan()->create(['name' => 'Rudi Hartono']);

        $this->actingAs($admin)
            ->get(route('admin.users.profile.show', $employee))
            ->assertOk()
            ->assertSee('Rudi Hartono');

        $this->actingAs($admin)
            ->get(route('admin.users.profile.edit', $employee))
            ->assertOk()
            ->assertSee('Identitas Diri');

        $this->actingAs($admin)
            ->put(route('admin.users.profile.identity.update', $employee), [
                'full_name' => 'Rudi Hartono Edited',
                'ktp_number' => '3171015555666677',
                'birth_place' => 'Bandung',
                'birth_date' => '1992-01-10',
                'domicile_address' => 'Jl. Asia Afrika No. 5',
                'phone_number' => '081355556666',
                'emergency_contact_name' => 'Maya',
                'emergency_contact_phone' => '081377778888',
                'emergency_contact_relation' => 'Istri',
                'gender_id' => MasterGender::firstOrFail()->id,
                'religion_id' => MasterReligion::where('name', 'Islam')->firstOrFail()->id,
                'nationality_id' => MasterNationality::where('name', 'WNI')->firstOrFail()->id,
                'ethnicity_id' => MasterEthnicity::firstOrFail()->id,
                'child_order' => 1,
                'marital_status_id' => MasterMaritalStatus::firstOrFail()->id,
            ])
            ->assertRedirect(route('admin.users.profile.edit', ['user' => $employee, 'tab' => 'identity']))
            ->assertSessionHas('success');

        $this->assertSame('Rudi Hartono Edited', $employee->fresh()->name);
        $this->assertSame('3171015555666677', $employee->profile()->firstOrFail()->ktp_number);
    }

    public function test_user_table_supports_header_sorting_and_string_number_date_column_filters_without_top_dropdowns(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Zebra Admin',
            'created_at' => '2026-01-15 10:00:00',
        ]);
        $budi = User::factory()->karyawan()->create([
            'name' => 'Alpha Budi',
            'email' => 'budi@hris.local',
            'created_at' => '2026-02-10 08:00:00',
        ]);
        $budi->profile()->create(['profile_completion_percentage' => 70, 'is_profile_complete' => false]);

        $citra = User::factory()->create([
            'name' => 'Beta Citra',
            'email' => 'citra@hris.local',
            'role' => UserRole::Payroll,
            'is_active' => false,
            'created_at' => '2026-03-20 12:00:00',
        ]);
        $citra->profile()->create(['profile_completion_percentage' => 100, 'is_profile_complete' => true]);

        User::factory()->karyawan()->create([
            'name' => 'Delta Zero',
            'email' => 'delta@hris.local',
            'created_at' => '2026-01-15 10:00:00',
        ]);

        // Top dropdowns removed, searchbar retained, header filter operators rendered
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Cari nama, email, No KTP...')
            ->assertSee('FILTER: USER / KARYAWAN')
            ->assertSee('Start With')
            ->assertSee('Greater Than Or Equal')
            ->assertDontSee('Semua Status Akun')
            ->assertDontSee('Semua Kelengkapan');

        // Ascending & descending sort on user name
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['sort' => 'user', 'direction' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Budi', 'Beta Citra', 'Zebra Admin']);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['sort' => 'user', 'direction' => 'desc']))
            ->assertOk()
            ->assertSeeInOrder(['Zebra Admin', 'Beta Citra', 'Alpha Budi']);

        // String column filter (Start With on user & Contains on role label)
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['filters' => ['user' => ['op' => 'starts_with', 'val' => 'Alpha']]]))
            ->assertOk()
            ->assertSee('Alpha Budi')
            ->assertDontSee('Beta Citra');

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['filters' => ['role' => ['op' => 'equals', 'val' => 'Payroll']]]))
            ->assertOk()
            ->assertSee('Beta Citra')
            ->assertDontSee('Alpha Budi');

        // Number column filter (Greater Than Or Equal on completion)
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['filters' => ['completion' => ['op' => 'gte', 'val' => '70']]]))
            ->assertOk()
            ->assertSee('Alpha Budi')
            ->assertSee('Beta Citra')
            ->assertDontSee('Delta Zero');

        // Date column filter (Greater Than on created_at)
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['filters' => ['created_at' => ['op' => 'gt', 'val' => '2026-02-15']]]))
            ->assertOk()
            ->assertSee('Beta Citra')
            ->assertDontSee('Alpha Budi')
            ->assertDontSee('Delta Zero');

        // Multi-column sorting (1st by status desc -> Aktif first, 2nd by user asc -> Alpha Budi before Delta Zero)
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['sorts' => ['status' => 'desc', 'user' => 'asc']]))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Budi', 'Delta Zero', 'Beta Citra'])
            ->assertSee('sorts%5Bstatus%5D=desc&amp;sorts%5Buser%5D=desc', false); // 2nd click on user toggles asc -> desc

        // 3-state sort cycle on user: none -> asc -> desc -> removed (preserving other sorted column)
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['sorts' => ['status' => 'desc', 'user' => 'desc']]))
            ->assertOk()
            ->assertSee('href="http://localhost:8000/users?sorts%5Bstatus%5D=desc"', false)
            ->assertSee('Hapus urutan User / Karyawan')
            ->assertSee('name="per_page"', false);
    }
}
