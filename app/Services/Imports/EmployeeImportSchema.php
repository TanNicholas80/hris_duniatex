<?php

declare(strict_types=1);

namespace App\Services\Imports;

final class EmployeeImportSchema
{
    public const int COL_KTP = 0;

    public const int COL_EMPLOYEE_CODE = 1;

    public const int COL_NAME = 2;

    public const int COL_NATIONALITY = 3;

    // Blok Biru (WNI): E-I
    public const int COL_WNI_START_DATE = 4;

    public const int COL_WNI_END_DATE = 5;

    public const int COL_WNI_SALARY = 6;

    public const int COL_WNI_BANK_NAME = 7;

    public const int COL_WNI_BANK_ACCOUNT = 8;

    // Blok Kuning (WNA): J-Q
    public const int COL_WNA_START_DATE = 9;

    public const int COL_WNA_END_DATE = 10;

    public const int COL_WNA_SALARY = 11;

    public const int COL_WNA_LEAVE = 12;

    public const int COL_WNA_ACCOMMODATION = 13;

    public const int COL_WNA_FACILITY = 14;

    public const int COL_WNA_BANK_NAME = 15;

    public const int COL_WNA_BANK_ACCOUNT = 16;

    // Status Karyawan: R-Y
    public const int COL_JOIN_DATE = 17;

    public const int COL_RESIGN_DATE = 18;

    public const int COL_MPP = 19;

    public const int COL_JOB_TITLE = 20;

    public const int COL_PAYROLL_PLANT = 21;

    public const int COL_WORK_PLANT = 22;

    public const int COL_UNIT_PLANT = 23;

    public const int COL_BLACKLIST = 24;

    // Opsional Akun: Z-AA
    public const int COL_EMAIL = 25;

    public const int COL_ROLE = 26;

    // Tambahan khusus file Excel Error: AB
    public const int COL_ERROR_NOTES = 27;

    /**
     * @return array<int, string>
     */
    public static function headers(): array
    {
        return [
            self::COL_KTP => 'NO KTP',
            self::COL_EMPLOYEE_CODE => 'ID KARYAWAN',
            self::COL_NAME => 'NAMA KARYAWAN',
            self::COL_NATIONALITY => 'KEWARGANEGARAAN',
            self::COL_WNI_START_DATE => 'TANGGAL MULAI',
            self::COL_WNI_END_DATE => 'TANGGAL AKHIR',
            self::COL_WNI_SALARY => 'GAJI (UMR)',
            self::COL_WNI_BANK_NAME => 'NAMA BANK',
            self::COL_WNI_BANK_ACCOUNT => 'NOMER REKENING',
            self::COL_WNA_START_DATE => 'TANGGAL MULAI',
            self::COL_WNA_END_DATE => 'TANGGAL AKHIR',
            self::COL_WNA_SALARY => 'GAJI',
            self::COL_WNA_LEAVE => 'CUTI',
            self::COL_WNA_ACCOMMODATION => 'AKOMODASI',
            self::COL_WNA_FACILITY => 'FASILITAS',
            self::COL_WNA_BANK_NAME => 'NAMA BANK',
            self::COL_WNA_BANK_ACCOUNT => 'NOMER REKENING',
            self::COL_JOIN_DATE => 'TANGGAL MASUK BEKERJA',
            self::COL_RESIGN_DATE => 'TANGGAL BERHENTI BEKERJA',
            self::COL_MPP => 'MPP',
            self::COL_JOB_TITLE => 'JABATAN',
            self::COL_PAYROLL_PLANT => 'CABANG PENGGAJIAN',
            self::COL_WORK_PLANT => 'LOKASI KERJA',
            self::COL_UNIT_PLANT => 'UNIT',
            self::COL_BLACKLIST => 'BLACK LIST',
            self::COL_EMAIL => 'EMAIL (OPSIONAL)',
            self::COL_ROLE => 'ROLE (OPSIONAL)',
        ];
    }

    /**
     * @return array<int, int>
     */
    public static function wniColumns(): array
    {
        return [
            self::COL_WNI_START_DATE,
            self::COL_WNI_END_DATE,
            self::COL_WNI_SALARY,
            self::COL_WNI_BANK_NAME,
            self::COL_WNI_BANK_ACCOUNT,
        ];
    }

    /**
     * @return array<int, int>
     */
    public static function wnaColumns(): array
    {
        return [
            self::COL_WNA_START_DATE,
            self::COL_WNA_END_DATE,
            self::COL_WNA_SALARY,
            self::COL_WNA_LEAVE,
            self::COL_WNA_ACCOMMODATION,
            self::COL_WNA_FACILITY,
            self::COL_WNA_BANK_NAME,
            self::COL_WNA_BANK_ACCOUNT,
        ];
    }

    /**
     * @return array<int, int>
     */
    public static function textNumericColumns(): array
    {
        return [
            self::COL_KTP,
            self::COL_EMPLOYEE_CODE,
            self::COL_WNI_BANK_ACCOUNT,
            self::COL_WNA_BANK_ACCOUNT,
        ];
    }

    /**
     * @return array<int, int>
     */
    public static function centeredDataColumns(): array
    {
        return [
            self::COL_NATIONALITY,
            self::COL_WNI_START_DATE,
            self::COL_WNI_END_DATE,
            self::COL_WNA_START_DATE,
            self::COL_WNA_END_DATE,
            self::COL_JOIN_DATE,
            self::COL_RESIGN_DATE,
            self::COL_BLACKLIST,
        ];
    }

    /**
     * Column widths keyed by 1-based Excel column index (for Sheet::setColumnWidth).
     *
     * @return array<positive-int, float>
     */
    public static function columnWidths(bool $includeErrorColumn = false): array
    {
        $widths = [
            1 => 22.0,  // A: NO KTP
            2 => 16.0,  // B: ID KARYAWAN
            3 => 28.0,  // C: NAMA KARYAWAN
            4 => 20.0,  // D: KEWARGANEGARAAN
            5 => 17.0,  // E: TANGGAL MULAI (WNI)
            6 => 17.0,  // F: TANGGAL AKHIR (WNI)
            7 => 16.0,  // G: GAJI (UMR)
            8 => 16.0,  // H: NAMA BANK (WNI)
            9 => 20.0,  // I: NOMER REKENING (WNI)
            10 => 17.0, // J: TANGGAL MULAI (WNA)
            11 => 17.0, // K: TANGGAL AKHIR (WNA)
            12 => 16.0, // L: GAJI (WNA)
            13 => 18.0, // M: CUTI
            14 => 16.0, // N: AKOMODASI
            15 => 18.0, // O: FASILITAS
            16 => 16.0, // P: NAMA BANK (WNA)
            17 => 20.0, // Q: NOMER REKENING (WNA)
            18 => 22.0, // R: TANGGAL MASUK BEKERJA
            19 => 24.0, // S: TANGGAL BERHENTI BEKERJA
            20 => 24.0, // T: MPP
            21 => 22.0, // U: JABATAN
            22 => 20.0, // V: CABANG PENGGAJIAN
            23 => 18.0, // W: LOKASI KERJA
            24 => 14.0, // X: UNIT
            25 => 14.0, // Y: BLACK LIST
            26 => 28.0, // Z: EMAIL (OPSIONAL)
            27 => 22.0, // AA: ROLE (OPSIONAL)
        ];

        if ($includeErrorColumn) {
            $widths[28] = 54.0; // AB: KETERANGAN ERROR
        }

        return $widths;
    }
}
