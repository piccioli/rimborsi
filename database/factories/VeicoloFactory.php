<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Veicolo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Veicolo>
 */
class VeicoloFactory extends Factory
{
    protected $model = Veicolo::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'targa' => strtoupper(fake()->bothify('??###??')),
            'modello' => fake()->randomElement(['Fiat Panda', 'Fiat Panda 4x4', 'Dacia Duster', 'Toyota Yaris', 'Subaru Forester']),
            'alimentazione' => fake()->randomElement(['benzina', 'diesel', 'ibrido', 'elettrico']),
        ];
    }
}
