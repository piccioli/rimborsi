<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['chiave', 'valore'])]
class Impostazione extends Model
{
    protected $table = 'impostazioni';

    public static function get(string $chiave, ?string $default = null): ?string
    {
        return static::query()->where('chiave', $chiave)->value('valore') ?? $default;
    }

    public static function set(string $chiave, string $valore): void
    {
        static::query()->updateOrCreate(['chiave' => $chiave], ['valore' => $valore]);
    }

    public static function tariffaKm(): float
    {
        return (float) static::get('tariffa_km', (string) config('rimborsi.tariffa_km_default'));
    }
}
