<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CategoriaSpesa: string implements HasLabel
{
    case Viaggio = 'viaggio';
    case Vitto = 'vitto';
    case Alloggio = 'alloggio';
    case Attrezzatura = 'attrezzatura';

    public function getLabel(): string
    {
        return match ($this) {
            self::Viaggio => 'Viaggio',
            self::Vitto => 'Vitto',
            self::Alloggio => 'Alloggio',
            self::Attrezzatura => 'Attrezzatura',
        };
    }
}
