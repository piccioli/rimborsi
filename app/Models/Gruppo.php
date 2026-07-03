<?php

namespace App\Models;

use App\Enums\TipoGruppo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome', 'tipo', 'codice_cai', 'regione', 'provincia', 'gruppo_padre_id'])]
class Gruppo extends Model
{
    use HasFactory;

    protected $table = 'gruppi';

    protected function casts(): array
    {
        return [
            'tipo' => TipoGruppo::class,
        ];
    }

    public function utenti(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function rimborsi(): HasMany
    {
        return $this->hasMany(Rimborso::class);
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(Gruppo::class, 'gruppo_padre_id');
    }

    public function figli(): HasMany
    {
        return $this->hasMany(Gruppo::class, 'gruppo_padre_id');
    }
}
