<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\RuoloUtente;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'nome', 'cognome', 'email', 'password', 'role', 'gruppo_id',
    'indirizzo', 'cap', 'citta', 'codice_fiscale', 'telefono',
    'istituto_bancario', 'iban', 'active',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role === RuoloUtente::Admin;
    }

    public function getFilamentName(): string
    {
        return trim("{$this->nome} {$this->cognome}");
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => RuoloUtente::class,
            'active' => 'boolean',
        ];
    }

    public function gruppo(): BelongsTo
    {
        return $this->belongsTo(Gruppo::class);
    }

    public function veicoli(): HasMany
    {
        return $this->hasMany(Veicolo::class);
    }

    public function rimborsi(): HasMany
    {
        return $this->hasMany(Rimborso::class);
    }
}
