<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Models\EmployeeProfile;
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

class EmployeeDocumentSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_photo_and_ktp_only_accessible_by_owner_or_admin(): void
    {
        Storage::fake('local');

        $owner = User::factory()->karyawan()->create();
        $otherKaryawan = User::factory()->karyawan()->create();
        $admin = User::factory()->admin()->create();

        $photoPath = "employees/{$owner->id}/photo-test.jpg";
        $ktpPath = "employees/{$owner->id}/ktp-test.jpg";

        $tempImage = UploadedFile::fake()->image('a.jpg', 100, 100);
        $fakeImg = $tempImage->getContent();
        Storage::disk('local')->put($photoPath, $fakeImg);
        Storage::disk('local')->put($ktpPath, $fakeImg);

        EmployeeProfile::create([
            'user_id' => $owner->id,
            'photo_path' => $photoPath,
            'ktp_path' => $ktpPath,
        ]);

        // Guest redirected to login
        $this->get(route('employees.files.show', ['user' => $owner, 'type' => 'ktp']))
            ->assertRedirect('/login');

        // Other karyawan blocked (IDOR prevention)
        $this->actingAs($otherKaryawan)
            ->get(route('employees.files.show', ['user' => $owner, 'type' => 'ktp']))
            ->assertForbidden();
        $this->actingAs($otherKaryawan)
            ->get(route('employees.files.show', ['user' => $owner, 'type' => 'photo']))
            ->assertForbidden();

        // Owner allowed
        $this->actingAs($owner)
            ->get(route('employees.files.show', ['user' => $owner, 'type' => 'ktp']))
            ->assertOk();

        // Admin allowed
        $this->actingAs($admin)
            ->get(route('employees.files.show', ['user' => $owner, 'type' => 'ktp']))
            ->assertOk();
    }

    public function test_disguised_non_image_file_is_rejected_on_identity_upload(): void
    {
        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $user = User::factory()->karyawan()->create();

        $fakeDisguised = UploadedFile::fake()->createWithContent('evil.jpg', '<?php echo "hacked"; ?>');

        $response = $this->actingAs($user)
            ->from('/profile')
            ->put(route('profile.identity.update'), [
                'full_name' => 'Budi Santoso',
                'ktp_number' => '3171011234560099',
                'birth_place' => 'Jakarta',
                'birth_date' => '1995-05-10',
                'domicile_address' => 'Jl. Merdeka No. 1',
                'phone_number' => '081234567890',
                'emergency_contact_name' => 'Ani',
                'emergency_contact_phone' => '081299998888',
                'emergency_contact_relation' => 'Ibu',
                'gender_id' => MasterGender::firstOrFail()->id,
                'religion_id' => MasterReligion::where('name', 'Islam')->firstOrFail()->id,
                'nationality_id' => MasterNationality::where('name', 'WNI')->firstOrFail()->id,
                'ethnicity_id' => MasterEthnicity::firstOrFail()->id,
                'child_order' => 1,
                'marital_status_id' => MasterMaritalStatus::firstOrFail()->id,
                'ktp_file' => $fakeDisguised,
            ]);

        $response->assertSessionHasErrors('ktp_file');
    }
}
