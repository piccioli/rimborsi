<?php

namespace Database\Factories;

use App\Models\Gruppo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Gruppo>
 */
class GruppoFactory extends Factory
{
    protected $model = Gruppo::class;

    public function definition(): array
    {
        return [
            'nome' => 'Gruppo '.fake()->unique()->city(),
        ];
    }
}
