<?php

declare(strict_types=1);

namespace App\Services\Imports;

use App\Actions\Users\CreateEmployeeUserAction;
use App\Enums\UserRole;
use App\Models\EmployeeProfile;
use App\Models\MasterJobTitle;
use App\Models\MasterMpp;
use App\Models\MasterNationality;
use App\Models\MasterPlant;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;

class EmployeeExcelImportService
{
    public function __construct(
        private readonly CreateEmployeeUserAction $createAction,
    ) {}

    /**
     * @return array{
     *     total: int,
     *     imported: int,
     *     failed: int,
     *     error_token: ?string,
     *     preview_errors: array<int, array{row: int, ktp: string, employee_code: string, name: string, messages: string}>
     * }
     */
    public function import(UploadedFile $file, User $actor): array
    {
        $nationalities = MasterNationality::active()->get()
            ->keyBy(static fn (MasterNationality $n): string => mb_strtolower(trim($n->name)));
        $mpps = MasterMpp::active()->get()
            ->keyBy(static fn (MasterMpp $m): string => mb_strtolower(trim($m->name)));
        $jobTitles = MasterJobTitle::active()->get()
            ->keyBy(static fn (MasterJobTitle $j): string => mb_strtolower(trim($j->name)));
        $plants = MasterPlant::active()->get()
            ->keyBy(static fn (MasterPlant $p): string => mb_strtolower(trim($p->name)));

        $roleMap = [];
        foreach (UserRole::cases() as $roleCase) {
            $roleMap[mb_strtolower($roleCase->value)] = $roleCase;
            $roleMap[mb_strtolower($roleCase->label())] = $roleCase;
        }

        $existingKtps = EmployeeProfile::whereNotNull('ktp_number')->pluck('ktp_number')
            ->map(static fn ($v): string => (string) $v)
            ->flip()
            ->all();
        $existingCodes = EmployeeProfile::whereNotNull('employee_code')->pluck('employee_code')
            ->map(static fn ($v): string => (string) $v)
            ->flip()
            ->all();
        $existingEmails = User::pluck('email')
            ->map(static fn ($v): string => mb_strtolower((string) $v))
            ->flip()
            ->all();

        $total = 0;
        $imported = 0;
        $failedRows = [];
        $previewErrors = [];

        $reader = new Reader;
        $reader->open($file->getRealPath());

        try {
            $targetSheet = null;
            foreach ($reader->getSheetIterator() as $sheet) {
                if (mb_strtolower(trim($sheet->getName())) === 'upload data (hr)') {
                    $targetSheet = $sheet;
                    break;
                }
                if ($targetSheet === null) {
                    $targetSheet = $sheet;
                }
            }

            if ($targetSheet !== null) {
                $rowNumber = 0;
                foreach ($targetSheet->getRowIterator() as $row) {
                    $rowNumber++;
                    $rawCells = $this->normalizeRowCells($row->toArray());

                    // Skip header row (row 1)
                    if ($rowNumber === 1) {
                        continue;
                    }

                    // Skip completely empty rows or sheet instruction/note rows
                    if ($this->isRowEmpty($rawCells) || $this->isInstructionRow($rawCells)) {
                        continue;
                    }

                    $total++;

                    $validation = $this->validateRow(
                        $rawCells,
                        $nationalities->all(),
                        $mpps->all(),
                        $jobTitles->all(),
                        $plants->all(),
                        $roleMap,
                        $existingKtps,
                        $existingCodes,
                        $existingEmails,
                    );

                    if ($validation['errors'] !== []) {
                        $messageText = implode('; ', $validation['messages']);
                        $failedRows[] = [
                            'cells' => $rawCells,
                            'error_cols' => $validation['errors'],
                            'error_message' => $messageText,
                        ];

                        if (count($previewErrors) < 50) {
                            $previewErrors[] = [
                                'row' => $rowNumber,
                                'ktp' => $rawCells[EmployeeImportSchema::COL_KTP],
                                'employee_code' => $rawCells[EmployeeImportSchema::COL_EMPLOYEE_CODE],
                                'name' => $rawCells[EmployeeImportSchema::COL_NAME],
                                'messages' => $messageText,
                            ];
                        }

                        continue;
                    }

                    /** @var array<string, mixed> $payload */
                    $payload = $validation['payload'];
                    $this->createAction->execute($payload);
                    $imported++;

                    // Update uniqueness trackers to catch intra-file duplicates
                    $existingKtps[(string) $payload['ktp_number']] = true;
                    $existingCodes[(string) $payload['employee_code']] = true;
                    $existingEmails[mb_strtolower((string) $payload['email'])] = true;
                }
            }
        } finally {
            $reader->close();
        }

        $errorToken = null;
        if ($failedRows !== []) {
            $errorToken = $this->generateErrorWorkbook($failedRows, $actor);
        }

        return [
            'total' => $total,
            'imported' => $imported,
            'failed' => count($failedRows),
            'error_token' => $errorToken,
            'preview_errors' => $previewErrors,
        ];
    }

