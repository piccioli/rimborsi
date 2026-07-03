<?php

namespace App\Models;

use App\Enums\Alimentazione;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['targa', 'modello', 'alimentazione'])]
class Veicolo extends Model
{
    use HasFactory;

    protected $table = 'veicoli';

    protected function casts(): array
    {
        return [
            'alimentazione' => Alimentazione::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
