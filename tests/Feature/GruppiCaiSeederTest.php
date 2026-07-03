<?php

namespace Tests\Feature;

use App\Enums\TipoGruppo;
use App\Models\Gruppo;
use Database\Seeders\GruppiCaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GruppiCaiSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_run_in_production_unlike_the_demo_seeder(): void
    {
        app()->instance('env', 'production');

        (new GruppiCaiSeeder)->run();

        $this->assertGreaterThan(0, Gruppo::where('tipo', TipoGruppo::Sezione)->count());
    }

    public function test_seeds_sezioni_sottosezioni_gr_e_organi_tecnici(): void
    {
        (new GruppiCaiSeeder)->run();

        $this->assertSame(528, Gruppo::where('tipo', TipoGruppo::Sezione)->count());
        $this->assertSame(308, Gruppo::where('tipo', TipoGruppo::SottoSezione)->count());
        $this->assertSame(21, Gruppo::where('tipo', TipoGruppo::GruppoRegionale)->count());
        $this->assertSame(19, Gruppo::where('tipo', TipoGruppo::OrganoTecnicoCentrale)->count());
    }

    public function test_excludes_test_rows_present_in_the_source_file(): void
    {
        (new GruppiCaiSeeder)->run();

        $this->assertDatabaseMissing('gruppi', ['codice_cai' => '9299999']);
        $this->assertDatabaseMissing('gruppi', ['codice_cai' => '9199999']);
        $this->assertDatabaseMissing('gruppi', ['codice_cai' => '9199998']);
    }

    public function test_links_a_sezione_to_its_gruppo_regionale(): void
    {
        (new GruppiCaiSeeder)->run();

        $regionale = Gruppo::where('nome', 'CAI GR Abruzzo')->firstOrFail();
        $sezione = Gruppo::where('codice_cai', '9234026')->firstOrFail();

        $this->assertSame('SEZ. ARSITA', $sezione->nome);
        $this->assertSame($regionale->id, $sezione->gruppo_padre_id);
    }

    public function test_links_a_sottosezione_to_its_sezione_padre(): void
    {
        (new GruppiCaiSeeder)->run();

        $sezione = Gruppo::where('codice_cai', '9200001')->firstOrFail();
        $sottosezione = Gruppo::where('codice_cai', '9101002')->firstOrFail();

        $this->assertSame('SEZ. C.A.A.I.', $sezione->nome);
        $this->assertSame('GRUPPO CENTRALE C.A.A.I.', $sottosezione->nome);
        $this->assertSame($sezione->id, $sottosezione->gruppo_padre_id);
    }

    public function test_organi_tecnici_centrali_have_no_parent(): void
    {
        (new GruppiCaiSeeder)->run();

        $sosec = Gruppo::where('nome', 'SOSEC')->firstOrFail();

        $this->assertSame(TipoGruppo::OrganoTecnicoCentrale, $sosec->tipo);
        $this->assertNull($sosec->gruppo_padre_id);
    }

    public function test_is_idempotent(): void
    {
        (new GruppiCaiSeeder)->run();
        $countAfterFirstRun = Gruppo::count();

        (new GruppiCaiSeeder)->run();

        $this->assertSame($countAfterFirstRun, Gruppo::count());
    }
}
