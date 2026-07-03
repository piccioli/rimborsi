<?php

namespace Tests\Feature;

use App\Enums\RuoloUtente;
use App\Enums\StatoRimborso;
use App\Models\Gruppo;
use App\Models\Rimborso;
use App\Models\User;
use App\Models\Veicolo;
use Database\Seeders\RimborsiDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class RimborsiDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_refuses_to_run_in_production(): void
    {
        app()->instance('env', 'production');

        $this->expectException(RuntimeException::class);

        (new RimborsiDemoSeeder)->run();
    }

    public function test_seeds_gruppi_utenti_veicoli_e_rimborsi_in_ogni_stato(): void
    {
        (new RimborsiDemoSeeder)->run();

        $this->assertGreaterThan(0, Gruppo::count());
        $this->assertGreaterThan(0, Veicolo::count());

        foreach (RuoloUtente::cases() as $ruolo) {
            $this->assertTrue(
                User::where('role', $ruolo)->exists(),
                "Nessun utente creato con ruolo {$ruolo->value}"
            );
        }

        foreach (StatoRimborso::cases() as $stato) {
            $rimborso = Rimborso::where('stato', $stato)->first();

            $this->assertNotNull($rimborso, "Nessun rimborso creato con stato {$stato->value}");
            $this->assertGreaterThan(0, $rimborso->vociSpesa()->count());
        }
    }

    public function test_seeds_a_responsabile_and_a_tesoriere_for_a_selection_of_real_cai_gruppi(): void
    {
        (new RimborsiDemoSeeder)->run();

        $milano = Gruppo::where('codice_cai', '9216003')->firstOrFail();
        $cassaDiRisparmio = Gruppo::where('codice_cai', '9116067')->firstOrFail();

        $this->assertSame($milano->id, $cassaDiRisparmio->gruppo_padre_id);

        foreach (['caimilano', 'caitorino', 'caicassadirisparmio', 'caigrtoscana', 'caisosec'] as $slug) {
            $responsabile = User::where('email', "r@{$slug}.it")->firstOrFail();
            $tesoriere = User::where('email', "t@{$slug}.it")->firstOrFail();

            $this->assertSame(RuoloUtente::Responsabile, $responsabile->role);
            $this->assertSame(RuoloUtente::Tesoriere, $tesoriere->role);
            $this->assertNotNull($responsabile->gruppo_id);
            $this->assertSame($responsabile->gruppo_id, $tesoriere->gruppo_id);
        }
    }
}