    /**
     * @param  array<int, mixed>  $values
     * @return array<int, string>
     */
    private function normalizeRowCells(array $values): array
    {
        $normalized = [];
        $headerCount = count(EmployeeImportSchema::headers());

        for ($i = 0; $i < $headerCount; $i++) {
            $raw = $values[$i] ?? '';
            $normalized[$i] = $this->stringifyCell($raw, $i);
        }

        return $normalized;
    }

    private function stringifyCell(mixed $raw, int $colIndex): string
    {
        if ($raw === null) {
            return '';
        }

        if ($raw instanceof DateTimeInterface) {
            return $raw->format('Y-m-d');
        }

        if (is_bool($raw)) {
            return $raw ? 'Ya' : 'Tidak';
        }

        if (is_int($raw)) {
            return (string) $raw;
        }

        if (is_float($raw)) {
            if (in_array($colIndex, EmployeeImportSchema::textNumericColumns(), true) || floor($raw) === $raw) {
                return sprintf('%.0f', $raw);
            }

            return (string) $raw;
        }

        return trim((string) $raw);
    }

    /**
     * @param  array<int, string>  $cells
     */
    private function isRowEmpty(array $cells): bool
    {
        foreach ($cells as $val) {
            if ($val !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * Skip instructional comment rows copied directly from reference sheet (e.g. "*validasi...").
     *
     * @param  array<int, string>  $cells
     */
    private function isInstructionRow(array $cells): bool
    {
        $colA = $cells[EmployeeImportSchema::COL_KTP];
        $colB = $cells[EmployeeImportSchema::COL_EMPLOYEE_CODE];
        $colC = $cells[EmployeeImportSchema::COL_NAME];

        if (str_starts_with($colA, '*') || str_starts_with(mb_strtolower($colA), 'semua mandatory')) {
            return true;
        }

        if ($colA === '' && $colB === '' && $colC === '') {
            foreach ($cells as $val) {
                if (str_starts_with($val, '*')) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $cells
     * @param  array<string, MasterNationality>  $nationalities
     * @param  array<string, MasterMpp>  $mpps
     * @param  array<string, MasterJobTitle>  $jobTitles
     * @param  array<string, MasterPlant>  $plants
     * @param  array<string, UserRole>  $roleMap
     * @param  array<string, mixed>  $existingKtps
     * @param  array<string, mixed>  $existingCodes
     * @param  array<string, mixed>  $existingEmails
     * @return array{
     *     errors: array<int, true>,
     *     messages: array<int, string>,
     *     payload: array<string, mixed>
     * }
     */
    private function validateRow(
        array $cells,
        array $nationalities,
        array $mpps,
        array $jobTitles,
        array $plants,
        array $roleMap,
        array $existingKtps,
        array $existingCodes,
        array $existingEmails,
    ): array {
        $errorCols = [];
        $messages = [];

        $addError = static function (int $col, string $msg) use (&$errorCols, &$messages): void {
            $errorCols[$col] = true;
            $messages[] = $msg;
        };

        // 0. Resolve KEWARGANEGARAAN lebih dulu agar validasi NO KTP menyesuaikan WNI vs WNA
        $natText = $cells[EmployeeImportSchema::COL_NATIONALITY];
        $nationality = $nationalities[mb_strtolower($natText)] ?? null;
        if ($natText === '') {
            $addError(EmployeeImportSchema::COL_NATIONALITY, 'KEWARGANEGARAAN wajib diisi (WNI/WNA)');
        } elseif ($nationality === null) {
            $addError(EmployeeImportSchema::COL_NATIONALITY, "KEWARGANEGARAAN '{$natText}' tidak sesuai Master Data");
        }

        $isWna = (bool) $nationality?->requires_country;

        // 1. NO KTP (WNI wajib 16 digit angka; WNA bebas format negara asal maks 50 karakter; selalu unik)
        $ktp = $cells[EmployeeImportSchema::COL_KTP];
        if ($ktp === '') {
            $addError(EmployeeImportSchema::COL_KTP, 'NO KTP wajib diisi');
        } elseif ($isWna) {
            if (mb_strlen($ktp) > 50) {
                $addError(EmployeeImportSchema::COL_KTP, 'NO KTP / Identitas WNA maksimal 50 karakter');
            } elseif (isset($existingKtps[$ktp])) {
                $addError(EmployeeImportSchema::COL_KTP, "NO KTP {$ktp} sudah terdaftar / duplikat");
            }
        } elseif (preg_match('/^[0-9]{16}$/', $ktp) !== 1) {
            $addError(EmployeeImportSchema::COL_KTP, 'NO KTP wajib tepat 16 digit angka untuk WNI');
        } elseif (isset($existingKtps[$ktp])) {
            $addError(EmployeeImportSchema::COL_KTP, "NO KTP {$ktp} sudah terdaftar / duplikat");
        }

        // 2. ID KARYAWAN (9 digit, unique)
        $employeeCode = $cells[EmployeeImportSchema::COL_EMPLOYEE_CODE];
        if ($employeeCode === '') {
            $addError(EmployeeImportSchema::COL_EMPLOYEE_CODE, 'ID KARYAWAN wajib diisi');
        } elseif (preg_match('/^[0-9]{9}$/', $employeeCode) !== 1) {
            $addError(EmployeeImportSchema::COL_EMPLOYEE_CODE, 'ID KARYAWAN wajib tepat 9 digit angka');
        } elseif (isset($existingCodes[$employeeCode])) {
            $addError(EmployeeImportSchema::COL_EMPLOYEE_CODE, "ID KARYAWAN {$employeeCode} sudah terdaftar / duplikat");
        }

        // 3. NAMA KARYAWAN
        $name = $cells[EmployeeImportSchema::COL_NAME];
        if ($name === '') {
            $addError(EmployeeImportSchema::COL_NAME, 'NAMA KARYAWAN wajib diisi');
        } elseif (mb_strlen($name) > 255) {
            $addError(EmployeeImportSchema::COL_NAME, 'NAMA KARYAWAN maksimal 255 karakter');
        }

        // 5. Kontrak Kerja: Blok Biru (WNI: E-I) vs Blok Kuning (WNA: J-Q) — eksklusif salah satu
        $contractStart = null;
        $contractEnd = null;
        $salary = null;
        $bankName = '';
        $bankAccount = '';
        $leaveEntitlement = null;
        $accommodationAllowance = null;
        $facilityHouse = false;
        $facilityCar = false;

        if ($nationality !== null) {
            $isWna = (bool) $nationality->requires_country;

            if (! $isWna) {
                // WNI: blok kuning J-Q HARUS KOSONG
                foreach (EmployeeImportSchema::wnaColumns() as $wnaCol) {
                    if ($cells[$wnaCol] !== '') {
                        $headerName = EmployeeImportSchema::headers()[$wnaCol];
                        $addError($wnaCol, "Kolom WNA ({$headerName}) tidak boleh diisi untuk karyawan WNI");
                    }
                }

                // WNI: blok biru E-I validasi wajib
                $contractStart = $this->parseDate($cells[EmployeeImportSchema::COL_WNI_START_DATE]);
                if ($cells[EmployeeImportSchema::COL_WNI_START_DATE] === '') {
                    $addError(EmployeeImportSchema::COL_WNI_START_DATE, 'TANGGAL MULAI (WNI) wajib diisi');
                } elseif ($contractStart === null) {
                    $addError(EmployeeImportSchema::COL_WNI_START_DATE, 'Format TANGGAL MULAI (WNI) tidak valid');
                }

                if ($cells[EmployeeImportSchema::COL_WNI_END_DATE] !== '') {
                    $contractEnd = $this->parseDate($cells[EmployeeImportSchema::COL_WNI_END_DATE]);
                    if ($contractEnd === null) {
                        $addError(EmployeeImportSchema::COL_WNI_END_DATE, 'Format TANGGAL AKHIR (WNI) tidak valid');
                    } elseif ($contractStart !== null && $contractEnd < $contractStart) {
                        $addError(EmployeeImportSchema::COL_WNI_END_DATE, 'TANGGAL AKHIR (WNI) tidak boleh sebelum TANGGAL MULAI');
                    }
                }

                $salary = $this->parseNumber($cells[EmployeeImportSchema::COL_WNI_SALARY]);
                if ($cells[EmployeeImportSchema::COL_WNI_SALARY] === '') {
                    $addError(EmployeeImportSchema::COL_WNI_SALARY, 'GAJI (UMR) wajib diisi');
                } elseif ($salary === null || $salary < 0) {
                    $addError(EmployeeImportSchema::COL_WNI_SALARY, 'GAJI (UMR) harus berupa angka >= 0');
                }

                $bankName = $cells[EmployeeImportSchema::COL_WNI_BANK_NAME];
                if ($bankName === '') {
                    $addError(EmployeeImportSchema::COL_WNI_BANK_NAME, 'NAMA BANK (WNI) wajib diisi');
                }

                $bankAccount = $cells[EmployeeImportSchema::COL_WNI_BANK_ACCOUNT];
                if ($bankAccount === '') {
                    $addError(EmployeeImportSchema::COL_WNI_BANK_ACCOUNT, 'NOMER REKENING (WNI) wajib diisi');
                } elseif (preg_match('/^[0-9]+$/', $bankAccount) !== 1) {
                    $addError(EmployeeImportSchema::COL_WNI_BANK_ACCOUNT, 'NOMER REKENING (WNI) harus berupa angka');
                }
            } else {
                // WNA: blok biru E-I HARUS KOSONG
                foreach (EmployeeImportSchema::wniColumns() as $wniCol) {
                    if ($cells[$wniCol] !== '') {
                        $headerName = EmployeeImportSchema::headers()[$wniCol];
                        $addError($wniCol, "Kolom WNI ({$headerName}) tidak boleh diisi untuk karyawan WNA");
                    }
                }

                // WNA: blok kuning J-Q validasi wajib
                $contractStart = $this->parseDate($cells[EmployeeImportSchema::COL_WNA_START_DATE]);
                if ($cells[EmployeeImportSchema::COL_WNA_START_DATE] === '') {
                    $addError(EmployeeImportSchema::COL_WNA_START_DATE, 'TANGGAL MULAI (WNA) wajib diisi');
                } elseif ($contractStart === null) {
                    $addError(EmployeeImportSchema::COL_WNA_START_DATE, 'Format TANGGAL MULAI (WNA) tidak valid');
                }

                if ($cells[EmployeeImportSchema::COL_WNA_END_DATE] !== '') {
                    $contractEnd = $this->parseDate($cells[EmployeeImportSchema::COL_WNA_END_DATE]);
                    if ($contractEnd === null) {
                        $addError(EmployeeImportSchema::COL_WNA_END_DATE, 'Format TANGGAL AKHIR (WNA) tidak valid');
                    } elseif ($contractStart !== null && $contractEnd < $contractStart) {
                        $addError(EmployeeImportSchema::COL_WNA_END_DATE, 'TANGGAL AKHIR (WNA) tidak boleh sebelum TANGGAL MULAI');
                    }
                }

                $salary = $this->parseNumber($cells[EmployeeImportSchema::COL_WNA_SALARY]);
                if ($cells[EmployeeImportSchema::COL_WNA_SALARY] === '') {
                    $addError(EmployeeImportSchema::COL_WNA_SALARY, 'GAJI (WNA) wajib diisi');
                } elseif ($salary === null || $salary < 0) {
                    $addError(EmployeeImportSchema::COL_WNA_SALARY, 'GAJI (WNA) harus berupa angka >= 0');
                }

                $leaveEntitlement = $cells[EmployeeImportSchema::COL_WNA_LEAVE];
                if ($leaveEntitlement === '') {
                    $addError(EmployeeImportSchema::COL_WNA_LEAVE, 'CUTI (WNA) wajib diisi');
                }

                $accommodationAllowance = $this->parseNumber($cells[EmployeeImportSchema::COL_WNA_ACCOMMODATION]);
                if ($cells[EmployeeImportSchema::COL_WNA_ACCOMMODATION] === '') {
                    $addError(EmployeeImportSchema::COL_WNA_ACCOMMODATION, 'AKOMODASI (WNA) wajib diisi');
                } elseif ($accommodationAllowance === null || $accommodationAllowance < 0) {
                    $addError(EmployeeImportSchema::COL_WNA_ACCOMMODATION, 'AKOMODASI (WNA) harus berupa angka >= 0');
                }

                $facilityRaw = $cells[EmployeeImportSchema::COL_WNA_FACILITY];
                if ($facilityRaw === '') {
                    $addError(EmployeeImportSchema::COL_WNA_FACILITY, 'FASILITAS (WNA) wajib diisi (Rumah / Mobil / Rumah, Mobil / Tidak)');
                } else {
                    $facilityLower = mb_strtolower($facilityRaw);
                    $facilityHouse = str_contains($facilityLower, 'rumah');
                    $facilityCar = str_contains($facilityLower, 'mobil');
                    $isNone = in_array($facilityLower, ['tidak', 'tidak ada', 'none', '-'], true);
                    if (! $facilityHouse && ! $facilityCar && ! $isNone) {
                        $addError(EmployeeImportSchema::COL_WNA_FACILITY, "FASILITAS '{$facilityRaw}' tidak dikenali (isi: Rumah, Mobil, Rumah & Mobil, atau Tidak)");
                    }
                }

                $bankName = $cells[EmployeeImportSchema::COL_WNA_BANK_NAME];
                if ($bankName === '') {
                    $addError(EmployeeImportSchema::COL_WNA_BANK_NAME, 'NAMA BANK (WNA) wajib diisi');
                }

                $bankAccount = $cells[EmployeeImportSchema::COL_WNA_BANK_ACCOUNT];
                if ($bankAccount === '') {
                    $addError(EmployeeImportSchema::COL_WNA_BANK_ACCOUNT, 'NOMER REKENING (WNA) wajib diisi');
                } elseif (preg_match('/^[0-9]+$/', $bankAccount) !== 1) {
                    $addError(EmployeeImportSchema::COL_WNA_BANK_ACCOUNT, 'NOMER REKENING (WNA) harus berupa angka');
                }
            }
        }

        // 6. TANGGAL MASUK & BERHENTI BEKERJA
        $joinDate = $this->parseDate($cells[EmployeeImportSchema::COL_JOIN_DATE]);
        if ($cells[EmployeeImportSchema::COL_JOIN_DATE] === '') {
            $addError(EmployeeImportSchema::COL_JOIN_DATE, 'TANGGAL MASUK BEKERJA wajib diisi');
        } elseif ($joinDate === null) {
            $addError(EmployeeImportSchema::COL_JOIN_DATE, 'Format TANGGAL MASUK BEKERJA tidak valid');
        }

        $resignDate = null;
        if ($cells[EmployeeImportSchema::COL_RESIGN_DATE] !== '') {
            $resignDate = $this->parseDate($cells[EmployeeImportSchema::COL_RESIGN_DATE]);
            if ($resignDate === null) {
                $addError(EmployeeImportSchema::COL_RESIGN_DATE, 'Format TANGGAL BERHENTI BEKERJA tidak valid');
            } elseif ($joinDate !== null && $resignDate < $joinDate) {
                $addError(EmployeeImportSchema::COL_RESIGN_DATE, 'TANGGAL BERHENTI BEKERJA tidak boleh sebelum TANGGAL MASUK BEKERJA');
            }
        }

        // 7. MPP (mendukung format "Lain-Lain (Keterangan)" / "Lain-Lain: Keterangan")
        $mppRaw = $cells[EmployeeImportSchema::COL_MPP];
        $mpp = null;
        $mppOther = null;
        if ($mppRaw === '') {
            $addError(EmployeeImportSchema::COL_MPP, 'MPP wajib diisi');
        } else {
            [$mppLookupName, $parsedMppOther] = $this->parseConditionalMasterValue($mppRaw);
            $mpp = $mpps[mb_strtolower($mppLookupName)] ?? null;
            if ($mpp === null) {
                $addError(EmployeeImportSchema::COL_MPP, "MPP '{$mppRaw}' tidak sesuai Master MPP");
            } elseif ($mpp->requires_custom_text) {
                if ($parsedMppOther === null || $parsedMppOther === '') {
                    $addError(EmployeeImportSchema::COL_MPP, "MPP '{$mpp->name}' wajib disertai keterangan, misal: {$mpp->name} (Keterangan)");
                } else {
                    $mppOther = $parsedMppOther;
                }
            }
        }

        // 8. JABATAN
        $jobRaw = $cells[EmployeeImportSchema::COL_JOB_TITLE];
        $jobTitle = $jobTitles[mb_strtolower($jobRaw)] ?? null;
        if ($jobRaw === '') {
            $addError(EmployeeImportSchema::COL_JOB_TITLE, 'JABATAN wajib diisi');
        } elseif ($jobTitle === null) {
            $addError(EmployeeImportSchema::COL_JOB_TITLE, "JABATAN '{$jobRaw}' tidak sesuai Master Jabatan");
        }

        // 9. CABANG PENGGAJIAN, LOKASI KERJA, UNIT (Master Plant)
        $payrollPlant = $this->resolvePlant($cells[EmployeeImportSchema::COL_PAYROLL_PLANT], $plants, EmployeeImportSchema::COL_PAYROLL_PLANT, 'CABANG PENGGAJIAN', $addError);
        $workPlant = $this->resolvePlant($cells[EmployeeImportSchema::COL_WORK_PLANT], $plants, EmployeeImportSchema::COL_WORK_PLANT, 'LOKASI KERJA', $addError);
        $unitPlant = $this->resolvePlant($cells[EmployeeImportSchema::COL_UNIT_PLANT], $plants, EmployeeImportSchema::COL_UNIT_PLANT, 'UNIT', $addError);

        // 10. BLACK LIST (Ya / Tidak)
        $blacklistRaw = $cells[EmployeeImportSchema::COL_BLACKLIST];
        $isBlacklisted = false;
        if ($blacklistRaw === '') {
            $addError(EmployeeImportSchema::COL_BLACKLIST, 'BLACK LIST wajib diisi (Ya/Tidak)');
        } else {
            $blLower = mb_strtolower($blacklistRaw);
            if (in_array($blLower, ['ya', 'iya', 'yes', '1', 'true'], true)) {
                $isBlacklisted = true;
            } elseif (in_array($blLower, ['tidak', 'no', '0', 'false'], true)) {
                $isBlacklisted = false;
            } else {
                $addError(EmployeeImportSchema::COL_BLACKLIST, "BLACK LIST '{$blacklistRaw}' harus diisi Ya atau Tidak");
            }
        }

        // 11. EMAIL (opsional — auto-generate {employee_code}@hris.local)
        $emailRaw = mb_strtolower($cells[EmployeeImportSchema::COL_EMAIL]);
        $email = $emailRaw !== '' ? $emailRaw : ($employeeCode !== '' ? "{$employeeCode}@hris.local" : '');
        if ($emailRaw !== '' && filter_var($emailRaw, FILTER_VALIDATE_EMAIL) === false) {
            $addError(EmployeeImportSchema::COL_EMAIL, "Format EMAIL '{$emailRaw}' tidak valid");
        } elseif ($email !== '' && isset($existingEmails[$email])) {
            $targetCol = $emailRaw !== '' ? EmployeeImportSchema::COL_EMAIL : EmployeeImportSchema::COL_EMPLOYEE_CODE;
            $addError($targetCol, "Email {$email} sudah terdaftar / duplikat");
        }

        // 12. ROLE (wajib diisi dari Master Role Pengguna)
        $roleRaw = $cells[EmployeeImportSchema::COL_ROLE];
        $role = UserRole::Karyawan;
        if ($roleRaw === '') {
            $addError(EmployeeImportSchema::COL_ROLE, 'ROLE wajib diisi');
        } else {
            $resolvedRole = $roleMap[mb_strtolower($roleRaw)] ?? null;
            if ($resolvedRole === null) {
                $addError(EmployeeImportSchema::COL_ROLE, "ROLE '{$roleRaw}' tidak sesuai Master Role Pengguna");
            } else {
                $role = $resolvedRole;
            }
        }

        return [
            'errors' => $errorCols,
            'messages' => array_values(array_unique($messages)),
            'payload' => [
                'name' => $name,
                'email' => $email,
                'password' => $employeeCode,
                'role' => $role,
                'is_active' => true,
                'ktp_number' => $ktp,
                'employee_code' => $employeeCode,
                'nationality_id' => $nationality?->id,
                'contract_start_date' => $contractStart,
                'contract_end_date' => $contractEnd,
                'salary' => $salary,
                'leave_entitlement' => $leaveEntitlement,
                'accommodation_allowance' => $accommodationAllowance,
                'facility_house' => $facilityHouse,
                'facility_car' => $facilityCar,
                'bank_name' => $bankName,
                'bank_account_number' => $bankAccount,
                'join_date' => $joinDate,
                'resign_date' => $resignDate,
                'mpp_id' => $mpp?->id,
                'mpp_other' => $mppOther,
                'job_title_id' => $jobTitle?->id,
                'payroll_plant_id' => $payrollPlant?->id,
                'work_plant_id' => $workPlant?->id,
                'unit_plant_id' => $unitPlant?->id,
                'is_blacklisted' => $isBlacklisted,
            ],
        ];
    }

    /**
     * @param  array<string, MasterPlant>  $plants
     * @param  callable(int, string): void  $addError
     */
    private function resolvePlant(
        string $raw,
        array $plants,
        int $colIndex,
        string $label,
        callable $addError
    ): ?MasterPlant {
        if ($raw === '') {
            $addError($colIndex, "{$label} wajib diisi");

            return null;
        }

        $plant = $plants[mb_strtolower($raw)] ?? null;
        if ($plant === null) {
            $addError($colIndex, "{$label} '{$raw}' tidak sesuai Master Plant");
        }

        return $plant;
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    private function parseConditionalMasterValue(string $raw): array
    {
        if (preg_match('/^(.+?)\s*\((.+)\)\s*$/', $raw, $matches) === 1) {
            return [trim($matches[1]), trim($matches[2])];
        }

        if (preg_match('/^(.+?)\s*[:]\s*(.+)$/', $raw, $matches) === 1) {
            return [trim($matches[1]), trim($matches[2])];
        }

        return [trim($raw), null];
    }

    private function parseDate(string $raw): ?string
    {
        if ($raw === '') {
            return null;
        }

        $formats = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'];
        foreach ($formats as $format) {
            try {
                $parsed = CarbonImmutable::createFromFormat('!'.$format, $raw);
                if ($parsed !== false && $parsed->format($format) === $raw) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Throwable) {
                // try next format
            }
        }

        return null;
    }

    private function parseNumber(string $raw): ?float
    {
        if ($raw === '') {
            return null;
        }

        $cleaned = str_replace(['Rp', 'rp', ' ', ','], '', $raw);
        if (! is_numeric($cleaned)) {
            return null;
        }

        return (float) $cleaned;
    }

    /**
     * @param  array<int, array{cells: array<int, string>, error_cols: array<int, true>, error_message: string}>  $failedRows
     */
    private function generateErrorWorkbook(array $failedRows, User $actor): string
    {
        $token = Str::uuid()->toString();
        $tmpFile = tempnam(sys_get_temp_dir(), 'hris_err_');
        $xlsxPath = $tmpFile.'.xlsx';
        @rename($tmpFile, $xlsxPath);

        try {
            $writer = new Writer;
            $writer->openToFile($xlsxPath);

            $sheet = $writer->getCurrentSheet();
            $sheet->setName('Upload Data (HR)');
            $sheet->setSheetView(new SheetView(freezeRow: 2, freezeColumn: 'D'));
            foreach (EmployeeImportSchema::columnWidths(includeErrorColumn: true) as $colNum => $width) {
                $sheet->setColumnWidth($width, $colNum);
            }

            $headerBorder = new Border(
                new BorderPart(BorderName::TOP, '94A3B8', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::RIGHT, '94A3B8', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::BOTTOM, '94A3B8', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::LEFT, '94A3B8', BorderWidth::THIN, BorderStyle::SOLID),
            );
            $cellBorder = new Border(
                new BorderPart(BorderName::TOP, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::RIGHT, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::BOTTOM, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::LEFT, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
            );
            $errorBorder = new Border(
                new BorderPart(BorderName::TOP, 'EF4444', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::RIGHT, 'EF4444', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::BOTTOM, 'EF4444', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::LEFT, 'EF4444', BorderWidth::THIN, BorderStyle::SOLID),
            );

            $headerDefault = new Style(fontBold: true, fontSize: 10, fontColor: 'FFFFFF', fontName: 'Calibri', cellAlignment: CellAlignment::CENTER, cellVerticalAlignment: CellVerticalAlignment::CENTER, shouldWrapText: true, border: $headerBorder, backgroundColor: 'C81E1E');
            $headerWni = new Style(fontBold: true, fontSize: 10, fontColor: '1E3A8A', fontName: 'Calibri', cellAlignment: CellAlignment::CENTER, cellVerticalAlignment: CellVerticalAlignment::CENTER, shouldWrapText: true, border: $headerBorder, backgroundColor: 'C9DAF8');
            $headerWna = new Style(fontBold: true, fontSize: 10, fontColor: '78350F', fontName: 'Calibri', cellAlignment: CellAlignment::CENTER, cellVerticalAlignment: CellVerticalAlignment::CENTER, shouldWrapText: true, border: $headerBorder, backgroundColor: 'FFF2CC');
            $headerOptional = new Style(fontBold: true, fontSize: 10, fontColor: '334155', fontName: 'Calibri', cellAlignment: CellAlignment::CENTER, cellVerticalAlignment: CellVerticalAlignment::CENTER, shouldWrapText: true, border: $headerBorder, backgroundColor: 'E2E8F0');
            $headerError = new Style(fontBold: true, fontSize: 10, fontColor: 'FFFFFF', fontName: 'Calibri', cellAlignment: CellAlignment::CENTER, cellVerticalAlignment: CellVerticalAlignment::CENTER, shouldWrapText: true, border: $headerBorder, backgroundColor: '991B1B');

            $rowTintStyle = new Style(fontSize: 10, fontName: 'Calibri', cellVerticalAlignment: CellVerticalAlignment::CENTER, border: $cellBorder, backgroundColor: 'FEF2F2');
            $rowTintTextStyle = new Style(fontSize: 10, fontName: 'Calibri', cellVerticalAlignment: CellVerticalAlignment::CENTER, border: $cellBorder, backgroundColor: 'FEF2F2', format: '@');
            $errorCellStyle = new Style(fontBold: true, fontSize: 10, fontColor: '991B1B', fontName: 'Calibri', cellVerticalAlignment: CellVerticalAlignment::CENTER, border: $errorBorder, backgroundColor: 'FCA5A5');
            $errorCellTextStyle = new Style(fontBold: true, fontSize: 10, fontColor: '991B1B', fontName: 'Calibri', cellVerticalAlignment: CellVerticalAlignment::CENTER, border: $errorBorder, backgroundColor: 'FCA5A5', format: '@');
            $errorNotesStyle = new Style(fontSize: 10, fontColor: '991B1B', fontName: 'Calibri', cellVerticalAlignment: CellVerticalAlignment::CENTER, shouldWrapText: true, border: $errorBorder, backgroundColor: 'FEE2E2');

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
            $headerCells[] = new StringCell('KETERANGAN ERROR', $headerError);
            $writer->addRow(new Row($headerCells, height: 34.0));

            foreach ($failedRows as $failed) {
                $rowCells = [];
                foreach ($failed['cells'] as $colIndex => $value) {
                    $isErrCell = isset($failed['error_cols'][$colIndex]);
                    $isTextNum = in_array($colIndex, EmployeeImportSchema::textNumericColumns(), true);

                    $style = match (true) {
                        $isErrCell && $isTextNum => $errorCellTextStyle,
                        $isErrCell => $errorCellStyle,
                        $isTextNum => $rowTintTextStyle,
                        default => $rowTintStyle,
                    };

                    $rowCells[] = new StringCell($this->neutralizeFormula($value), $style);
                }

                $rowCells[] = new StringCell($this->neutralizeFormula($failed['error_message']), $errorNotesStyle);
                $writer->addRow(new Row($rowCells, height: 28.0));
            }

            $lists = EmployeeExcelTemplateService::referenceLists();
            $masterStartRow = EmployeeExcelTemplateService::appendReferenceSheet($writer, $lists, $headerDefault, $headerWni, $cellBorder);

            $writer->close();

            ExcelDropdownInjector::inject(
                $xlsxPath,
                EmployeeExcelTemplateService::dropdownValidations($lists, $masterStartRow, max(1000, count($failedRows) + 10)),
                sheetNumber: 1
            );

            $binary = file_get_contents($xlsxPath);
            Storage::disk('local')->put("imports/errors/{$actor->id}/{$token}.xlsx", $binary !== false ? $binary : '');
        } finally {
            @unlink($xlsxPath);
        }

        return $token;
    }

    private function neutralizeFormula(string $value): string
    {
        if ($value !== '' && $value !== '-' && preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
