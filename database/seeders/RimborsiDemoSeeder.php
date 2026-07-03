<?php

namespace Database\Seeders;

use App\Enums\StatoRimborso;
use App\Enums\TipoGruppo;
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

        $this->call(GruppiCaiSeeder::class);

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

        $this->seedUtentiGruppiCaiReali();
    }

    /**
     * Attiva Responsabile, Tesoriere e due Utenti (u1/u2) di test su una selezione di gruppi
     * CAI reali (importati da GruppiCaiSeeder): due Sezioni, una Sottosezione (figlia di una
     * delle due Sezioni), un Gruppo Regionale, un Organo Tecnico Centrale — per verificare
     * manualmente il funzionamento dell'app sulla gerarchia reale.
     *
     * Il primo Utente (u1) di ciascun gruppo possiede anche un veicolo e un rimborso per
     * ciascuno stato del workflow (in_lavorazione/inviata/approvata/chiusa/approfondimenti),
     * per testare il flusso completo di un rimborso — prima questo dato viveva su 3 gruppi
     * fittizi separati (Como/Lecco/Pisa, ora rimossi), spostato qui per testare lo stesso
     * flusso direttamente sulla gerarchia CAI reale.
     */
    private function seedUtentiGruppiCaiReali(): void
    {
        $gruppiTarget = [
            // SEZ. MILANO
            ['codiceCai' => '9216003', 'slug' => 'caimilano'],
            // SEZ. TORINO
            ['codiceCai' => '9212001', 'slug' => 'caitorino'],
            // S.SEZ. CASSA DI RISPARMIO, sottosezione di SEZ. MILANO (codice sezione 9216003)
            ['codiceCai' => '9116067', 'slug' => 'caicassadirisparmio'],
            // CAI GR Toscana
            ['nome' => 'CAI GR Toscana', 'tipo' => TipoGruppo::GruppoRegionale, 'slug' => 'caigrtoscana'],
            // SOSEC (Organo Tecnico Centrale)
            ['nome' => 'SOSEC', 'tipo' => TipoGruppo::OrganoTecnicoCentrale, 'slug' => 'caisosec'],
        ];

        $statiDaCreare = [
            StatoRimborso::InLavorazione,
            StatoRimborso::Inviata,
            StatoRimborso::Approvata,
            StatoRimborso::Chiusa,
            StatoRimborso::Approfondimenti,
        ];

        foreach ($gruppiTarget as $target) {
            $gruppo = isset($target['codiceCai'])
                ? Gruppo::where('codice_cai', $target['codiceCai'])->firstOrFail()
                : Gruppo::where('nome', $target['nome'])->where('tipo', $target['tipo'])->firstOrFail();

            User::factory()->responsabile()->create([
                'gruppo_id' => $gruppo->id,
                'email' => "r@{$target['slug']}.it",
            ]);

            User::factory()->tesoriere()->create([
                'gruppo_id' => $gruppo->id,
                'email' => "t@{$target['slug']}.it",
            ]);

            $u1 = User::factory()->utente()->create([
                'gruppo_id' => $gruppo->id,
                'email' => "u1@{$target['slug']}.it",
            ]);

            User::factory()->utente()->create([
                'gruppo_id' => $gruppo->id,
                'email' => "u2@{$target['slug']}.it",
            ]);

            Veicolo::factory()->for($u1)->create();

            foreach ($statiDaCreare as $stato) {
                $rimborso = Rimborso::factory()
                    ->state(['stato' => $stato->value])
                    ->when($stato === StatoRimborso::Inviata, fn ($factory) => $factory->inviata())
                    ->when($stato === StatoRimborso::Approvata, fn ($factory) => $factory->approvata())
                    ->when($stato === StatoRimborso::Chiusa, fn ($factory) => $factory->chiusa())
                    ->when($stato === StatoRimborso::Approfondimenti, fn ($factory) => $factory->approfondimenti())
                    ->for($u1)
                    ->create(['gruppo_id' => $gruppo->id]);

                VoceSpesa::factory()->for($rimborso)->daAi()->create();
                VoceSpesa::factory()->for($rimborso)->vitto()->create();

                if ($stato === StatoRimborso::Chiusa) {
                    $veicolo = $u1->veicoli()->first();
                    VoceSpesa::factory()->for($rimborso)->km()->create(['veicolo_id' => $veicolo?->id]);
                }
            }
        }
    }
}
