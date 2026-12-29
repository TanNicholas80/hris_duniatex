<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\ProfileSection;
use App\Enums\UserRole;
use App\Models\MasterEthnicity;
use App\Models\MasterGender;
use App\Models\MasterMaritalStatus;
use App\Models\MasterNationality;
use App\Models\MasterReligion;
use App\Models\User;
use App\Support\RolePermissionMatrix;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RolePermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_permission_matrix_matches_excel_user_id_sheet(): void
    {
        // Super Admin: all TRUE across all 9 sections
        foreach (ProfileSection::cases() as $section) {
            $this->assertTrue(RolePermissionMatrix::can(UserRole::SuperAdmin, $section, 'read'));
            $this->assertTrue(RolePermissionMatrix::can(UserRole::SuperAdmin, $section, 'create'));
            $this->assertTrue(RolePermissionMatrix::can(UserRole::SuperAdmin, $section, 'update'));
        }
        $this->assertTrue(RolePermissionMatrix::can(UserRole::SuperAdmin, ProfileSection::Identity, 'upload'));

        // IT Division: TRUE on 1-6 and 9 (+ upload), FALSE on Contract & Payroll
        $this->assertTrue(RolePermissionMatrix::can(UserRole::ItDivision, ProfileSection::Identity, 'upload'));
        $this->assertTrue(RolePermissionMatrix::can(UserRole::ItDivision, ProfileSection::Education, 'update'));
        $this->assertTrue(RolePermissionMatrix::can(UserRole::ItDivision, ProfileSection::Employment, 'update'));
        $this->assertFalse(RolePermissionMatrix::can(UserRole::ItDivision, ProfileSection::Contract, 'read'));
        $this->assertFalse(RolePermissionMatrix::can(UserRole::ItDivision, ProfileSection::Payroll, 'read'));

        // Read-only leadership roles: only Read on Identity & Family
        foreach ([UserRole::Owner, UserRole::Direktur, UserRole::KoordinatorAkunting, UserRole::VpScm, UserRole::VpQuality, UserRole::FactoryManager] as $role) {
            $this->assertTrue(RolePermissionMatrix::can($role, ProfileSection::Identity, 'read'));
            $this->assertFalse(RolePermissionMatrix::can($role, ProfileSection::Identity, 'update'));
            $this->assertFalse(RolePermissionMatrix::can($role, ProfileSection::Identity, 'upload'));
            $this->assertTrue(RolePermissionMatrix::can($role, ProfileSection::Family, 'read'));
            $this->assertFalse(RolePermissionMatrix::can($role, ProfileSection::Family, 'update'));
            $this->assertFalse(RolePermissionMatrix::can($role, ProfileSection::Payroll, 'read'));
            $this->assertFalse(RolePermissionMatrix::can($role, ProfileSection::Contract, 'read'));
            $this->assertFalse(RolePermissionMatrix::can($role, ProfileSection::Employment, 'read'));
        }

        // Payroll: Read Identity & Family, full CRU on Payroll
        $this->assertTrue(RolePermissionMatrix::can(UserRole::Payroll, ProfileSection::Identity, 'read'));
        $this->assertFalse(RolePermissionMatrix::can(UserRole::Payroll, ProfileSection::Identity, 'update'));
        $this->assertTrue(RolePermissionMatrix::can(UserRole::Payroll, ProfileSection::Payroll, 'create'));
        $this->assertTrue(RolePermissionMatrix::can(UserRole::Payroll, ProfileSection::Payroll, 'read'));
        $this->assertTrue(RolePermissionMatrix::can(UserRole::Payroll, ProfileSection::Payroll, 'update'));
        $this->assertFalse(RolePermissionMatrix::can(UserRole::Payroll, ProfileSection::Contract, 'read'));

        // HR Manager: Update Identity & Family (no Upload, no Family Create), CRU on Contract & Employment
        $this->assertFalse(RolePermissionMatrix::can(UserRole::HrManager, ProfileSection::Identity, 'upload'));
        $this->assertTrue(RolePermissionMatrix::can(UserRole::HrManager, ProfileSection::Identity, 'update'));
        $this->assertFalse(RolePermissionMatrix::can(UserRole::HrManager, ProfileSection::Family, 'create'));
        $this->assertTrue(RolePermissionMatrix::can(UserRole::HrManager, ProfileSection::Family, 'update'));
        $this->assertTrue(RolePermissionMatrix::can(UserRole::HrManager, ProfileSection::Contract, 'update'));
        $this->assertTrue(RolePermissionMatrix::can(UserRole::HrManager, ProfileSection::Employment, 'update'));
        $this->assertFalse(RolePermissionMatrix::can(UserRole::HrManager, ProfileSection::Payroll, 'read'));

        // Personalia & Admin Personalia: Upload + CRU on Identity, Family, Contract, Employment; FALSE on others
        foreach ([UserRole::Personalia, UserRole::AdminPersonalia] as $role) {
            $this->assertTrue(RolePermissionMatrix::can($role, ProfileSection::Identity, 'upload'));
            $this->assertTrue(RolePermissionMatrix::can($role, ProfileSection::Family, 'create'));
            $this->assertTrue(RolePermissionMatrix::can($role, ProfileSection::Contract, 'update'));
            $this->assertTrue(RolePermissionMatrix::can($role, ProfileSection::Employment, 'update'));
            $this->assertFalse(RolePermissionMatrix::can($role, ProfileSection::Education, 'read'));
            $this->assertFalse(RolePermissionMatrix::can($role, ProfileSection::Payroll, 'read'));
        }

        // Karyawan: Identity Read+Update (NO Upload), Family Create+Read+Update, all others FALSE
        $this->assertFalse(RolePermissionMatrix::can(UserRole::Karyawan, ProfileSection::Identity, 'upload'));
        $this->assertTrue(RolePermissionMatrix::can(UserRole::Karyawan, ProfileSection::Identity, 'read'));
        $this->assertTrue(RolePermissionMatrix::can(UserRole::Karyawan, ProfileSection::Identity, 'update'));
        $this->assertTrue(RolePermissionMatrix::can(UserRole::Karyawan, ProfileSection::Family, 'create'));
        $this->assertTrue(RolePermissionMatrix::can(UserRole::Karyawan, ProfileSection::Family, 'update'));
        $this->assertFalse(RolePermissionMatrix::can(UserRole::Karyawan, ProfileSection::Education, 'read'));
        $this->assertFalse(RolePermissionMatrix::can(UserRole::Karyawan, ProfileSection::Payroll, 'read'));
    }

    public function test_karyawan_can_update_identity_text_and_family_but_is_forbidden_from_uploading_files_or_updating_restricted_tabs(): void
    {
        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $karyawan = User::factory()->karyawan()->create();

        // Can view My Profile showing Identitas Diri & Susunan Keluarga, not Kontrak/Penggajian/Pendidikan
        $this->actingAs($karyawan)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('1. Identitas Diri')
            ->assertSee('2. Susunan Keluarga')
            ->assertDontSee('3. Pendidikan &amp; Ketrampilan', false)
            ->assertDontSee('8. Penggajian');

        // Can update Identitas Diri text without upload
        $this->actingAs($karyawan)
            ->put(route('profile.identity.update'), [
                'full_name' => 'Karyawan Biasa',
                'ktp_number' => '3171011234560011',
                'birth_place' => 'Solo',
                'birth_date' => '1996-02-02',
                'domicile_address' => 'Jl. Slamet Riyadi',
                'phone_number' => '081234567890',
                'emergency_contact_name' => 'Budi',
                'emergency_contact_phone' => '081200001111',
                'emergency_contact_relation' => 'Ayah',
                'gender_id' => MasterGender::firstOrFail()->id,
                'religion_id' => MasterReligion::where('name', 'Islam')->firstOrFail()->id,
                'nationality_id' => MasterNationality::where('name', 'WNI')->firstOrFail()->id,
                'ethnicity_id' => MasterEthnicity::firstOrFail()->id,
                'marital_status_id' => MasterMaritalStatus::firstOrFail()->id,
            ])
            ->assertRedirect();

        // Cannot upload photo/ktp/kk (Upload = FALSE for Karyawan)
        $this->actingAs($karyawan)
            ->put(route('profile.identity.update'), [
                'full_name' => 'Karyawan Biasa',
                'ktp_number' => '3171011234560011',
                'birth_place' => 'Solo',
                'birth_date' => '1996-02-02',
                'domicile_address' => 'Jl. Slamet Riyadi',
                'phone_number' => '081234567890',
                'emergency_contact_name' => 'Budi',
                'emergency_contact_phone' => '081200001111',
                'emergency_contact_relation' => 'Ayah',
                'gender_id' => MasterGender::firstOrFail()->id,
                'religion_id' => MasterReligion::where('name', 'Islam')->firstOrFail()->id,
                'nationality_id' => MasterNationality::where('name', 'WNI')->firstOrFail()->id,
                'ethnicity_id' => MasterEthnicity::firstOrFail()->id,
                'marital_status_id' => MasterMaritalStatus::firstOrFail()->id,
                'photo' => UploadedFile::fake()->image('photo.jpg', 200, 200),
            ])
            ->assertForbidden();

        // Forbidden from restricted sections
        $this->actingAs($karyawan)->put(route('profile.education-skills.update'), [])->assertForbidden();
        $this->actingAs($karyawan)->put(route('profile.payroll.update'), [])->assertForbidden();
        $this->actingAs($karyawan)->put(route('profile.contract.update'), [])->assertForbidden();
        $this->actingAs($karyawan)->put(route('profile.employment-status.update'), [])->assertForbidden();
    }

    public function test_owner_is_read_only_and_payroll_can_update_own_payroll_section(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Owner]);
        $payroll = User::factory()->create(['role' => UserRole::Payroll]);

        // Owner cannot update Identitas or Susunan Keluarga
        $this->actingAs($owner)->get(route('profile.edit'))->assertOk()->assertSee('Mode Hanya Baca');
        $this->actingAs($owner)->put(route('profile.identity.update'), [])->assertForbidden();
        $this->actingAs($owner)->put(route('profile.family.update'), [])->assertForbidden();

        // Payroll sees Penggajian tab and can update Penggajian, but cannot update Identitas or Kontrak
        $this->actingAs($payroll)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('8. Penggajian')
            ->assertDontSee('7. Kontrak Kerja');

        $this->actingAs($payroll)->put(route('profile.identity.update'), [])->assertForbidden();
        $this->actingAs($payroll)->put(route('profile.contract.update'), [])->assertForbidden();

        $this->actingAs($payroll)
            ->put(route('profile.payroll.update'), [
                'salary' => 15000000,
                'bank_name' => 'BCA',
                'bank_account_number' => '1234567890',
            ])
            ->assertRedirect(route('profile.edit', ['tab' => 'payroll']))
            ->assertSessionHas('success');

        $profile = $payroll->profile()->firstOrFail();
        $this->assertSame(15000000.0, $profile->salary);
        $this->assertSame('BCA', $profile->bank_name);
        $this->assertSame('1234567890', $profile->bank_account_number);
    }

    public function test_hr_manager_can_update_existing_family_but_cannot_create_new_family_rows(): void
    {
        $this->seed(MasterDataSeeder::class);
        $hrManager = User::factory()->create(['role' => UserRole::HrManager]);
        $employee = User::factory()->karyawan()->create();

        $gender = MasterGender::firstOrFail();
        $employee->familyMembers()->create([
            'family_group' => 'asal',
            'relation' => 'ayah',
            'sequence' => 1,
            'name' => 'AYAH LAMA',
            'gender_id' => $gender->id,
        ]);

        // Adding 2 rows (creating a new row) is blocked for HR Manager (Create = FALSE)
        $this->actingAs($hrManager)
            ->put(route('admin.users.profile.family.update', $employee), [
                'members' => [
                    ['family_group' => 'asal', 'relation' => 'ayah', 'name' => 'AYAH BARU', 'gender_id' => $gender->id],
                    ['family_group' => 'asal', 'relation' => 'ibu', 'name' => 'IBU BARU', 'gender_id' => $gender->id],
                ],
            ])
            ->assertForbidden();

        // Updating the existing 1 row succeeds (Update = TRUE)
        $this->actingAs($hrManager)
            ->put(route('admin.users.profile.family.update', $employee), [
                'members' => [
                    ['family_group' => 'asal', 'relation' => 'ayah', 'name' => 'ayah updated', 'gender_id' => $gender->id],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('AYAH UPDATED', $employee->familyMembers()->firstOrFail()->name);
    }
}
