<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\EmployeeProfile;
use App\Models\MasterCountry;
use App\Models\MasterEducationLevel;
use App\Models\MasterEthnicity;
use App\Models\MasterGender;
use App\Models\MasterMaritalStatus;
use App\Models\MasterNationality;
use App\Models\MasterReligion;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_data_seeder_populates_exact_excel_master_counts_and_is_idempotent(): void
    {
        $this->seed(MasterDataSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->assertSame(2, MasterGender::count());
        $this->assertSame(7, MasterReligion::count());
        $this->assertSame(2, MasterNationality::count());
        $this->assertSame(240, MasterCountry::count());
        $this->assertSame(75, MasterEthnicity::count());
        $this->assertSame(4, MasterMaritalStatus::count());
        $this->assertSame(10, MasterEducationLevel::count());

        $lainnya = MasterReligion::where('name', 'Lainnya')->first();
        $this->assertNotNull($lainnya);
        $this->assertTrue($lainnya->requires_custom_text);

        $islam = MasterReligion::where('name', 'Islam')->first();
        $this->assertNotNull($islam);
        $this->assertFalse($islam->requires_custom_text);

        $wna = MasterNationality::where('name', 'WNA')->first();
        $this->assertNotNull($wna);
        $this->assertTrue($wna->requires_country);

        $wni = MasterNationality::where('name', 'WNI')->first();
        $this->assertNotNull($wni);
        $this->assertFalse($wni->requires_country);
    }

    public function test_admin_user_seeder_creates_default_admin_and_karyawan_accounts(): void
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $admin = User::where('email', 'admin@hris.local')->first();
        $karyawan = User::where('email', 'karyawan@hris.local')->first();

        $this->assertNotNull($admin);
        $this->assertSame(UserRole::SuperAdmin, $admin->role);
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->is_active);

        $this->assertNotNull($karyawan);
        $this->assertSame(UserRole::Karyawan, $karyawan->role);
        $this->assertTrue($karyawan->isKaryawan());
        $this->assertTrue($karyawan->is_active);
    }

    public function test_user_profile_and_child_relationships_persist_cleanly(): void
    {
        $this->seed(MasterDataSeeder::class);

        $user = User::factory()->create();
        $gender = MasterGender::firstOrFail();
        $religion = MasterReligion::where('name', 'Islam')->firstOrFail();
        $nationality = MasterNationality::where('name', 'WNI')->firstOrFail();
        $ethnicity = MasterEthnicity::where('name', 'Jawa')->firstOrFail();
        $status = MasterMaritalStatus::where('name', 'Menikah')->firstOrFail();
        $education = MasterEducationLevel::where('name', 'Diploma IV / Strata I')->firstOrFail();

        $profile = EmployeeProfile::create([
            'user_id' => $user->id,
            'full_name' => 'Budi Santoso',
            'ktp_number' => '3171011234560001',
            'gender_id' => $gender->id,
            'religion_id' => $religion->id,
            'nationality_id' => $nationality->id,
            'ethnicity_id' => $ethnicity->id,
            'marital_status_id' => $status->id,
        ]);

        $user->familyMembers()->create([
            'family_group' => 'asal',
            'relation' => 'ayah',
            'sequence' => 1,
            'name' => 'SLAMET SANTOSO',
            'gender_id' => $gender->id,
            'age' => 60,
            'education_level_id' => $education->id,
            'occupation' => 'Pensiunan',
            'marital_status' => 'M',
        ]);

        $loaded = User::with([
            'profile.gender',
            'profile.religion',
            'profile.nationality',
            'profile.ethnicity',
            'profile.maritalStatus',
            'familyMembers.gender',
            'familyMembers.educationLevel',
            'educations',
            'courses',
            'languages',
            'workHistories',
            'organizations',
        ])->findOrFail($user->id);

        $this->assertSame($profile->id, $loaded->profile->id);
        $this->assertSame('Islam', $loaded->profile->religion->name);
        $this->assertCount(1, $loaded->familyMembers);
        $this->assertSame('SLAMET SANTOSO', $loaded->familyMembers->first()->name);
    }
}
