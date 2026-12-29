<?php

declare(strict_types=1);

namespace App\Enums;

enum ProfileSection: string
{
    case Identity = 'identity';
    case Family = 'family';
    case Education = 'education';
    case Work = 'work';
    case Organizations = 'organizations';
    case Additional = 'additional';
    case Contract = 'contract';
    case Payroll = 'payroll';
    case Employment = 'employment';

    public function label(): string
    {
        return match ($this) {
            self::Identity => '1. Identitas Diri',
            self::Family => '2. Susunan Keluarga',
            self::Education => '3. Pendidikan & Ketrampilan',
            self::Work => '4. Riwayat Pekerjaan',
            self::Organizations => '5. Kegiatan Lain',
            self::Additional => '6. Keterangan Lain',
            self::Contract => '7. Kontrak Kerja',
            self::Payroll => 'Penggajian (Kontrak Kerja)',
            self::Employment => '8. Status Karyawan',
        };
    }
}
