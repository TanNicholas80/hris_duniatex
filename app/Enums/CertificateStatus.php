<?php

declare(strict_types=1);

namespace App\Enums;

enum CertificateStatus: string
{
    case Berijazah = 'berijazah';
    case Tidak = 'tidak';

    public function label(): string
    {
        return match ($this) {
            self::Berijazah => 'Berijazah',
            self::Tidak => 'Tidak Berijazah',
        };
    }
}
