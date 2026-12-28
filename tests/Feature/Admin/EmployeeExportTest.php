<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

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
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class EmployeeExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_karyawan_cannot_access_export_endpoints(): void
    {
        $karyawan = User::factory()->karyawan()->create();

        $this->actingAs($karyawan)->get("/users/{$karyawan->id}/export/pdf")->assertForbidden();
        $this->actingAs($karyawan)->get("/users/{$karyawan->id}/export/excel")->assertForbidden();
        $this->actingAs($karyawan)->get('/users/export/excel')->assertForbidden();
    }

    public function test_admin_can_export_single_employee_pdf(): void
    {
        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $admin = User::factory()->admin()->create();
        $employee = $this->createPopulatedEmployee('Budi Santoso', '3171011234560001');

        $response = $this->actingAs($admin)
            ->get(route('admin.users.export.pdf', $employee));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_admin_can_export_single_and_filtered_bulk_excel_with_seven_sheets(): void
    {
        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $admin = User::factory()->admin()->create(['name' => 'Admin HR']);
        $employee = $this->createPopulatedEmployee('Budi Santoso', '3171011234560001');

        // Single employee export
        $singleResponse = $this->actingAs($admin)
            ->get(route('admin.users.export.excel', $employee));

        $singleResponse->assertOk();
        $singlePath = tempnam(sys_get_temp_dir(), 'hris_single_').'.xlsx';
        file_put_contents($singlePath, $singleResponse->streamedContent());

        $reader = new Reader;
        $reader->open($singlePath);
        $sheetNames = [];
        $identityRows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $sheetNames[] = $sheet->getName();
            if ($sheet->getName() === 'Identitas & Keterangan') {
                foreach ($sheet->getRowIterator() as $row) {
                    $identityRows[] = $row->toArray();
                }
            }
        }
        $reader->close();
        @unlink($singlePath);

        $this->assertCount(7, $sheetNames);
        $this->assertSame([
            'Identitas & Keterangan',
            'Susunan Keluarga',
            'Pendidikan Formal',
            'Kursus & Penataran',
            'Bahasa',
            'Riwayat Pekerjaan',
            'Kegiatan Lain',
        ], $sheetNames);
        // Header + 1 employee row
        $this->assertCount(2, $identityRows);
        $this->assertContains('Budi Santoso', $identityRows[1]);

        // Filtered bulk export (role = karyawan should exclude Admin HR)
        $bulkResponse = $this->actingAs($admin)
            ->get(route('admin.users.export.excel-bulk', ['role' => 'karyawan']));

        $bulkResponse->assertOk();
        $bulkPath = tempnam(sys_get_temp_dir(), 'hris_bulk_').'.xlsx';
        file_put_contents($bulkPath, $bulkResponse->streamedContent());

        $bulkReader = new Reader;
        $bulkReader->open($bulkPath);
        $bulkIdentityRows = [];
        foreach ($bulkReader->getSheetIterator() as $sheet) {
            if ($sheet->getName() === 'Identitas & Keterangan') {
                foreach ($sheet->getRowIterator() as $row) {
                    $bulkIdentityRows[] = $row->toArray();
                }
            }
        }
        $bulkReader->close();
        @unlink($bulkPath);

        // Header + only 1 karyawan (Admin HR excluded)
        $this->assertCount(2, $bulkIdentityRows);
        $this->assertContains('Budi Santoso', $bulkIdentityRows[1]);
    }

    private function createPopulatedEmployee(string $name, string $ktp): User
    {
        $employee = User::factory()->karyawan()->create(['name' => $name]);
        $gender = MasterGender::firstOrFail();
        $religion = MasterReligion::where('name', 'Islam')->firstOrFail();
        $nationality = MasterNationality::where('name', 'WNI')->firstOrFail();
        $ethnicity = MasterEthnicity::firstOrFail();
        $status = MasterMaritalStatus::firstOrFail();
        $edu = MasterEducationLevel::firstOrFail();

        $photoPath = "employees/{$employee->id}/photo-export.jpg";
        $temp = UploadedFile::fake()->image('export.jpg', 200, 200);
        Storage::disk('local')->put($photoPath, $temp->getContent());

        $employee->profile()->create([
            'photo_path' => $photoPath,
            'full_name' => $name,
            'ktp_number' => $ktp,
            'birth_place' => 'Jakarta',
            'birth_date' => '1994-05-12',
            'domicile_address' => 'Jl. Sudirman No. 1',
            'phone_number' => '081234567890',
            'emergency_contact_name' => 'Siti',
            'emergency_contact_phone' => '081299990000',
            'emergency_contact_relation' => 'Istri',
            'gender_id' => $gender->id,
            'religion_id' => $religion->id,
            'nationality_id' => $nationality->id,
            'ethnicity_id' => $ethnicity->id,
            'marital_status_id' => $status->id,
            'weight_kg' => 65.0,
            'is_smoker' => false,
            'has_vision_impairment' => false,
            'has_severe_illness' => false,
            'has_traffic_accident' => false,
            'has_psychotest' => false,
            'has_psychological_treatment' => false,
            'has_military_training' => false,
            'has_manipulated_data' => false,
            'has_misused_funds' => false,
            'has_police_record' => false,
            'has_drug_involvement' => false,
            'likes_reading' => true,
            'favorite_reading' => 'Artikel teknologi',
            'work_principles_order' => [
                'Keahlian', 'Kedisiplinan', 'Kejujuran', 'Tanggung Jawab',
                'Religiusitas', 'Sopan Santun', 'Komunikasi', 'Kerja Sama',
            ],
        ]);

        $employee->familyMembers()->create([
            'family_group' => 'asal',
            'relation' => 'ayah',
            'sequence' => 1,
            'name' => 'SLAMET',
            'gender_id' => $gender->id,
            'age' => 60,
            'education_level_id' => $edu->id,
            'occupation' => 'Pensiunan',
            'marital_status' => 'M',
        ]);

        $employee->educations()->create([
            'level' => 'UNIVERSITAS',
            'school_name' => 'Universitas Indonesia',
            'major' => 'Sistem Informasi',
            'gpa' => '3.70',
            'start_year' => 2012,
            'end_year' => 2016,
            'sort_order' => 1,
        ]);

        $employee->organizations()->create([
            'organization_name' => 'Karang Taruna',
            'type' => 'Sosial',
            'year' => 2020,
            'position' => 'Ketua',
            'is_active' => true,
        ]);

        return $employee;
    }
}
