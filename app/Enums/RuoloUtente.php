<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum RuoloUtente: string implements HasLabel
{
    case Utente = 'utente';
    case Responsabile = 'responsabile';
    case Tesoriere = 'tesoriere';
    case Admin = 'admin';

    public function getLabel(): string
    {
        return match ($this) {
            self::Utente => 'Utente',
            self::Responsabile => 'Responsabile',
            self::Tesoriere => 'Tesoriere',
            self::Admin => 'Admin',
        };
    }
}
