<?php

declare(strict_types=1);

namespace App\Enums;

enum FamilyGroup: string
{
    case Asal = 'asal';
    case Inti = 'inti';

    public function label(): string
    {
        return match ($this) {
            self::Asal => 'Keluarga Asal',
            self::Inti => 'Keluarga Inti',
        };
    }
}
