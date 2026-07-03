<?php

namespace Database\Factories;

use App\Enums\TipoGruppo;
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
            'tipo' => TipoGruppo::Sezione,
            'codice_cai' => null,
            'regione' => null,
            'provincia' => null,
            'gruppo_padre_id' => null,
        ];
    }
}
