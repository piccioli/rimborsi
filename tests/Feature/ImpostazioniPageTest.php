<?php

namespace Tests\Feature;

use App\Filament\Pages\Impostazioni;
use App\Models\Impostazione;
use App\Models\User;
use App\Models\VoceSpesa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ImpostazioniPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_the_impostazioni_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/impostazioni')
            ->assertSuccessful();
    }

    public function test_non_admin_cannot_access_the_impostazioni_page(): void
    {
        $utente = User::factory()->utente()->create();

        $this->actingAs($utente)
            ->get('/admin/impostazioni')
            ->assertForbidden();
    }

    public function test_form_defaults_to_the_config_tariffa_km_when_not_yet_configured(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(Impostazioni::class)
            ->assertFormSet(['tariffa_km' => config('rimborsi.tariffa_km_default')]);
    }

    public function test_admin_can_update_the_tariffa_km(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(Impostazioni::class)
            ->fillForm(['tariffa_km' => 0.55])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(0.55, Impostazione::tariffaKm());
    }

    public function test_updating_the_tariffa_km_does_not_recalculate_already_created_voci_di_spesa(): void
    {
        $admin = User::factory()->admin()->create();

        $vocePreesistente = VoceSpesa::factory()->km()->create([
            'km' => 100,
            'importo' => 42.00,
        ]);

        Livewire::actingAs($admin)
            ->test(Impostazioni::class)
            ->fillForm(['tariffa_km' => 0.99])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('42.00', $vocePreesistente->fresh()->importo);
    }
}
