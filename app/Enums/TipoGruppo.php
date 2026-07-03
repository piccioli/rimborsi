<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TipoGruppo: string implements HasLabel
{
    case Sezione = 'sezione';
    case SottoSezione = 'sottosezione';
    case GruppoRegionale = 'gruppo_regionale';
    case OrganoTecnicoCentrale = 'organo_tecnico_centrale';

    public function getLabel(): string
    {
        return match ($this) {
            self::Sezione => 'Sezione',
            self::SottoSezione => 'Sottosezione',
            self::GruppoRegionale => 'Gruppo Regionale',
            self::OrganoTecnicoCentrale => 'Organo Tecnico Centrale',
        };
    }
}
