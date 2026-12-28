<?php

declare(strict_types=1);

namespace App\Enums;

enum EducationLevel: string
{
    case Sd = 'SD';
    case Smp = 'SMP';
    case Slta = 'SLTA';
    case Akademi = 'AKADEMI';
    case Universitas = 'UNIVERSITAS';
    case PascaSarjana = 'PASCA SARJANA';

    public function label(): string
    {
        return $this->value;
    }
}
