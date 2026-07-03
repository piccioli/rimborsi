<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Alimentazione: string implements HasLabel
{
    case Benzina = 'benzina';
    case Diesel = 'diesel';
    case Gpl = 'gpl';
    case Metano = 'metano';
    case Ibrido = 'ibrido';
    case Elettrico = 'elettrico';

    public function getLabel(): string
    {
        return match ($this) {
            self::Benzina => 'Benzina',
            self::Diesel => 'Diesel',
            self::Gpl => 'GPL',
            self::Metano => 'Metano',
            self::Ibrido => 'Ibrido',
            self::Elettrico => 'Elettrico',
        };
    }
}
