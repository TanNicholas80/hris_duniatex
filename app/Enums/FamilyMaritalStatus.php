<?php

declare(strict_types=1);

namespace App\Enums;

enum FamilyMaritalStatus: string
{
    case Menikah = 'M';
    case BelumMenikah = 'BM';

    public function label(): string
    {
        return match ($this) {
            self::Menikah => 'Menikah (M)',
            self::BelumMenikah => 'Belum Menikah (BM)',
        };
    }
}
