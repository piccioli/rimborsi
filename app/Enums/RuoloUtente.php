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

    /**
     * Nome della route della Home di questo ruolo dopo il login (US-009).
     * Il ruolo Admin non ha una route nominata: usa il back-office Filament
     * su /admin, gestito a parte da App\Support\HomeRedirect.
     */
    public function homeRouteName(): ?string
    {
        return match ($this) {
            self::Utente => 'rimborsi.index',
            self::Responsabile => 'approvazioni.index',
            self::Tesoriere => 'pagamenti.index',
            self::Admin => null,
        };
    }
}
