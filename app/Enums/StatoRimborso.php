<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum StatoRimborso: string implements HasLabel
{
    case InLavorazione = 'in_lavorazione';
    case Inviata = 'inviata';
    case Approvata = 'approvata';
    case Chiusa = 'chiusa';
    case Approfondimenti = 'approfondimenti';

    public function getLabel(): string
    {
        return match ($this) {
            self::InLavorazione => 'In lavorazione',
            self::Inviata => 'Inviata',
            self::Approvata => 'Approvata',
            self::Chiusa => 'Chiusa',
            self::Approfondimenti => 'Approfondimenti',
        };
    }
}
