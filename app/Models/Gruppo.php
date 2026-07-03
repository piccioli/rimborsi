<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome'])]
class Gruppo extends Model
{
    use HasFactory;

    protected $table = 'gruppi';

    public function utenti(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function rimborsi(): HasMany
    {
        return $this->hasMany(Rimborso::class);
    }
}
