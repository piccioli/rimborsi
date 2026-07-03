<?php

namespace App\Models;

use App\Enums\StatoRimborso;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'riferimento', 'motivo', 'stato', 'user_id', 'gruppo_id', 'localita',
    'data_partenza', 'data_rientro', 'motivazione_approfondimenti',
    'protocollo_numero_pratica', 'protocollo_so', 'protocollo_sosec',
    'protocollo_delibera_cc', 'distinta_bancaria_path',
])]
class Rimborso extends Model
{
    use HasFactory;

    protected $table = 'rimborsi';

    protected function casts(): array
    {
        return [
            'stato' => StatoRimborso::class,
            'data_partenza' => 'datetime',
            'data_rientro' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gruppo(): BelongsTo
    {
        return $this->belongsTo(Gruppo::class);
    }

    public function vociSpesa(): HasMany
    {
        return $this->hasMany(VoceSpesa::class);
    }

    public static function prossimoRiferimento(): string
    {
        $anno = now()->format('Y');
        $ultimoProgressivo = static::query()
            ->where('riferimento', 'like', "RIM-{$anno}-%")
            ->count();

        return sprintf('RIM-%s-%03d', $anno, $ultimoProgressivo + 1);
    }

    /**
     * Un rimborso è modificabile dal proprietario (aggiunta/rimozione voci,
     * modifica dati di viaggio, invio) solo negli stati "in_lavorazione" e
     * "approfondimenti" — le uniche due condizioni non ancora inviate/chiuse.
     */
    public function modificabile(): bool
    {
        return in_array($this->stato, [StatoRimborso::InLavorazione, StatoRimborso::Approfondimenti], true);
    }
}
