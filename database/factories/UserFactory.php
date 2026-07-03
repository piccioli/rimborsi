<?php

namespace Database\Factories;

use App\Enums\RuoloUtente;
use App\Models\Gruppo;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => fake()->firstName(),
            'cognome' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => RuoloUtente::Utente,
            'gruppo_id' => Gruppo::factory(),
            'indirizzo' => fake()->streetAddress(),
            'cap' => fake()->postcode(),
            'citta' => fake()->city(),
            'codice_fiscale' => strtoupper(fake()->bothify('??????##?##?###?')),
            'telefono' => fake()->phoneNumber(),
            'istituto_bancario' => fake()->company().' Banca',
            'iban' => 'IT'.fake()->numerify('##').fake()->bothify('?###?###########'),
            'active' => true,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function utente(): static
    {
        return $this->state(fn (array $attributes) => ['role' => RuoloUtente::Utente]);
    }

    public function responsabile(): static
    {
        return $this->state(fn (array $attributes) => ['role' => RuoloUtente::Responsabile]);
    }

    public function tesoriere(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => RuoloUtente::Tesoriere,
            'gruppo_id' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => RuoloUtente::Admin,
            'gruppo_id' => null,
        ]);
    }
}
