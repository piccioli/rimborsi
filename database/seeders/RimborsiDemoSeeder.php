<?php

namespace Database\Seeders;

use App\Enums\StatoRimborso;
use App\Models\Gruppo;
use App\Models\Rimborso;
use App\Models\User;
use App\Models\Veicolo;
use App\Models\VoceSpesa;
use Illuminate\Database\Seeder;
use RuntimeException;

class RimborsiDemoSeeder extends Seeder
{
    /**
     * Popola l'ambiente con dati fittizi realistici (gruppi, utenti, veicoli, rimborsi).
     *
     * Eseguibile solo in ambienti non-prod: usato per test manuali/end-to-end,
     * non deve mai girare contro un database di produzione.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('RimborsiDemoSeeder non puo essere eseguito in ambiente production.');
        }

        $admin = User::factory()->admin()->create([
            'nome' => 'Anna',
            'cognome' => 'Admin',
            'email' => 'admin@montagnaservizi.it',
        ]);

        $tesoriere = User::factory()->tesoriere()->create([
            'nome' => 'Tommaso',
            'cognome' => 'Tesoriere',
            'email' => 'tesoriere@montagnaservizi.it',
        ]);

        foreach (['Gruppo Como', 'Gruppo Lecco', 'Gruppo Sondrio'] as $nomeGruppo) {
            $gruppo = Gruppo::factory()->create(['nome' => $nomeGruppo]);

            $responsabile = User::factory()->responsabile()->create([
                'gruppo_id' => $gruppo->id,
                'email' => 'responsabile.'.str($nomeGruppo)->slug().'@montagnaservizi.it',
            ]);

            $utenti = User::factory()
                ->utente()
                ->count(3)
                ->sequence(fn ($sequence) => [
                    'gruppo_id' => $gruppo->id,
                    'email' => 'utente'.($sequence->index + 1).'.'.str($nomeGruppo)->slug().'@montagnaservizi.it',
                ])
                ->create();

            foreach ($utenti as $utente) {
                Veicolo::factory()->for($utente)->create();
            }

            $statiDaCreare = [
                StatoRimborso::InLavorazione,
                StatoRimborso::Inviata,
                StatoRimborso::Approvata,
                StatoRimborso::Chiusa,
                StatoRimborso::Approfondimenti,
            ];

            foreach ($statiDaCreare as $index => $stato) {
                $proprietario = $utenti[$index % $utenti->count()];

                $rimborso = Rimborso::factory()
                    ->state(['stato' => $stato->value])
                    ->when($stato === StatoRimborso::Inviata, fn ($factory) => $factory->inviata())
                    ->when($stato === StatoRimborso::Approvata, fn ($factory) => $factory->approvata())
                    ->when($stato === StatoRimborso::Chiusa, fn ($factory) => $factory->chiusa())
                    ->when($stato === StatoRimborso::Approfondimenti, fn ($factory) => $factory->approfondimenti())
                    ->for($proprietario)
                    ->create(['gruppo_id' => $gruppo->id]);

                VoceSpesa::factory()->for($rimborso)->daAi()->create();
                VoceSpesa::factory()->for($rimborso)->vitto()->create();

                if ($stato === StatoRimborso::Chiusa) {
                    $veicolo = $proprietario->veicoli()->first();
                    VoceSpesa::factory()->for($rimborso)->km()->create(['veicolo_id' => $veicolo?->id]);
                }
            }
        }
    }
}
