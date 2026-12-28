<?php

declare(strict_types=1);

namespace App\Enums;

enum FamilyRelation: string
{
    case Ayah = 'ayah';
    case Ibu = 'ibu';
    case Saudara = 'saudara';
    case Pasangan = 'pasangan';
    case Anak = 'anak';

    public function label(): string
    {
        return match ($this) {
            self::Ayah => 'Ayah',
            self::Ibu => 'Ibu',
            self::Saudara => 'Saudara',
            self::Pasangan => 'Istri / Suami',
            self::Anak => 'Anak',
        };
    }
}
