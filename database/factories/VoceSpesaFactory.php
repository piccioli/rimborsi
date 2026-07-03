<?php

namespace Database\Factories;

use App\Enums\CategoriaSpesa;
use App\Enums\OrigineSpesa;
use App\Models\Rimborso;
use App\Models\VoceSpesa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VoceSpesa>
 */
class VoceSpesaFactory extends Factory
{
    protected $model = VoceSpesa::class;

    public function definition(): array
    {
        return [
            'rimborso_id' => Rimborso::factory(),
            'categoria' => CategoriaSpesa::Viaggio,
            'origine' => OrigineSpesa::Manuale,
            'descrizione' => 'Biglietto treno andata/ritorno',
            'data' => fake()->dateTimeBetween('-2 months', '-1 month'),
            'importo' => fake()->randomFloat(2, 10, 150),
        ];
    }

    public function vitto(): static
    {
        return $this->state(fn (array $attributes) => [
            'categoria' => CategoriaSpesa::Vitto,
            'descrizione' => 'Pranzo di lavoro',
            'importo' => fake()->randomFloat(2, 8, 40),
        ]);
    }

    public function alloggio(): static
    {
        return $this->state(fn (array $attributes) => [
            'categoria' => CategoriaSpesa::Alloggio,
            'descrizione' => 'Pernottamento in hotel',
            'importo' => fake()->randomFloat(2, 40, 120),
        ]);
    }

    public function attrezzatura(): static
    {
        return $this->state(fn (array $attributes) => [
            'categoria' => CategoriaSpesa::Attrezzatura,
            'descrizione' => 'Materiale tecnico di soccorso',
            'importo' => fake()->randomFloat(2, 15, 200),
        ]);
    }

    public function daAi(): static
    {
        return $this->state(fn (array $attributes) => [
            'origine' => OrigineSpesa::Ai,
            'affidabilita' => fake()->numberBetween(60, 100),
        ]);
    }

    public function km(): static
    {
        $km = fake()->numberBetween(10, 200);

        return $this->state(fn (array $attributes) => [
            'categoria' => CategoriaSpesa::Viaggio,
            'origine' => OrigineSpesa::Km,
            'descrizione' => 'Rimborso chilometrico',
            'km' => $km,
            'importo' => round($km * config('rimborsi.tariffa_km_default'), 2),
            'localita_partenza' => fake()->city(),
            'localita_arrivo' => fake()->city(),
        ]);
    }
}
