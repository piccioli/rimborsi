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
            'email' => 'a@ms.it',
        ]);

        $tesoriere = User::factory()->tesoriere()->create([
            'nome' => 'Tommaso',
            'cognome' => 'Tesoriere',
            'email' => 't@cai.it',
        ]);

        $gruppi = [
            'Gruppo Como' => 'u@caicomo.it',
            'Gruppo Lecco' => 'u@cailecco.it',
            'Gruppo Pisa' => 'u@caipisa.it',
        ];

        $primoGruppo = true;

        foreach ($gruppi as $nomeGruppo => $emailUtente) {
            $gruppo = Gruppo::factory()->create(['nome' => $nomeGruppo]);

            if ($primoGruppo) {
                $responsabile = User::factory()->responsabile()->create([
                    'gruppo_id' => $gruppo->id,
                    'email' => 'r@cai.it',
                ]);
                $primoGruppo = false;
            }

            $utente = User::factory()->utente()->create([
                'gruppo_id' => $gruppo->id,
                'email' => $emailUtente,
            ]);

            Veicolo::factory()->for($utente)->create();

            $statiDaCreare = [
                StatoRimborso::InLavorazione,
                StatoRimborso::Inviata,
                StatoRimborso::Approvata,
                StatoRimborso::Chiusa,
                StatoRimborso::Approfondimenti,
            ];

            foreach ($statiDaCreare as $stato) {
                $rimborso = Rimborso::factory()
                    ->state(['stato' => $stato->value])
                    ->when($stato === StatoRimborso::Inviata, fn ($factory) => $factory->inviata())
                    ->when($stato === StatoRimborso::Approvata, fn ($factory) => $factory->approvata())
                    ->when($stato === StatoRimborso::Chiusa, fn ($factory) => $factory->chiusa())
                    ->when($stato === StatoRimborso::Approfondimenti, fn ($factory) => $factory->approfondimenti())
                    ->for($utente)
                    ->create(['gruppo_id' => $gruppo->id]);

                VoceSpesa::factory()->for($rimborso)->daAi()->create();
                VoceSpesa::factory()->for($rimborso)->vitto()->create();

                if ($stato === StatoRimborso::Chiusa) {
                    $veicolo = $utente->veicoli()->first();
                    VoceSpesa::factory()->for($rimborso)->km()->create(['veicolo_id' => $veicolo?->id]);
                }
            }
        }
    }
}
