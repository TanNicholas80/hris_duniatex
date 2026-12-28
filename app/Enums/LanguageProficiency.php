<?php

declare(strict_types=1);

namespace App\Enums;

enum LanguageProficiency: string
{
    case Aktif = 'aktif';
    case Pasif = 'pasif';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Pasif => 'Pasif',
        };
    }
}
