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

    public function test_seeds_a_responsabile_tesoriere_e_due_utenti_per_ciascun_gruppo_cai_reale_selezionato(): void
    {
        (new RimborsiDemoSeeder)->run();

        $milano = Gruppo::where('codice_cai', '9216003')->firstOrFail();
        $cassaDiRisparmio = Gruppo::where('codice_cai', '9116067')->firstOrFail();

        $this->assertSame($milano->id, $cassaDiRisparmio->gruppo_padre_id);

        foreach (['caimilano', 'caitorino', 'caicassadirisparmio', 'caigrtoscana', 'caisosec'] as $slug) {
            $responsabile = User::where('email', "r@{$slug}.it")->firstOrFail();
            $tesoriere = User::where('email', "t@{$slug}.it")->firstOrFail();
            $u1 = User::where('email', "u1@{$slug}.it")->firstOrFail();
            $u2 = User::where('email', "u2@{$slug}.it")->firstOrFail();

            $this->assertSame(RuoloUtente::Responsabile, $responsabile->role);
            $this->assertSame(RuoloUtente::Tesoriere, $tesoriere->role);
            $this->assertSame(RuoloUtente::Utente, $u1->role);
            $this->assertSame(RuoloUtente::Utente, $u2->role);
            $this->assertNotNull($responsabile->gruppo_id);
            $this->assertSame($responsabile->gruppo_id, $tesoriere->gruppo_id);
            $this->assertSame($responsabile->gruppo_id, $u1->gruppo_id);
            $this->assertSame($responsabile->gruppo_id, $u2->gruppo_id);
            $this->assertGreaterThan(0, $u1->veicoli()->count());
        }
    }

    public function test_no_longer_seeds_the_fictional_como_lecco_pisa_gruppi(): void
    {
        (new RimborsiDemoSeeder)->run();

        $this->assertDatabaseMissing('gruppi', ['nome' => 'Gruppo Como']);
        $this->assertDatabaseMissing('gruppi', ['nome' => 'Gruppo Lecco']);
        $this->assertDatabaseMissing('gruppi', ['nome' => 'Gruppo Pisa']);
        $this->assertDatabaseMissing('users', ['email' => 'u@caicomo.it']);
        $this->assertDatabaseMissing('users', ['email' => 'u@cailecco.it']);
        $this->assertDatabaseMissing('users', ['email' => 'u@caipisa.it']);
        $this->assertDatabaseMissing('users', ['email' => 'r@cai.it']);
    }
}
