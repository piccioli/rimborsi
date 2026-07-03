<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum OrigineSpesa: string implements HasLabel
{
    case Ai = 'ai';
    case Manuale = 'manuale';
    case Km = 'km';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ai => 'Da AI',
            self::Manuale => 'Manuale',
            self::Km => 'Chilometrico',
        };
    }
}
