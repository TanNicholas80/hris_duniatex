<?php

declare(strict_types=1);

namespace App\Services\Imports;

use App\Enums\UserRole;
use App\Models\MasterJobTitle;
use App\Models\MasterMpp;
use App\Models\MasterPlant;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderStyle;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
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

                $headerBorder = $this->thinBorder('94A3B8');
                $cellBorder = $this->thinBorder('CBD5E1');

                $headerDefault = new Style(
                    fontBold: true,
                    fontSize: 10,
                    fontColor: 'FFFFFF',
                    fontName: 'Calibri',
                    cellAlignment: CellAlignment::CENTER,
                    cellVerticalAlignment: CellVerticalAlignment::CENTER,
                    shouldWrapText: true,
                    border: $headerBorder,
                    backgroundColor: 'C81E1E',
                );
                $headerWni = new Style(
                    fontBold: true,
                    fontSize: 10,
                    fontColor: '1E3A8A',
                    fontName: 'Calibri',
                    cellAlignment: CellAlignment::CENTER,
                    cellVerticalAlignment: CellVerticalAlignment::CENTER,
                    shouldWrapText: true,
                    border: $headerBorder,
                    backgroundColor: 'C9DAF8',
                );
                $headerWna = new Style(
                    fontBold: true,
                    fontSize: 10,
                    fontColor: '78350F',
                    fontName: 'Calibri',
                    cellAlignment: CellAlignment::CENTER,
                    cellVerticalAlignment: CellVerticalAlignment::CENTER,
                    shouldWrapText: true,
                    border: $headerBorder,
                    backgroundColor: 'FFF2CC',
                );
                $headerOptional = new Style(
                    fontBold: true,
                    fontSize: 10,
                    fontColor: '334155',
                    fontName: 'Calibri',
                    cellAlignment: CellAlignment::CENTER,
                    cellVerticalAlignment: CellVerticalAlignment::CENTER,
                    shouldWrapText: true,
                    border: $headerBorder,
                    backgroundColor: 'E2E8F0',
                );

                // Sheet 1: Upload Data (HR)
                $sheet1 = $writer->getCurrentSheet();
                $sheet1->setName('Upload Data (HR)');
                $sheet1->setSheetView(new SheetView(freezeRow: 2, freezeColumn: 'D'));
                foreach (EmployeeImportSchema::columnWidths() as $colNum => $width) {
                    $sheet1->setColumnWidth($width, $colNum);
                }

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
                $writer->addRow(new Row($headerCells, height: 34.0));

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
                $writer->addRow($this->buildDataRow($wniExample, $cellBorder));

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
                $writer->addRow($this->buildDataRow($wnaExample, $cellBorder));

                // Sheet 2: Panduan & Master Data
                $sheet2 = $writer->addNewSheetAndMakeItCurrent();
                $sheet2->setName('Panduan & Master Data');
                $sheet2->setSheetView(new SheetView(freezeRow: 2, freezeColumn: 'A'));
                $sheet2->setColumnWidth(28.0, 1);
                $sheet2->setColumnWidth(64.0, 2);
                $sheet2->setColumnWidth(32.0, 3);
                $sheet2->setColumnWidth(26.0, 4);

                $ruleTitleStyle = new Style(
                    fontBold: true,
                    fontSize: 10,
                    fontColor: '0F172A',
                    fontName: 'Calibri',
                    cellAlignment: CellAlignment::LEFT,
                    cellVerticalAlignment: CellVerticalAlignment::CENTER,
                    shouldWrapText: true,
                    border: $cellBorder,
                    backgroundColor: 'F8FAFC',
                );
                $ruleDescStyle = new Style(
                    fontSize: 10,
                    fontColor: '334155',
                    fontName: 'Calibri',
                    cellAlignment: CellAlignment::LEFT,
                    cellVerticalAlignment: CellVerticalAlignment::CENTER,
                    shouldWrapText: true,
                    border: $cellBorder,
                    backgroundColor: 'FFFFFF',
                );
                $masterCellEven = new Style(
                    fontSize: 10,
                    fontColor: '0F172A',
                    fontName: 'Calibri',
                    cellAlignment: CellAlignment::LEFT,
                    cellVerticalAlignment: CellVerticalAlignment::CENTER,
                    border: $cellBorder,
                    backgroundColor: 'FFFFFF',
                );
                $masterCellOdd = new Style(
                    fontSize: 10,
                    fontColor: '0F172A',
                    fontName: 'Calibri',
                    cellAlignment: CellAlignment::LEFT,
                    cellVerticalAlignment: CellVerticalAlignment::CENTER,
                    border: $cellBorder,
                    backgroundColor: 'F8FAFC',
                );

                $writer->addRow(new Row([
                    new StringCell('Aturan Pengisian', $headerDefault),
                    new StringCell('Keterangan', $headerDefault),
                ], height: 28.0));

                $rules = [
                    ['Hapus Baris Contoh', 'Hapus baris 2 & 3 (Contoh WNI & WNA) pada sheet Upload Data (HR) sebelum mengunggah data asli.'],
                    ['NO KTP & ID KARYAWAN', 'NO KTP wajib 16 digit unik; ID KARYAWAN wajib 9 digit unik. Format sel sebagai Text (@) agar angka 0 di depan tidak hilang.'],
                    ['Blok Biru (WNI: Kolom E–I)', 'WAJIB diisi jika KEWARGANEGARAAN = WNI, dan HARUS KOSONG jika WNA. TANGGAL AKHIR opsional untuk kontrak tetap (PKWTT).'],
                    ['Blok Kuning (WNA: Kolom J–Q)', 'WAJIB diisi jika KEWARGANEGARAAN = WNA, dan HARUS KOSONG jika WNI. FASILITAS: Rumah / Mobil / Rumah, Mobil / Tidak.'],
                    ['Format Tanggal', 'Gunakan format YYYY-MM-DD (mis. 2026-01-15) atau DD/MM/YYYY (mis. 15/01/2026).'],
                    ['MPP Lain-Lain', 'Jika memilih Lain-Lain, tuliskan keterangan dalam tanda kurung, misal: Lain-Lain (Logistik Eksternal).'],
                    ['BLACK LIST', 'Isi dengan Ya atau Tidak.'],
                    ['EMAIL & ROLE (Opsional)', 'Jika EMAIL kosong → otomatis {ID KARYAWAN}@hris.local. Password awal otomatis = ID KARYAWAN (9 digit). Jika ROLE kosong → Karyawan.'],
                ];
                foreach ($rules as [$ruleTitle, $ruleDesc]) {
                    $writer->addRow(new Row([
                        new StringCell($ruleTitle, $ruleTitleStyle),
                        new StringCell($ruleDesc, $ruleDescStyle),
                    ], height: 30.0));
                }

                $writer->addRow(new Row([new StringCell('', null)], height: 16.0));
                $writer->addRow(new Row([
                    new StringCell('Master MPP', $headerWni),
                    new StringCell('Master Jabatan', $headerWni),
                    new StringCell('Master Plant (Cabang / Lokasi / Unit)', $headerWni),
                    new StringCell('Role Pengguna', $headerWni),
                ], height: 30.0));

                $maxRows = max(count($mpps), count($jobTitles), count($plants), count($roles));
                for ($i = 0; $i < $maxRows; $i++) {
                    $rowStyle = ($i % 2 === 0) ? $masterCellEven : $masterCellOdd;
                    $writer->addRow(new Row([
                        new StringCell($mpps[$i] ?? '', $rowStyle),
                        new StringCell($jobTitles[$i] ?? '', $rowStyle),
                        new StringCell($plants[$i] ?? '', $rowStyle),
                        new StringCell($roles[$i] ?? '', $rowStyle),
                    ], height: 22.0));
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
    private function buildDataRow(array $values, Border $border): Row
    {
        $cells = [];
        foreach ($values as $colIndex => $value) {
            $isTextNum = in_array($colIndex, EmployeeImportSchema::textNumericColumns(), true);
            $isCentered = in_array($colIndex, EmployeeImportSchema::centeredDataColumns(), true);
            $bgColor = match (true) {
                in_array($colIndex, EmployeeImportSchema::wniColumns(), true) => 'F0F7FF',
                in_array($colIndex, EmployeeImportSchema::wnaColumns(), true) => 'FFFDF0',
                $colIndex >= EmployeeImportSchema::COL_EMAIL => 'F8FAFC',
                default => 'FFFFFF',
            };

            $style = new Style(
                fontSize: 10,
                fontColor: '0F172A',
                fontName: 'Calibri',
                cellAlignment: $isCentered ? CellAlignment::CENTER : CellAlignment::LEFT,
                cellVerticalAlignment: CellVerticalAlignment::CENTER,
                border: $border,
                backgroundColor: $bgColor,
                format: $isTextNum ? '@' : null,
            );

            $cells[] = new StringCell($value, $style);
        }

        return new Row($cells, height: 22.0);
    }

    private function thinBorder(string $colorHex): Border
    {
        return new Border(
            new BorderPart(BorderName::TOP, $colorHex, BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::RIGHT, $colorHex, BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::BOTTOM, $colorHex, BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::LEFT, $colorHex, BorderWidth::THIN, BorderStyle::SOLID),
        );
    }
}
