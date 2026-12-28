<?php

declare(strict_types=1);

namespace App\Enums;

enum LanguageType: string
{
    case Daerah = 'daerah';
    case Asing = 'asing';

    public function label(): string
    {
        return match ($this) {
            self::Daerah => 'Bahasa Daerah',
            self::Asing => 'Bahasa Asing',
        };
    }
}
