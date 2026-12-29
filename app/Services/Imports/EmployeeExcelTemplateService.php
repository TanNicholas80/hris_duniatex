<?php

declare(strict_types=1);

namespace App\Services\Imports;

use App\Enums\UserRole;
use App\Models\MasterJobTitle;
use App\Models\MasterMpp;
use App\Models\MasterPlant;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeExcelTemplateService
{
    public function download(): StreamedResponse
    {
        $mpps = MasterMpp::active()->ordered()->pluck('name')->all();
        $jobTitles = MasterJobTitle::active()->ordered()->pluck('name')->all();
        $plants = MasterPlant::active()->ordered()->pluck('name')->all();
        $roles = array_map(static fn (UserRole $r): string => $r->label(), UserRole::cases());

        $samplePlant = $plants[0] ?? 'DMST 1';
        $sampleMpp = $mpps[0] ?? 'Produksi';
        $sampleJob = $jobTitles[0] ?? 'Operator';

        return response()->streamDownload(function () use ($mpps, $jobTitles, $plants, $roles, $samplePlant, $sampleMpp, $sampleJob): void {
            $tmpFile = tempnam(sys_get_temp_dir(), 'hris_tpl_');
            $xlsxPath = $tmpFile.'.xlsx';
            @rename($tmpFile, $xlsxPath);

            try {
                $writer = new Writer;
                $writer->openToFile($xlsxPath);

                $headerDefault = new Style(fontBold: true, fontColor: 'FFFFFF', backgroundColor: 'C81E1E', shouldWrapText: true);
                $headerWni = new Style(fontBold: true, fontColor: '1E3A8A', backgroundColor: 'C9DAF8', shouldWrapText: true);
                $headerWna = new Style(fontBold: true, fontColor: '78350F', backgroundColor: 'FFF2CC', shouldWrapText: true);
                $headerOptional = new Style(fontBold: true, fontColor: '334155', backgroundColor: 'E2E8F0', shouldWrapText: true);
                $textStyle = new Style(format: '@');

                // Sheet 1: Upload Data (HR)
                $writer->getCurrentSheet()->setName('Upload Data (HR)');

                $headerCells = [];
                foreach (EmployeeImportSchema::headers() as $colIndex => $label) {
                    $style = match (true) {
                        in_array($colIndex, EmployeeImportSchema::wniColumns(), true) => $headerWni,
                        in_array($colIndex, EmployeeImportSchema::wnaColumns(), true) => $headerWna,
                        $colIndex >= EmployeeImportSchema::COL_EMAIL => $headerOptional,
                        default => $headerDefault,
                    };
                    $headerCells[] = new StringCell($label, $style);
                }
                $writer->addRow(new Row($headerCells));

                // Baris contoh WNI (blok biru E-I diisi, blok kuning J-Q kosong)
                $wniExample = [
                    '3171011234560001',
                    '001234567',
                    'Budi Santoso (Contoh WNI)',
                    'WNI',
                    '2026-01-01',
                    '2027-01-01',
                    '5500000',
                    'BCA',
                    '0012345678',
                    '', '', '', '', '', '', '', '',
                    '2026-01-01',
                    '',
                    $sampleMpp,
                    $sampleJob,
                    $samplePlant,
                    $samplePlant,
                    $samplePlant,
                    'Tidak',
                    '',
                    '',
                ];
                $writer->addRow($this->buildDataRow($wniExample, $textStyle));

                // Baris contoh WNA (blok biru E-I kosong, blok kuning J-Q diisi)
                $wnaExample = [
                    '3171011234560002',
                    '001234568',
                    'Kenji Sato (Contoh WNA)',
                    'WNA',
                    '', '', '', '', '',
                    '2026-02-01',
                    '2027-02-01',
                    '25000000',
                    '14 Hari / Tahun',
                    '15000000',
                    'Rumah, Mobil',
                    'Mandiri',
                    '0098765432',
                    '2026-02-01',
                    '',
                    'Lain-Lain (Ekspatriat)',
                    $sampleJob,
                    $samplePlant,
                    $samplePlant,
                    $samplePlant,
                    'Tidak',
                    'kenji.sato@perusahaan.com',
                    'Karyawan',
                ];
                $writer->addRow($this->buildDataRow($wnaExample, $textStyle));

                // Sheet 2: Panduan & Referensi Master Data
                $writer->addNewSheetAndMakeItCurrent()->setName('Panduan & Master Data');
                $writer->addRow(new Row([
                    new StringCell('Aturan Pengisian', $headerDefault),
                    new StringCell('Keterangan', $headerDefault),
                ]));

                $rules = [
                    ['Hapus Baris Contoh', 'Hapus baris 2 & 3 (Contoh WNI & WNA) sebelum mengunggah data asli.'],
                    ['NO KTP & ID KARYAWAN', 'NO KTP wajib 16 digit unik; ID KARYAWAN wajib 9 digit unik. Format sel sebagai Text agar angka 0 di depan tidak hilang.'],
                    ['Blok Biru (WNI: Kolom E–I)', 'WAJIB diisi jika KEWARGANEGARAAN = WNI, dan HARUS KOSONG jika WNA. TANGGAL AKHIR opsional (PKWTT).'],
                    ['Blok Kuning (WNA: Kolom J–Q)', 'WAJIB diisi jika KEWARGANEGARAAN = WNA, dan HARUS KOSONG jika WNI. FASILITAS: Rumah / Mobil / Rumah, Mobil / Tidak.'],
                    ['Format Tanggal', 'Gunakan format YYYY-MM-DD (mis. 2026-01-15) atau DD/MM/YYYY (mis. 15/01/2026).'],
                    ['MPP Lain-Lain', 'Jika memilih Lain-Lain, tuliskan keterangan dalam tanda kurung, misal: Lain-Lain (Logistik Eksternal).'],
                    ['BLACK LIST', 'Isi dengan Ya atau Tidak.'],
                    ['EMAIL & ROLE (Opsional)', 'Jika EMAIL kosong → otomatis {ID KARYAWAN}@hris.local. Password awal otomatis = ID KARYAWAN (9 digit). Jika ROLE kosong → Karyawan.'],
                ];
                foreach ($rules as [$ruleTitle, $ruleDesc]) {
                    $writer->addRow(new Row([
                        new StringCell($ruleTitle, new Style(fontBold: true)),
                        new StringCell($ruleDesc, null),
                    ]));
                }

                $writer->addRow(new Row([new StringCell('', null)]));
                $writer->addRow(new Row([
                    new StringCell('Master MPP', $headerWni),
                    new StringCell('Master Jabatan', $headerWni),
                    new StringCell('Master Plant (Cabang/Lokasi/Unit)', $headerWni),
                    new StringCell('Role Pengguna', $headerWni),
                ]));

                $maxRows = max(count($mpps), count($jobTitles), count($plants), count($roles));
                for ($i = 0; $i < $maxRows; $i++) {
                    $writer->addRow(new Row([
                        new StringCell($mpps[$i] ?? '', null),
                        new StringCell($jobTitles[$i] ?? '', null),
                        new StringCell($plants[$i] ?? '', null),
                        new StringCell($roles[$i] ?? '', null),
                    ]));
                }

                $writer->close();

                $stream = fopen($xlsxPath, 'rb');
                if ($stream !== false) {
                    fpassthru($stream);
                    fclose($stream);
                }
            } finally {
                @unlink($xlsxPath);
            }
        }, 'template-upload-data-hr.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @param  array<int, string>  $values
     */
    private function buildDataRow(array $values, Style $textStyle): Row
    {
        $cells = [];
        foreach ($values as $colIndex => $value) {
            $style = in_array($colIndex, EmployeeImportSchema::textNumericColumns(), true)
                ? $textStyle
                : null;
            $cells[] = new StringCell($value, $style);
        }

        return new Row($cells);
    }
}
