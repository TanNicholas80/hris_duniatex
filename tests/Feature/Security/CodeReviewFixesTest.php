<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Actions\Profile\UpdateIdentityAction;
use App\Models\MasterEthnicity;
use App\Models\MasterGender;
use App\Models\MasterMaritalStatus;
use App\Models\MasterNationality;
use App\Models\MasterReligion;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class CodeReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_excel_export_neutralizes_formula_injection_and_never_emits_formula_cells(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->karyawan()->create(['name' => '=CMD|\' /C calc\'!A0']);
        $employee->profile()->create([
            'full_name' => '=SUM(A1:A10)',
            'domicile_address' => '+1+1',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.users.export.excel', $employee));

        $response->assertOk();
        $xlsxPath = tempnam(sys_get_temp_dir(), 'hris_formula_').'.xlsx';
        file_put_contents($xlsxPath, $response->streamedContent());

        $reader = new Reader;
        $reader->open($xlsxPath);
        $identityRows = [];
        $hasFormulaCell = false;
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                foreach ($row->cells as $cell) {
                    if ($cell instanceof FormulaCell) {
                        $hasFormulaCell = true;
                    }
                }
                if ($sheet->getName() === 'Identitas & Keterangan') {
                    $identityRows[] = $row->toArray();
                }
            }
        }
        $reader->close();
        @unlink($xlsxPath);

        $this->assertFalse($hasFormulaCell, 'Excel export must never emit FormulaCell instances.');
        $domicileIndex = array_search('Alamat Domisili', $identityRows[0], true);
        $this->assertIsInt($domicileIndex);
        $this->assertSame("'=SUM(A1:A10)", $identityRows[1][0]);
        $this->assertSame("'+1+1", $identityRows[1][$domicileIndex]);
    }

    public function test_blade_x_data_safely_encodes_old_input_with_single_quotes(): void
    {
        $this->seed(MasterDataSeeder::class);
        $user = User::factory()->karyawan()->create();

        $payload = "1' + alert(1) + '";

        $response = $this->actingAs($user)
            ->withSession(['_old_input' => ['religion_id' => $payload]])
            ->get(route('profile.edit'));

        $response->assertOk();
        $this->assertStringNotContainsString("religionId: '{$payload}'", $response->getContent());
        $this->assertStringNotContainsString("religionId: '1&#039;", $response->getContent());
    }

    public function test_karyawan_cannot_newly_select_deactivated_master_data_id(): void
    {
        $this->seed(MasterDataSeeder::class);
        $user = User::factory()->karyawan()->create();

        $inactiveEthnicity = MasterEthnicity::where('name', 'Baduy')->firstOrFail();
        $inactiveEthnicity->update(['is_active' => false]);

        $this->actingAs($user)
            ->put(route('profile.identity.update'), [
                'full_name' => 'Test User',
                'ktp_number' => '3171019999888877',
                'birth_place' => 'Jakarta',
                'birth_date' => '1995-01-01',
                'domicile_address' => 'Jl. Test',
                'phone_number' => '081234567890',
                'emergency_contact_name' => 'Ibu',
                'emergency_contact_phone' => '081299990000',
                'emergency_contact_relation' => 'Ibu',
                'gender_id' => MasterGender::firstOrFail()->id,
                'religion_id' => MasterReligion::where('name', 'Islam')->firstOrFail()->id,
                'nationality_id' => MasterNationality::where('name', 'WNI')->firstOrFail()->id,
                'ethnicity_id' => $inactiveEthnicity->id,
                'marital_status_id' => MasterMaritalStatus::firstOrFail()->id,
            ])
            ->assertSessionHasErrors('ethnicity_id');
    }

    public function test_inactive_user_with_wrong_password_gets_generic_credential_error_not_enumeration(): void
    {
        $inactive = User::factory()->karyawan()->inactive()->create([
            'email' => 'deactivated@hris.local',
            'password' => Hash::make('correct-password'),
        ]);
        $inactive->profile()->create([
            'employee_code' => '000000099',
        ]);

        $response = $this->from('/login')->post('/login', [
            'nik' => '000000099',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['nik' => 'NIK atau password tidak sesuai.']);
    }

    public function test_nik_can_login_and_duplicate_case_email_is_rejected_on_user_create(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@hris.local',
            'password' => Hash::make('secret123'),
        ]);
        $admin->profile()->create([
            'employee_code' => '000000001',
        ]);

        // NIK login works
        $this->post('/login', [
            'nik' => '000000001',
            'password' => 'secret123',
        ])->assertRedirect(route('admin.users.index'));

        // Duplicate email with different case rejected cleanly (no 500)
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Duplicate',
                'email' => 'ADMIN@HRIS.LOCAL',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'karyawan',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_old_photo_is_preserved_if_transaction_fails_during_identity_update(): void
    {
        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $user = User::factory()->karyawan()->create();
        $other = User::factory()->karyawan()->create();
        $other->profile()->create(['ktp_number' => '3171011111222233']);

        $oldPhoto = "employees/{$user->id}/photo-original.jpg";
        Storage::disk('local')->put($oldPhoto, 'original-photo-bytes');
        $user->profile()->create(['photo_path' => $oldPhoto]);

        // Force a unique constraint failure at DB level inside UpdateIdentityAction
        $action = app(UpdateIdentityAction::class);

        try {
            $action->execute($user, [
                'full_name' => 'Test',
                'ktp_number' => '3171011111222233', // collides with $other
                'birth_place' => 'Jakarta',
                'birth_date' => '1995-01-01',
                'domicile_address' => 'Jl. Test',
                'phone_number' => '081234567890',
                'emergency_contact_name' => 'Ibu',
                'emergency_contact_phone' => '081299990000',
                'emergency_contact_relation' => 'Ibu',
                'gender_id' => MasterGender::firstOrFail()->id,
                'religion_id' => MasterReligion::where('name', 'Islam')->firstOrFail()->id,
                'nationality_id' => MasterNationality::where('name', 'WNI')->firstOrFail()->id,
                'ethnicity_id' => MasterEthnicity::firstOrFail()->id,
                'marital_status_id' => MasterMaritalStatus::firstOrFail()->id,
            ], UploadedFile::fake()->image('new.jpg', 200, 200));
            $this->fail('Expected unique constraint exception');
        } catch (\Throwable) {
            // Expected rollback
        }

        // Old photo must still exist, and no orphaned new photo should remain
        Storage::disk('local')->assertExists($oldPhoto);
        $this->assertCount(1, Storage::disk('local')->files("employees/{$user->id}"));
    }
}
