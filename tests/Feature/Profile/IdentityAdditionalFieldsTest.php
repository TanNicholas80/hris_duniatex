<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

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

class IdentityAdditionalFieldsTest extends TestCase
{
    use RefreshDatabase;

    public function test_identity_saves_kk_number_compressed_kk_scan_and_bpjs_numbers_with_idor_protection(): void
    {
        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $owner = User::factory()->karyawan()->create();
        $other = User::factory()->karyawan()->create();
        $admin = User::factory()->admin()->create();

        $payload = [
            'full_name' => 'Andi Pratama',
            'ktp_number' => '3171011234560008',
            'kk_number' => '3171019876543210',
            'kk_file' => UploadedFile::fake()->image('kk.jpg', 1800, 1200),
            'bpjs_kesehatan_number' => '0001234567890',
            'bpjs_ketenagakerjaan_number' => '21001234567',
            'birth_place' => 'Surabaya',
            'birth_date' => '1993-07-12',
            'domicile_address' => 'Jl. Diponegoro No. 12',
            'phone_number' => '081234567890',
            'emergency_contact_name' => 'Siti',
            'emergency_contact_phone' => '081299998888',
            'emergency_contact_relation' => 'Ibu',
            'gender_id' => MasterGender::firstOrFail()->id,
            'religion_id' => MasterReligion::where('name', 'Islam')->firstOrFail()->id,
            'nationality_id' => MasterNationality::where('name', 'WNI')->firstOrFail()->id,
            'ethnicity_id' => MasterEthnicity::firstOrFail()->id,
            'marital_status_id' => MasterMaritalStatus::firstOrFail()->id,
        ];

        $this->actingAs($admin)
            ->put(route('admin.users.profile.identity.update', $owner), $payload)
            ->assertRedirect(route('admin.users.profile.edit', ['user' => $owner, 'tab' => 'identity']))
            ->assertSessionHas('success');

        $profile = $owner->profile()->firstOrFail();
        $this->assertSame('3171019876543210', $profile->kk_number);
        $this->assertSame('0001234567890', $profile->bpjs_kesehatan_number);
        $this->assertSame('21001234567', $profile->bpjs_ketenagakerjaan_number);
        $this->assertNotNull($profile->kk_path);
        Storage::disk('local')->assertExists($profile->kk_path);
        $this->assertLessThanOrEqual(2 * 1024 * 1024, Storage::disk('local')->size($profile->kk_path));

        // Private KK file authorization (owner & admin allowed, other karyawan blocked)
        $this->actingAs($owner)->get(route('employees.files.show', ['user' => $owner, 'type' => 'kk']))->assertOk();
        $this->actingAs($admin)->get(route('employees.files.show', ['user' => $owner, 'type' => 'kk']))->assertOk();
        $this->actingAs($other)->get(route('employees.files.show', ['user' => $owner, 'type' => 'kk']))->assertForbidden();
    }

    public function test_invalid_kk_and_bpjs_numbers_are_rejected(): void
    {
        $this->seed(MasterDataSeeder::class);
        $user = User::factory()->karyawan()->create();

        $this->actingAs($user)
            ->put(route('profile.identity.update'), [
                'full_name' => 'Andi Pratama',
                'ktp_number' => '3171011234560008',
                'kk_number' => '12345', // must be 16 digits
                'bpjs_kesehatan_number' => 'ABC123',
                'bpjs_ketenagakerjaan_number' => 'XYZ999',
                'birth_place' => 'Surabaya',
                'birth_date' => '1993-07-12',
                'domicile_address' => 'Jl. Diponegoro No. 12',
                'phone_number' => '081234567890',
                'emergency_contact_name' => 'Siti',
                'emergency_contact_phone' => '081299998888',
                'emergency_contact_relation' => 'Ibu',
                'gender_id' => MasterGender::firstOrFail()->id,
                'religion_id' => MasterReligion::where('name', 'Islam')->firstOrFail()->id,
                'nationality_id' => MasterNationality::where('name', 'WNI')->firstOrFail()->id,
                'ethnicity_id' => MasterEthnicity::firstOrFail()->id,
                'marital_status_id' => MasterMaritalStatus::firstOrFail()->id,
            ])
            ->assertSessionHasErrors([
                'kk_number',
                'bpjs_kesehatan_number',
                'bpjs_ketenagakerjaan_number',
            ]);
    }
}
