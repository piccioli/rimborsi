<?php

namespace App\Models;

use App\Enums\CategoriaSpesa;
use App\Enums\OrigineSpesa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'rimborso_id', 'categoria', 'origine', 'descrizione', 'data', 'importo',
    'tipo_documento', 'localita_partenza', 'localita_arrivo', 'veicolo_id',
    'km', 'giustificativo_path', 'affidabilita',
])]
class VoceSpesa extends Model
{
    use HasFactory;

    protected $table = 'voci_spesa';

    protected function casts(): array
    {
        return [
            'categoria' => CategoriaSpesa::class,
            'origine' => OrigineSpesa::class,
            'data' => 'date',
            'importo' => 'decimal:2',
        ];
    }

    public function rimborso(): BelongsTo
    {
        return $this->belongsTo(Rimborso::class);
    }

    public function veicolo(): BelongsTo
    {
        return $this->belongsTo(Veicolo::class);
    }
}
