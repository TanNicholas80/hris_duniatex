<?php

declare(strict_types=1);

namespace App\Services\Imports;

use App\Enums\UserRole;
use App\Models\MasterJobTitle;
use App\Models\MasterMpp;
use App\Models\MasterNationality;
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
        $lists = self::referenceLists();
        $samplePlant = $lists['plants'][0] ?? 'DMST 1';
        $sampleMpp = $lists['mpps'][0] ?? 'Produksi';
        $sampleJob = $lists['jobTitles'][0] ?? 'Operator';

        return response()->streamDownload(function () use ($lists, $samplePlant, $sampleMpp, $sampleJob): void {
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
                        $colIndex === EmployeeImportSchema::COL_EMAIL => $headerOptional,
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
                    'Karyawan',
                ];
                $writer->addRow($this->buildDataRow($wniExample, $cellBorder));

                // Baris contoh WNA (blok biru E-I kosong, blok kuning J-Q diisi; NO KTP bebas format negara asal)
                $wnaExample = [
                    'JP-8899001122',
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
                $masterStartRow = self::appendReferenceSheet($writer, $lists, $headerDefault, $headerWni, $cellBorder);

                $writer->close();

                // Inject Excel dropdown Data Validation, WNI/WNA custom input locks, & dynamic Conditional Formatting
                ExcelDropdownInjector::inject(
                    $xlsxPath,
                    self::dropdownValidations($lists, $masterStartRow, includeWniWnaLock: true),
                    sheetNumber: 1,
                    conditionalFormats: self::wniWnaConditionalFormats(),
                );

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
     * @return array{
     *     nationalities: array<int, string>,
     *     mpps: array<int, string>,
     *     jobTitles: array<int, string>,
     *     plants: array<int, string>,
     *     roles: array<int, string>,
     *     blacklist: array<int, string>
     * }
     */
    public static function referenceLists(): array
    {
        return [
            'nationalities' => MasterNationality::active()->ordered()->pluck('name')->all(),
            'mpps' => MasterMpp::active()->ordered()->pluck('name')->all(),
            'jobTitles' => MasterJobTitle::active()->ordered()->pluck('name')->all(),
            'plants' => MasterPlant::active()->ordered()->pluck('name')->all(),
            'roles' => array_map(static fn (UserRole $r): string => $r->label(), UserRole::cases()),
            'blacklist' => ['Ya', 'Tidak'],
        ];
    }

    /**
     * @param  array{
     *     nationalities: array<int, string>,
     *     mpps: array<int, string>,
     *     jobTitles: array<int, string>,
     *     plants: array<int, string>,
     *     roles: array<int, string>,
     *     blacklist: array<int, string>
     * }  $lists
     */
    public static function appendReferenceSheet(
        Writer $writer,
        array $lists,
        Style $headerDefault,
        Style $headerWni,
        Border $cellBorder
    ): int {
        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Panduan & Master Data');
        $sheet2->setSheetView(new SheetView(freezeRow: 2, freezeColumn: 'A'));
        $sheet2->setColumnWidth(28.0, 1);
        $sheet2->setColumnWidth(64.0, 2);
        $sheet2->setColumnWidth(32.0, 3);
        $sheet2->setColumnWidth(26.0, 4);
        $sheet2->setColumnWidth(24.0, 5);
        $sheet2->setColumnWidth(16.0, 6);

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
            ['NO KTP & ID KARYAWAN', 'NO KTP: untuk WNI wajib tepat 16 digit angka unik; untuk WNA bebas mengikuti format nomor induk kependudukan negara asal (maks. 50 karakter, unik). ID KARYAWAN wajib 9 digit angka unik. Format sel sebagai Text (@) agar angka 0 di depan tidak hilang.'],
            ['Blok Biru (WNI: Kolom E–I)', 'WAJIB diisi jika KEWARGANEGARAAN = WNI (otomatis menyala biru & blok kuning terkunci abu-abu). TANGGAL AKHIR opsional (PKWTT).'],
            ['Blok Kuning (WNA: Kolom J–Q)', 'WAJIB diisi jika KEWARGANEGARAAN = WNA (otomatis menyala kuning & blok biru terkunci abu-abu). FASILITAS: Rumah / Mobil / Rumah, Mobil / Tidak.'],
            ['Format Tanggal', 'Gunakan format YYYY-MM-DD (mis. 2026-01-15) atau DD/MM/YYYY (mis. 15/01/2026).'],
            ['MPP Lain-Lain', 'Jika memilih Lain-Lain, tuliskan keterangan dalam tanda kurung, misal: Lain-Lain (Logistik Eksternal).'],
            ['BLACK LIST', 'Isi dengan Ya atau Tidak.'],
            ['EMAIL (Opsional) & ROLE (Wajib)', 'Jika EMAIL kosong → otomatis {ID KARYAWAN}@hris.local. Password awal otomatis = ID KARYAWAN (9 digit). Kolom ROLE WAJIB diisi sesuai Master Role Pengguna pada tabel referensi di bawah.'],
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
            new StringCell('Master Role Pengguna', $headerWni),
            new StringCell('Master Kewarganegaraan', $headerWni),
            new StringCell('Black List', $headerWni),
        ], height: 30.0));

        $masterStartRow = 12;
        $maxRows = max(
            count($lists['mpps']),
            count($lists['jobTitles']),
            count($lists['plants']),
            count($lists['roles']),
            count($lists['nationalities']),
            count($lists['blacklist']),
        );
        for ($i = 0; $i < $maxRows; $i++) {
            $rowStyle = ($i % 2 === 0) ? $masterCellEven : $masterCellOdd;
            $writer->addRow(new Row([
                new StringCell($lists['mpps'][$i] ?? '', $rowStyle),
                new StringCell($lists['jobTitles'][$i] ?? '', $rowStyle),
                new StringCell($lists['plants'][$i] ?? '', $rowStyle),
                new StringCell($lists['roles'][$i] ?? '', $rowStyle),
                new StringCell($lists['nationalities'][$i] ?? '', $rowStyle),
                new StringCell($lists['blacklist'][$i] ?? '', $rowStyle),
            ], height: 22.0));
        }

        return $masterStartRow;
    }

    /**
     * @param  array{
     *     nationalities: array<int, string>,
     *     mpps: array<int, string>,
     *     jobTitles: array<int, string>,
     *     plants: array<int, string>,
     *     roles: array<int, string>,
     *     blacklist: array<int, string>
     * }  $lists
     * @return array<int, array{
     *     sqref: string,
     *     formula: string,
     *     type?: 'list'|'custom',
     *     allowBlank?: bool,
     *     strict?: bool,
     *     promptTitle?: string,
     *     prompt?: string,
     *     errorTitle?: string,
     *     error?: string
     * }>
     */
    public static function dropdownValidations(
        array $lists,
        int $masterStartRow,
        int $maxRow = 1000,
        bool $includeWniWnaLock = false
    ): array {
        $refSheet = "'Panduan & Master Data'";
        $validations = [];

        if ($lists['nationalities'] !== []) {
            $endNat = $masterStartRow + count($lists['nationalities']) - 1;
            $validations[] = [
                'sqref' => "D2:D{$maxRow}",
                'formula' => "{$refSheet}!\$E\${$masterStartRow}:\$E\${$endNat}",
                'strict' => true,
                'promptTitle' => 'Kewarganegaraan',
                'prompt' => 'Pilih WNI (blok biru aktif) atau WNA (blok kuning aktif).',
            ];
        }

        if ($includeWniWnaLock) {
            $validations[] = [
                'sqref' => "A2:A{$maxRow}",
                'type' => 'custom',
                'formula' => 'IF($D2="WNI",AND(LEN(A2)=16,ISNUMBER(VALUE(A2))),LEN(TRIM(A2))>=1)',
                'strict' => true,
                'promptTitle' => 'No KTP / Identitas',
                'prompt' => 'WNI wajib tepat 16 digit angka. WNA bebas mengikuti format nomor kependudukan negara asal.',
                'errorTitle' => 'Format No KTP Tidak Valid',
                'error' => 'Untuk karyawan WNI, NO KTP wajib tepat 16 digit angka. Untuk WNA, tidak ada batasan 16 digit.',
            ];
            $validations[] = [
                'sqref' => "E2:I{$maxRow}",
                'type' => 'custom',
                'formula' => '$D2="WNI"',
                'strict' => true,
                'errorTitle' => 'Khusus Karyawan WNI',
                'error' => 'Kolom biru (E–I) hanya boleh diisi jika KEWARGANEGARAAN = WNI.',
            ];
            $validations[] = [
                'sqref' => "J2:Q{$maxRow}",
                'type' => 'custom',
                'formula' => '$D2="WNA"',
                'strict' => true,
                'errorTitle' => 'Khusus Karyawan WNA',
                'error' => 'Kolom kuning (J–Q) hanya boleh diisi jika KEWARGANEGARAAN = WNA.',
            ];
        }

        if ($lists['mpps'] !== []) {
            $endMpp = $masterStartRow + count($lists['mpps']) - 1;
            $validations[] = [
                'sqref' => "T2:T{$maxRow}",
                'formula' => "{$refSheet}!\$A\${$masterStartRow}:\$A\${$endMpp}",
                'strict' => false,
                'promptTitle' => 'MPP',
                'prompt' => 'Pilih dari Master MPP. Jika Lain-Lain, ketik format: Lain-Lain (Keterangan).',
            ];
        }

        if ($lists['jobTitles'] !== []) {
            $endJob = $masterStartRow + count($lists['jobTitles']) - 1;
            $validations[] = [
                'sqref' => "U2:U{$maxRow}",
                'formula' => "{$refSheet}!\$B\${$masterStartRow}:\$B\${$endJob}",
                'strict' => true,
            ];
        }

        if ($lists['plants'] !== []) {
            $endPlant = $masterStartRow + count($lists['plants']) - 1;
            $plantRange = "{$refSheet}!\$C\${$masterStartRow}:\$C\${$endPlant}";
            $validations[] = ['sqref' => "V2:V{$maxRow}", 'formula' => $plantRange, 'strict' => true];
            $validations[] = ['sqref' => "W2:W{$maxRow}", 'formula' => $plantRange, 'strict' => true];
            $validations[] = ['sqref' => "X2:X{$maxRow}", 'formula' => $plantRange, 'strict' => true];
        }

        if ($lists['blacklist'] !== []) {
            $endBlacklist = $masterStartRow + count($lists['blacklist']) - 1;
            $validations[] = [
                'sqref' => "Y2:Y{$maxRow}",
                'formula' => "{$refSheet}!\$F\${$masterStartRow}:\$F\${$endBlacklist}",
                'strict' => true,
            ];
        }

        if ($lists['roles'] !== []) {
            $endRole = $masterStartRow + count($lists['roles']) - 1;
            $validations[] = [
                'sqref' => "AA2:AA{$maxRow}",
                'formula' => "{$refSheet}!\$D\${$masterStartRow}:\$D\${$endRole}",
                'allowBlank' => false,
                'strict' => true,
                'promptTitle' => 'Role Pengguna (Wajib)',
                'prompt' => 'Wajib pilih salah satu role dari Master Role Pengguna.',
                'errorTitle' => 'Role Wajib Diisi',
                'error' => 'Kolom ROLE wajib diisi dan harus dipilih dari Master Role Pengguna.',
            ];
        }

        return $validations;
    }

    /**
     * Dynamic row-level Conditional Formatting rules:
     * - When D = "WNI": Blue columns (E-I) light up blue, Yellow columns (J-Q) turn muted gray.
     * - When D = "WNA": Yellow columns (J-Q) light up yellow, Blue columns (E-I) turn muted gray.
     *
     * @return array<int, array{
     *     sqref: string,
     *     rules: array<int, array{formula: string, bgColor: string, fontColor?: string}>
     * }>
     */
    public static function wniWnaConditionalFormats(int $maxRow = 1000): array
    {
        return [
            [
                'sqref' => "E2:I{$maxRow}",
                'rules' => [
                    ['formula' => '$D2="WNI"', 'bgColor' => 'DBEAFE'],
                    ['formula' => '$D2="WNA"', 'bgColor' => 'E2E8F0', 'fontColor' => '94A3B8'],
                ],
            ],
            [
                'sqref' => "J2:Q{$maxRow}",
                'rules' => [
                    ['formula' => '$D2="WNA"', 'bgColor' => 'FEF3C7'],
                    ['formula' => '$D2="WNI"', 'bgColor' => 'E2E8F0', 'fontColor' => '94A3B8'],
                ],
            ],
        ];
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
            $bgColor = $colIndex === EmployeeImportSchema::COL_EMAIL ? 'F8FAFC' : 'FFFFFF';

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
