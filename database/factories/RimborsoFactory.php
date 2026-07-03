<?php

namespace Database\Factories;

use App\Enums\StatoRimborso;
use App\Models\Rimborso;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rimborso>
 */
class RimborsoFactory extends Factory
{
    protected $model = Rimborso::class;

    public function definition(): array
    {
        $partenza = fake()->dateTimeBetween('-2 months', '-1 month');
        $rientro = (clone $partenza)->modify('+'.fake()->numberBetween(1, 4).' days');

        return [
            'riferimento' => Rimborso::prossimoRiferimento(),
            'motivo' => fake()->randomElement([
                'Esercitazione tecnica di soccorso',
                'Intervento di ricerca disperso',
                'Corso di formazione regionale',
                'Riunione di coordinamento provinciale',
            ]),
            'stato' => StatoRimborso::InLavorazione,
            'user_id' => User::factory(),
            'localita' => fake()->city(),
            'data_partenza' => $partenza,
            'data_rientro' => $rientro,
        ];
    }

    public function inviata(): static
    {
        return $this->state(fn (array $attributes) => ['stato' => StatoRimborso::Inviata]);
    }

    public function approvata(): static
    {
        return $this->state(fn (array $attributes) => [
            'stato' => StatoRimborso::Approvata,
            'protocollo_numero_pratica' => fake()->numerify('PRAT-####'),
            'protocollo_so' => fake()->numerify('SO-####'),
            'protocollo_sosec' => fake()->numerify('SOSEC-####'),
            'protocollo_delibera_cc' => fake()->numerify('DEL-CC-####'),
        ]);
    }

    public function chiusa(): static
    {
        return $this->state(fn (array $attributes) => [
            'stato' => StatoRimborso::Chiusa,
            'protocollo_numero_pratica' => fake()->numerify('PRAT-####'),
            'protocollo_so' => fake()->numerify('SO-####'),
            'protocollo_sosec' => fake()->numerify('SOSEC-####'),
            'protocollo_delibera_cc' => fake()->numerify('DEL-CC-####'),
            'distinta_bancaria_path' => 'distinte-bancarie/demo-distinta.pdf',
        ]);
    }

    public function approfondimenti(): static
    {
        return $this->state(fn (array $attributes) => [
            'stato' => StatoRimborso::Approfondimenti,
            'motivazione_approfondimenti' => 'Mancano i giustificativi per le spese di vitto: si prega di allegarli.',
        ]);
    }
}
