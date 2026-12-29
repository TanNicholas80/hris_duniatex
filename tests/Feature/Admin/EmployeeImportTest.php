<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\MasterJobTitle;
use App\Models\MasterMpp;
use App\Models\MasterNationality;
use App\Models\MasterPlant;
use App\Models\User;
use App\Services\Imports\EmployeeImportSchema;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class EmployeeImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_user_import_routes(): void
    {
        $karyawan = User::factory()->karyawan()->create();

        $this->actingAs($karyawan)->get(route('admin.users.import.create'))->assertForbidden();
        $this->actingAs($karyawan)->get(route('admin.users.import.template'))->assertForbidden();
        $this->actingAs($karyawan)->post(route('admin.users.import.store'), [])->assertForbidden();
    }

    public function test_admin_can_download_hr_upload_template_with_expected_headers(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.users.import.template'));
        $response->assertOk();

        $path = tempnam(sys_get_temp_dir(), 'tpl_test_').'.xlsx';
        file_put_contents($path, $response->streamedContent());

        try {
            $reader = new Reader;
            $reader->open($path);
            $sheetNames = [];
            $firstSheetRows = [];
            $referenceSheetRows = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                $sheetNames[] = $sheet->getName();
                if ($sheet->getName() === 'Upload Data (HR)') {
                    foreach ($sheet->getRowIterator() as $row) {
                        $firstSheetRows[] = $row->toArray();
                    }
                } elseif ($sheet->getName() === 'Panduan & Master Data') {
                    foreach ($sheet->getRowIterator() as $row) {
                        $referenceSheetRows[] = $row->toArray();
                    }
                }
            }
            $reader->close();

            $this->assertSame(['Upload Data (HR)', 'Panduan & Master Data'], $sheetNames);
            $this->assertSame(array_values(EmployeeImportSchema::headers()), $firstSheetRows[0]);
            $this->assertSame('ROLE', $firstSheetRows[0][EmployeeImportSchema::COL_ROLE]);
            $this->assertCount(3, $firstSheetRows); // header + 2 sample rows (WNI & WNA)
            $this->assertSame('Karyawan', $firstSheetRows[1][EmployeeImportSchema::COL_ROLE]);
            $this->assertSame('JP-8899001122', $firstSheetRows[2][EmployeeImportSchema::COL_KTP]);
            $this->assertSame('Master Role Pengguna', $referenceSheetRows[9][3] ?? null);

            $roleColumnValues = array_values(array_filter(array_map(
                static fn (array $r): string => (string) ($r[3] ?? ''),
                array_slice($referenceSheetRows, 10)
            ), static fn (string $v): bool => $v !== ''));
            $this->assertSame(
                array_map(static fn (UserRole $r): string => $r->label(), UserRole::cases()),
                $roleColumnValues
            );

            // Verify Excel dropdown Data Validation + WNI/WNA Conditional Formatting & Custom Lock XML
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path) === true);
            $sheet1Xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
            $sheet2Xml = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
            $stylesXml = (string) $zip->getFromName('xl/styles.xml');
            $zip->close();

            $this->assertStringContainsString('<c r="D11"', $sheet2Xml);
            $this->assertStringContainsString('<c r="D12"', $sheet2Xml);

            $this->assertStringContainsString('<dxfs count="3">', $stylesXml);
            $this->assertStringContainsString('rgb="FFDBEAFE"', $stylesXml);
            $this->assertStringContainsString('rgb="FFFEF3C7"', $stylesXml);
            $this->assertStringContainsString('rgb="FFE2E8F0"', $stylesXml);

            $this->assertStringContainsString('<conditionalFormatting sqref="E2:I1000">', $sheet1Xml);
            $this->assertStringContainsString('<conditionalFormatting sqref="J2:Q1000">', $sheet1Xml);
            $this->assertStringContainsString('<formula>$D2="WNI"</formula>', $sheet1Xml);
            $this->assertStringContainsString('<formula>$D2="WNA"</formula>', $sheet1Xml);

            $this->assertStringContainsString('<dataValidations', $sheet1Xml);
            foreach (['A2:A1000', 'D2:D1000', 'E2:I1000', 'J2:Q1000', 'T2:T1000', 'U2:U1000', 'V2:V1000', 'W2:W1000', 'X2:X1000', 'Y2:Y1000', 'AA2:AA1000'] as $sqref) {
                $this->assertStringContainsString('sqref="'.$sqref.'"', $sheet1Xml);
            }
            $this->assertStringContainsString('allowBlank="0"', $sheet1Xml);
            $this->assertStringContainsString("'Panduan &amp; Master Data'!\$D\$12:\$D\$24", $sheet1Xml);
            $this->assertStringContainsString('IF($D2="WNI",AND(LEN(A2)=16,ISNUMBER(VALUE(A2))),LEN(TRIM(A2))&gt;=1)', $sheet1Xml);
            $this->assertStringContainsString('type="custom"', $sheet1Xml);
            $this->assertStringContainsString("'Panduan &amp; Master Data'!\$E\$12:\$E\$13", $sheet1Xml);
            $this->assertStringContainsString("'Panduan &amp; Master Data'!\$A\$12:\$A\$15", $sheet1Xml);
            $this->assertStringContainsString("'Panduan &amp; Master Data'!\$C\$12:\$C\$14", $sheet1Xml);
            $this->assertLessThan(strpos($sheet1Xml, '<dataValidations'), strpos($sheet1Xml, '<conditionalFormatting'));
            $this->assertLessThan(strpos($sheet1Xml, '<legacyDrawing'), strpos($sheet1Xml, '<dataValidations'));
        } finally {
            @unlink($path);
        }
    }

    public function test_create_user_hr_form_validates_wni_wna_rules_and_unique_ktp_and_employee_code(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = User::factory()->admin()->create();

        $wna = MasterNationality::where('name', 'WNA')->firstOrFail();
        $mpp = MasterMpp::where('name', 'Produksi')->firstOrFail();
        $job = MasterJobTitle::where('name', 'Operator')->firstOrFail();
        $plant = MasterPlant::where('name', 'DMST 1')->firstOrFail();

        // WNA without leave_entitlement and accommodation_allowance must fail
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'email' => 'wna@hris.local',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => UserRole::Karyawan->value,
                'name' => 'Kenji Tanaka',
                'ktp_number' => '3171019999000011',
                'employee_code' => '009988771',
                'nationality_id' => $wna->id,
                'contract_start_date' => '2026-03-01',
                'contract_end_date' => '2026-02-01', // invalid before start
                'salary' => 25000000,
                'bank_name' => 'Mandiri',
                'bank_account_number' => 'ABC123', // non-numeric
                'join_date' => '2026-03-01',
                'mpp_id' => $mpp->id,
                'job_title_id' => $job->id,
                'payroll_plant_id' => $plant->id,
                'work_plant_id' => $plant->id,
                'unit_plant_id' => $plant->id,
            ])
            ->assertSessionHasErrors([
                'contract_end_date',
                'bank_account_number',
                'leave_entitlement',
                'accommodation_allowance',
            ]);

        // Valid WNA creation succeeds even with non-16-digit foreign national ID
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'email' => 'wna@hris.local',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => UserRole::Karyawan->value,
                'name' => 'Kenji Tanaka',
                'ktp_number' => 'JP-8899001122',
                'employee_code' => '009988771',
                'nationality_id' => $wna->id,
                'contract_start_date' => '2026-03-01',
                'contract_end_date' => '2027-03-01',
                'salary' => 25000000,
                'leave_entitlement' => '14 Hari / Tahun',
                'accommodation_allowance' => 12000000,
                'facility_house' => '1',
                'facility_car' => '1',
                'bank_name' => 'Mandiri',
                'bank_account_number' => '0088776655',
                'join_date' => '2026-03-01',
                'mpp_id' => $mpp->id,
                'job_title_id' => $job->id,
                'payroll_plant_id' => $plant->id,
                'work_plant_id' => $plant->id,
                'unit_plant_id' => $plant->id,
                'is_blacklisted' => '0',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $created = User::where('email', 'wna@hris.local')->firstOrFail();
        $this->assertSame('JP-8899001122', $created->profile->ktp_number);
        $this->assertTrue($created->profile->facility_house);
        $this->assertTrue($created->profile->facility_car);
        $this->assertSame('0088776655', $created->profile->bank_account_number);
        $this->assertSame('DMST 1', $created->profile->unit_name);

        // Duplicate KTP & employee_code rejected
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'email' => 'wna2@hris.local',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => UserRole::Karyawan->value,
                'name' => 'Duplicate Person',
                'ktp_number' => 'JP-8899001122',
                'employee_code' => '009988771',
                'nationality_id' => $wna->id,
                'contract_start_date' => '2026-03-01',
                'salary' => 25000000,
                'leave_entitlement' => '14 Hari',
                'accommodation_allowance' => 1000000,
                'bank_name' => 'BCA',
                'bank_account_number' => '0011223344',
                'join_date' => '2026-03-01',
                'mpp_id' => $mpp->id,
                'job_title_id' => $job->id,
                'payroll_plant_id' => $plant->id,
                'work_plant_id' => $plant->id,
                'unit_plant_id' => $plant->id,
            ])
            ->assertSessionHasErrors(['ktp_number', 'employee_code']);
    }

    public function test_partial_excel_import_persists_valid_rows_and_generates_downloadable_error_report_with_idor_protection(): void
    {
        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $rows = [
            array_values(EmployeeImportSchema::headers()),
            // Row 2: Valid WNI (auto-email, default password = ID Karyawan, required role = Karyawan, leading zeros preserved)
            [
                '3171010000111111', '001122334', 'Siti Rahayu', 'WNI',
                '2026-01-10', '', '5500000', 'BCA', '0099887766',
                '', '', '', '', '', '', '', '',
                '2026-01-10', '', 'Produksi', 'Operator', 'DMST 1', 'DMST 2', 'DMST 3', 'Tidak',
                '', 'Karyawan',
            ],
            // Row 3: Valid WNA (foreign non-16-digit ID, custom email, Payroll role, MPP Lain-Lain with detail)
            [
                'JP-8899001122', '001122335', 'Kenji Sato', 'WNA',
                '', '', '', '', '',
                '2026-02-01', '2027-02-01', '28000000', '14 Hari / Tahun', '15000000', 'Rumah, Mobil', 'Mandiri', '0077665544',
                '2026-02-01', '', 'Lain-Lain (Ekspatriat)', 'Manager Produksi', 'DMST 1', 'DMST 1', 'DMST 2', 'Tidak',
                'kenji.sato@hris.local', 'Payroll',
            ],
            // Row 4: Error (duplicate KTP from row 2, WNI filled WNA column CUTI, end date < start date, invalid plant)
            [
                '3171010000111111', '001122336', 'Budi Error WNI', 'WNI',
                '2026-05-01', '2026-04-01', '5000000', 'BRI', '00123456',
                '', '', '', '12 Hari', '', '', '', '',
                '2026-05-01', '', 'Produksi', 'Operator', 'Plant Tidak Ada', 'DMST 1', 'DMST 1', 'Tidak',
                '', 'Karyawan',
            ],
            // Row 5: Error (WNA filled WNI salary, non-numeric bank account, invalid blacklist, empty required ROLE)
            [
                '3171010000444444', '001122337', 'John Error WNA', 'WNA',
                '', '', '9999999', '', '',
                '2026-03-01', '', '20000000', '12 Hari', '10000000', 'Rumah', 'BNI', 'ABC-123',
                '2026-03-01', '', 'Engineering', 'Teknisi', 'DMST 1', 'DMST 1', 'DMST 1', 'Mungkin',
                '', '',
            ],
        ];

        $xlsxPath = $this->createTempXlsx($rows);

        try {
            $uploaded = new UploadedFile(
                $xlsxPath,
                'upload-hr.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $response = $this->actingAs($admin)
                ->post(route('admin.users.import.store'), ['file' => $uploaded]);

            $response->assertRedirect(route('admin.users.import.create'))
                ->assertSessionHas('import_summary');

            /** @var array{total: int, imported: int, failed: int, error_token: ?string} $summary */
            $summary = session('import_summary');
            $this->assertSame(4, $summary['total']);
            $this->assertSame(2, $summary['imported']);
            $this->assertSame(2, $summary['failed']);
            $this->assertNotNull($summary['error_token']);

            // Verify valid WNI row persisted with auto-generated credentials & preserved leading zeros
            $siti = User::where('email', '001122334@hris.local')->firstOrFail();
            $this->assertSame(UserRole::Karyawan, $siti->role);
            $this->assertTrue(Hash::check('001122334', $siti->password));
            $this->assertSame('001122334', $siti->profile->employee_code);
            $this->assertSame('0099887766', $siti->profile->bank_account_number);
            $this->assertSame('DMST 3', $siti->profile->unit_name);

            // Verify valid WNA row persisted with foreign ID, custom email, role, facilities, and MPP Lain-Lain detail
            $kenji = User::where('email', 'kenji.sato@hris.local')->firstOrFail();
            $this->assertSame('JP-8899001122', $kenji->profile->ktp_number);
            $this->assertSame(UserRole::Payroll, $kenji->role);
            $this->assertTrue($kenji->profile->facility_house);
            $this->assertTrue($kenji->profile->facility_car);
            $this->assertSame('Lain-Lain (Ekspatriat)', $kenji->profile->mppDisplay());

            // Error users were NOT persisted
            $this->assertDatabaseMissing('users', ['name' => 'Budi Error WNI']);
            $this->assertDatabaseMissing('users', ['name' => 'John Error WNA']);

            // Other admin cannot download this admin's error report (IDOR protection)
            $this->actingAs($otherAdmin)
                ->get(route('admin.users.import.errors', ['token' => $summary['error_token']]))
                ->assertNotFound();

            // Actor admin can download error workbook and inspect KETERANGAN ERROR column
            $errDownload = $this->actingAs($admin)
                ->get(route('admin.users.import.errors', ['token' => $summary['error_token']]));
            $errDownload->assertOk();

            $errFile = tempnam(sys_get_temp_dir(), 'err_dl_').'.xlsx';
            file_put_contents($errFile, $errDownload->streamedContent());

            try {
                $reader = new Reader;
                $reader->open($errFile);
                $errRows = [];
                foreach ($reader->getSheetIterator() as $sheet) {
                    foreach ($sheet->getRowIterator() as $row) {
                        $errRows[] = $row->toArray();
                    }
                    break;
                }
                $reader->close();

                // Header + 2 failed rows, 28 columns ending with KETERANGAN ERROR
                $this->assertCount(3, $errRows);
                $this->assertSame('KETERANGAN ERROR', $errRows[0][EmployeeImportSchema::COL_ERROR_NOTES]);
                $this->assertStringContainsString('duplikat', (string) $errRows[1][EmployeeImportSchema::COL_ERROR_NOTES]);
                $this->assertStringContainsString('Kolom WNA', (string) $errRows[1][EmployeeImportSchema::COL_ERROR_NOTES]);
                $this->assertStringContainsString('Kolom WNI', (string) $errRows[2][EmployeeImportSchema::COL_ERROR_NOTES]);
                $this->assertStringContainsString('NOMER REKENING', (string) $errRows[2][EmployeeImportSchema::COL_ERROR_NOTES]);
                $this->assertStringContainsString('ROLE wajib diisi', (string) $errRows[2][EmployeeImportSchema::COL_ERROR_NOTES]);
            } finally {
                @unlink($errFile);
            }
        } finally {
            @unlink($xlsxPath);
        }
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function createTempXlsx(array $rows): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'imp_src_');
        $xlsxPath = $tmp.'.xlsx';
        @rename($tmp, $xlsxPath);

        $writer = new Writer;
        $writer->openToFile($xlsxPath);
        $writer->getCurrentSheet()->setName('Upload Data (HR)');
        foreach ($rows as $r) {
            $cells = array_map(static fn (string $v): StringCell => new StringCell($v, null), $r);
            $writer->addRow(new Row($cells));
        }
        $writer->close();

        return $xlsxPath;
    }
}
