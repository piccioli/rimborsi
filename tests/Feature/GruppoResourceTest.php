<?php

namespace Tests\Feature;

use App\Enums\TipoGruppo;
use App\Filament\Resources\GruppoResource\Pages\ManageGruppos;
use App\Models\Gruppo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GruppoResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_the_gruppi_resource(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/gruppi')
            ->assertSuccessful();
    }

    public function test_non_admin_cannot_access_the_gruppi_resource(): void
    {
        $utente = User::factory()->utente()->create();

        $this->actingAs($utente)
            ->get('/admin/gruppi')
            ->assertForbidden();
    }

    public function test_admin_can_create_a_gruppo(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(ManageGruppos::class)
            ->callAction('create', data: ['nome' => 'Gruppo Nuovo', 'tipo' => TipoGruppo::Sezione->value]);

        $this->assertDatabaseHas('gruppi', ['nome' => 'Gruppo Nuovo', 'tipo' => TipoGruppo::Sezione->value]);
    }

    public function test_admin_can_assign_a_parent_gruppo(): void
    {
        $admin = User::factory()->admin()->create();
        $regionale = Gruppo::factory()->create(['tipo' => TipoGruppo::GruppoRegionale]);

        Livewire::actingAs($admin)
            ->test(ManageGruppos::class)
            ->callAction('create', data: [
                'nome' => 'Sezione Figlia',
                'tipo' => TipoGruppo::Sezione->value,
                'gruppo_padre_id' => $regionale->id,
            ]);

        $this->assertDatabaseHas('gruppi', ['nome' => 'Sezione Figlia', 'gruppo_padre_id' => $regionale->id]);
    }

    public function test_admin_can_rename_a_gruppo(): void
    {
        $admin = User::factory()->admin()->create();
        $gruppo = Gruppo::factory()->create(['nome' => 'Vecchio Nome']);

        Livewire::actingAs($admin)
            ->test(ManageGruppos::class)
            ->callTableAction('edit', $gruppo, data: ['nome' => 'Nuovo Nome']);

        $this->assertDatabaseHas('gruppi', ['id' => $gruppo->id, 'nome' => 'Nuovo Nome']);
    }

    public function test_admin_sees_existing_gruppi_listed(): void
    {
        $admin = User::factory()->admin()->create();
        Gruppo::factory()->create(['nome' => 'CAI Sezione Test']);

        Livewire::actingAs($admin)
            ->test(ManageGruppos::class)
            ->assertCanSeeTableRecords(Gruppo::all());
    }
}
