<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Models\MasterCountry;
use App\Models\MasterEducationLevel;
use App\Models\MasterEthnicity;
use App\Models\MasterGender;
use App\Models\MasterMaritalStatus;
use App\Models\MasterNationality;
use App\Models\MasterReligion;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MyProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_role_can_complete_all_six_sections_and_reach_100_percent_completeness(): void
    {
        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $user = User::factory()->admin()->create(['name' => 'Nama Awal']);

        $gender = MasterGender::where('name', 'Laki-Laki')->firstOrFail();
        $religionOther = MasterReligion::where('name', 'Lainnya')->firstOrFail();
        $religionIslam = MasterReligion::where('name', 'Islam')->firstOrFail();
        $wna = MasterNationality::where('name', 'WNA')->firstOrFail();
        $wni = MasterNationality::where('name', 'WNI')->firstOrFail();
        $japan = MasterCountry::where('name', 'Japan')->firstOrFail();
        $ethnicity = MasterEthnicity::where('name', 'Jawa')->firstOrFail();
        $status = MasterMaritalStatus::where('name', 'Menikah')->firstOrFail();
        $eduS1 = MasterEducationLevel::where('name', 'Diploma IV / Strata I')->firstOrFail();

        $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee('Identitas Diri');

        // Conditional validation: Lainnya requires religion_other & WNA requires country_id
        $this->actingAs($user)
            ->put(route('profile.identity.update'), [
                'full_name' => 'Budi Santoso',
                'ktp_number' => '3171011234560001',
                'birth_place' => 'Jakarta',
                'birth_date' => '1994-03-15',
                'domicile_address' => 'Jl. Sudirman No. 10',
                'phone_number' => '081234567890',
                'emergency_contact_name' => 'Siti',
                'emergency_contact_phone' => '081200001111',
                'emergency_contact_relation' => 'Istri',
                'gender_id' => $gender->id,
                'religion_id' => $religionOther->id,
                'nationality_id' => $wna->id,
                'ethnicity_id' => $ethnicity->id,
                'child_order' => 2,
                'marital_status_id' => $status->id,
            ])
            ->assertSessionHasErrors(['religion_other', 'country_id']);

        // Save Section 1 with conditional fields + Photo + KTP => 55%
        $this->actingAs($user)
            ->put(route('profile.identity.update'), [
                'full_name' => 'Budi Santoso',
                'ktp_number' => '3171011234560001',
                'birth_place' => 'Jakarta',
                'birth_date' => '1994-03-15',
                'domicile_address' => 'Jl. Sudirman No. 10',
                'phone_number' => '081234567890',
                'home_phone' => '0217778888',
                'emergency_contact_name' => 'Siti',
                'emergency_contact_phone' => '081200001111',
                'emergency_contact_relation' => 'Istri',
                'gender_id' => $gender->id,
                'religion_id' => $religionOther->id,
                'religion_other' => 'Penghayat Kepercayaan',
                'nationality_id' => $wna->id,
                'country_id' => $japan->id,
                'ethnicity_id' => $ethnicity->id,
                'child_order' => 2,
                'marital_status_id' => $status->id,
                'marriage_date' => '2020-08-17',
                'photo' => UploadedFile::fake()->image('photo.jpg', 800, 800),
                'ktp_file' => UploadedFile::fake()->image('ktp.jpg', 1200, 800),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Budi Santoso', $user->name);
        $this->assertSame(55, $user->profile->profile_completion_percentage);
        $this->assertFalse($user->profile->is_profile_complete);
        $this->assertSame('Penghayat Kepercayaan', $user->profile->religion_other);
        $this->assertSame($japan->id, $user->profile->country_id);

        // Switching back to Islam + WNI clears conditional values
        $this->actingAs($user)
            ->put(route('profile.identity.update'), [
                'full_name' => 'Budi Santoso',
                'ktp_number' => '3171011234560001',
                'birth_place' => 'Jakarta',
                'birth_date' => '1994-03-15',
                'domicile_address' => 'Jl. Sudirman No. 10',
                'phone_number' => '081234567890',
                'emergency_contact_name' => 'Siti',
                'emergency_contact_phone' => '081200001111',
                'emergency_contact_relation' => 'Istri',
                'gender_id' => $gender->id,
                'religion_id' => $religionIslam->id,
                'religion_other' => 'Should be cleared',
                'nationality_id' => $wni->id,
                'country_id' => $japan->id,
                'ethnicity_id' => $ethnicity->id,
                'child_order' => 2,
                'marital_status_id' => $status->id,
            ])
            ->assertRedirect();

        $user->profile->refresh();
        $this->assertNull($user->profile->religion_other);
        $this->assertNull($user->profile->country_id);

        // Save Section 2: Susunan Keluarga (auto CAPS LOCK) => +15% = 70%
        $this->actingAs($user)
            ->put(route('profile.family.update'), [
                'members' => [
                    [
                        'family_group' => 'asal',
                        'relation' => 'ayah',
                        'name' => 'slamet santoso',
                        'gender_id' => $gender->id,
                        'age' => 62,
                        'education_level_id' => $eduS1->id,
                        'occupation' => 'Wiraswasta',
                        'marital_status' => 'M',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('SLAMET SANTOSO', $user->familyMembers()->firstOrFail()->name);
        $this->assertSame(70, $user->profile->fresh()->profile_completion_percentage);

        // Save Section 3: Pendidikan, Kursus, Bahasa => +15% = 85%
        $this->actingAs($user)
            ->put(route('profile.education-skills.update'), [
                'educations' => [
                    [
                        'level' => 'UNIVERSITAS',
                        'school_name' => 'Universitas Indonesia',
                        'major' => 'Teknik Informatika',
                        'gpa' => '3.75',
                        'start_year' => 2012,
                        'end_year' => 2016,
                    ],
                ],
                'courses' => [
                    [
                        'course_name' => 'Pelatihan Laravel Enterprise',
                        'year' => 2023,
                        'duration' => '2 Minggu',
                        'certificate_status' => 'berijazah',
                        'funded_by' => 'Perusahaan',
                    ],
                ],
                'languages' => [
                    [
                        'type' => 'daerah',
                        'language_name' => 'Jawa',
                        'proficiency' => 'aktif',
                    ],
                    [
                        'type' => 'asing',
                        'language_name' => 'Inggris',
                        'proficiency' => 'aktif',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(85, $user->profile->fresh()->profile_completion_percentage);
        $this->assertCount(1, $user->educations()->get());
        $this->assertCount(1, $user->courses()->get());
        $this->assertCount(2, $user->languages()->get());

        // Save Section 4: Riwayat Pekerjaan (optional for completeness)
        $this->actingAs($user)
            ->put(route('profile.work-histories.update'), [
                'work_histories' => [
                    [
                        'start_year' => 2017,
                        'end_year' => 2022,
                        'company_name_address' => 'PT Maju Jaya, Jakarta',
                        'position' => 'Software Engineer',
                        'salary_and_benefits' => 'Rp 12.000.000 + BPJS',
                        'reason_for_leaving' => 'Mencari tantangan baru',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertCount(1, $user->workHistories()->get());

        // Save Section 5: Kegiatan Lain (Organisasi)
        $this->actingAs($user)
            ->put(route('profile.organizations.update'), [
                'organizations' => [
                    [
                        'organization_name' => 'Karang Taruna',
                        'type' => 'Sosial',
                        'year' => 2019,
                        'position' => 'Sekretaris',
                        'is_active' => true,
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertCount(1, $user->organizations()->get());

        // Save Section 6: Keterangan Lain — conditional validation check
        $this->actingAs($user)
            ->put(route('profile.additional.update'), [
                'weight_kg' => 68.5,
                'is_smoker' => false,
                'has_vision_impairment' => true,
                'vision_impairment_detail' => '',
                'has_severe_illness' => true,
                'severe_illness_year' => '',
                'severe_illness_duration' => '',
                'severe_illness_type' => '',
                'has_traffic_accident' => false,
                'has_psychotest' => false,
                'has_psychological_treatment' => false,
                'has_military_training' => false,
                'has_manipulated_data' => false,
                'has_misused_funds' => false,
                'has_police_record' => false,
                'has_drug_involvement' => false,
                'likes_reading' => false,
                'work_principles_order' => [
                    'Keahlian', 'Kedisiplinan', 'Kejujuran', 'Tanggung Jawab',
                    'Religiusitas', 'Sopan Santun', 'Komunikasi', 'Kerja Sama',
                ],
            ])
            ->assertSessionHasErrors([
                'vision_impairment_detail',
                'severe_illness_year',
                'severe_illness_duration',
                'severe_illness_type',
            ]);

        // Save valid Section 6 => +15% = 100% Lengkap
        $this->actingAs($user)
            ->put(route('profile.additional.update'), [
                'weight_kg' => 68.5,
                'is_smoker' => false,
                'has_vision_impairment' => true,
                'vision_impairment_detail' => 'Minus 1.5 kiri & kanan',
                'has_severe_illness' => false,
                'severe_illness_detail' => 'Should be cleared',
                'has_traffic_accident' => false,
                'has_psychotest' => false,
                'has_psychological_treatment' => false,
                'has_military_training' => false,
                'has_manipulated_data' => false,
                'has_misused_funds' => false,
                'has_police_record' => false,
                'has_drug_involvement' => false,
                'likes_reading' => false,
                'work_principles_order' => [
                    'Keahlian', 'Kedisiplinan', 'Kejujuran', 'Tanggung Jawab',
                    'Religiusitas', 'Sopan Santun', 'Komunikasi', 'Kerja Sama',
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $profile = $user->profile->fresh();
        $this->assertSame(100, $profile->profile_completion_percentage);
        $this->assertTrue($profile->is_profile_complete);
        $this->assertSame('Minus 1.5 kiri & kanan', $profile->vision_impairment_detail);
        $this->assertNull($profile->severe_illness_detail);
    }

    public function test_inactive_historical_master_value_still_appears_in_profile_dropdown(): void
    {
        $this->seed(MasterDataSeeder::class);
        $user = User::factory()->karyawan()->create();
        $ethnicity = MasterEthnicity::where('name', 'Baduy')->firstOrFail();

        $user->profile()->create([
            'full_name' => 'Rina',
            'ethnicity_id' => $ethnicity->id,
        ]);

        $ethnicity->update(['is_active' => false]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Baduy');
    }
}
