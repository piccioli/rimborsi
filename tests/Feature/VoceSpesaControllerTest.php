<?php

namespace Tests\Feature;

use App\Enums\CategoriaSpesa;
use App\Enums\OrigineSpesa;
use App\Enums\StatoRimborso;
use App\Models\Impostazione;
use App\Models\Rimborso;
use App\Models\User;
use App\Models\Veicolo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VoceSpesaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_see_the_mode_choice_screen(): void
    {
        $rimborso = Rimborso::factory()->for(User::factory())->create();

        $this->get(route('voci-spesa.scegli-modalita', $rimborso))->assertRedirect('/login');
    }

    public function test_owner_sees_the_three_options_on_a_modificabile_rimborso(): void
    {
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->create();

        $this->actingAs($user)->get(route('voci-spesa.scegli-modalita', $rimborso))
            ->assertSuccessful()
            ->assertSee('Da documento')
            ->assertSee('Manuale')
            ->assertSee('Chilometrico')
            ->assertSee(route('documenti.create', ['rimborso' => $rimborso->id]), false)
            ->assertSee(route('voci-spesa.manuale', $rimborso), false)
            ->assertSee(route('voci-spesa.km', $rimborso), false);
    }

    public function test_owner_sees_the_options_on_a_rimborso_in_approfondimenti(): void
    {
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->approfondimenti()->create();

        $this->actingAs($user)->get(route('voci-spesa.scegli-modalita', $rimborso))
            ->assertSuccessful();
    }

    public function test_another_user_cannot_see_the_mode_choice_screen(): void
    {
        $owner = User::factory()->create();
        $altroUtente = User::factory()->create();
        $rimborso = Rimborso::factory()->for($owner)->create();

        $this->actingAs($altroUtente)->get(route('voci-spesa.scegli-modalita', $rimborso))
            ->assertForbidden();
    }

    public function test_the_mode_choice_screen_is_not_available_on_a_non_modificabile_rimborso(): void
    {
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->inviata()->create();

        $this->actingAs($user)->get(route('voci-spesa.scegli-modalita', $rimborso))
            ->assertNotFound();
    }

    public function test_manuale_form_is_reachable_and_guarded_the_same_way(): void
    {
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->create();

        $this->actingAs($user)->get(route('voci-spesa.manuale', $rimborso))
            ->assertSuccessful()
            ->assertSee('Categoria')
            ->assertSee('Importo');

        $rimborso->update(['stato' => StatoRimborso::Approvata]);

        $this->actingAs($user)->get(route('voci-spesa.manuale', $rimborso))
            ->assertNotFound();
    }

    public function test_another_user_cannot_see_the_manuale_form(): void
    {
        $owner = User::factory()->create();
        $altroUtente = User::factory()->create();
        $rimborso = Rimborso::factory()->for($owner)->create();

        $this->actingAs($altroUtente)->get(route('voci-spesa.manuale', $rimborso))
            ->assertForbidden();
    }

    public function test_user_can_add_a_manual_expense_without_a_giustificativo(): void
    {
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->create();

        $response = $this->actingAs($user)->post(route('voci-spesa.manuale.store', $rimborso), [
            'categoria' => CategoriaSpesa::Vitto->value,
            'descrizione' => 'Pranzo di lavoro',
            'data' => $rimborso->data_rientro->toDateString(),
            'importo' => '15.50',
        ]);

        $response->assertRedirect(route('rimborsi.show', $rimborso));
        $response->assertSessionHas('status', 'Spesa aggiunta al rimborso');

        $this->assertDatabaseHas('voci_spesa', [
            'rimborso_id' => $rimborso->id,
            'categoria' => CategoriaSpesa::Vitto->value,
            'origine' => OrigineSpesa::Manuale->value,
            'descrizione' => 'Pranzo di lavoro',
            'importo' => 15.50,
            'giustificativo_path' => null,
        ]);
    }

    public function test_user_can_add_a_manual_expense_with_a_giustificativo(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->create();

        $file = UploadedFile::fake()->image('scontrino.jpg');

        $this->actingAs($user)->post(route('voci-spesa.manuale.store', $rimborso), [
            'categoria' => CategoriaSpesa::Attrezzatura->value,
            'descrizione' => 'Materiale',
            'data' => $rimborso->data_rientro->toDateString(),
            'importo' => '42',
            'giustificativo' => $file,
        ])->assertRedirect(route('rimborsi.show', $rimborso));

        $voce = $rimborso->vociSpesa()->sole();

        $this->assertNotNull($voce->giustificativo_path);
        $this->assertStringStartsWith('giustificativi/'.$rimborso->id.'/', $voce->giustificativo_path);
        Storage::disk('local')->assertExists($voce->giustificativo_path);
    }

    public function test_manual_expense_requires_importo_greater_than_zero(): void
    {
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->create();

        $this->actingAs($user)->post(route('voci-spesa.manuale.store', $rimborso), [
            'categoria' => CategoriaSpesa::Vitto->value,
            'descrizione' => 'Pranzo',
            'data' => $rimborso->data_rientro->toDateString(),
            'importo' => '0',
        ])->assertSessionHasErrors('importo');

        $this->assertDatabaseCount('voci_spesa', 0);
    }

    public function test_manual_expense_date_cannot_be_after_the_trip_return_date(): void
    {
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->create([
            'data_rientro' => now()->subDays(2),
        ]);

        $this->actingAs($user)->post(route('voci-spesa.manuale.store', $rimborso), [
            'categoria' => CategoriaSpesa::Vitto->value,
            'descrizione' => 'Pranzo',
            'data' => now()->toDateString(),
            'importo' => '10',
        ])->assertSessionHasErrors('data');

        $this->assertDatabaseCount('voci_spesa', 0);
    }

    public function test_manual_expense_date_cannot_be_in_the_future_without_trip_dates(): void
    {
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->create([
            'data_rientro' => null,
        ]);

        $this->actingAs($user)->post(route('voci-spesa.manuale.store', $rimborso), [
            'categoria' => CategoriaSpesa::Vitto->value,
            'descrizione' => 'Pranzo',
            'data' => now()->addDays(1)->toDateString(),
            'importo' => '10',
        ])->assertSessionHasErrors('data');
    }

    public function test_another_user_cannot_store_a_manual_expense(): void
    {
        $owner = User::factory()->create();
        $altroUtente = User::factory()->create();
        $rimborso = Rimborso::factory()->for($owner)->create();

        $this->actingAs($altroUtente)->post(route('voci-spesa.manuale.store', $rimborso), [
            'categoria' => CategoriaSpesa::Vitto->value,
            'descrizione' => 'Pranzo',
            'data' => now()->toDateString(),
            'importo' => '10',
        ])->assertForbidden();
    }

    public function test_manual_expense_cannot_be_stored_on_a_non_modificabile_rimborso(): void
    {
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->inviata()->create();

        $this->actingAs($user)->post(route('voci-spesa.manuale.store', $rimborso), [
            'categoria' => CategoriaSpesa::Vitto->value,
            'descrizione' => 'Pranzo',
            'data' => now()->toDateString(),
            'importo' => '10',
        ])->assertNotFound();
    }

    public function test_km_form_is_reachable_and_guarded_the_same_way(): void
    {
        $user = User::factory()->create();
        $veicolo = Veicolo::factory()->for($user)->create(['targa' => 'AB123CD']);
        $rimborso = Rimborso::factory()->for($user)->create();

        $this->actingAs($user)->get(route('voci-spesa.km', $rimborso))
            ->assertSuccessful()
            ->assertSee('AB123CD');

        $rimborso->update(['stato' => StatoRimborso::Approvata]);

        $this->actingAs($user)->get(route('voci-spesa.km', $rimborso))
            ->assertNotFound();

        $altroUtente = User::factory()->create();
        $rimborso->update(['stato' => StatoRimborso::InLavorazione]);
        $this->actingAs($altroUtente)->get(route('voci-spesa.km', $rimborso))
            ->assertForbidden();
    }

    public function test_km_form_shows_a_message_when_the_user_has_no_vehicles(): void
    {
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->create();

        $this->actingAs($user)->get(route('voci-spesa.km', $rimborso))
            ->assertSuccessful()
            ->assertSee('Non hai ancora registrato nessun veicolo');
    }

    public function test_user_can_add_a_km_expense(): void
    {
        $user = User::factory()->create();
        $veicolo = Veicolo::factory()->for($user)->create(['targa' => 'AB123CD']);
        $rimborso = Rimborso::factory()->for($user)->create();
        Impostazione::set('tariffa_km', '0.50');

        $response = $this->actingAs($user)->post(route('voci-spesa.km.store', $rimborso), [
            'veicolo_id' => $veicolo->id,
            'localita_partenza' => 'Milano',
            'localita_arrivo' => 'Bergamo',
            'km' => '100',
        ]);

        $response->assertRedirect(route('rimborsi.show', $rimborso));
        $response->assertSessionHas('status', 'Spesa aggiunta al rimborso');

        $this->assertDatabaseHas('voci_spesa', [
            'rimborso_id' => $rimborso->id,
            'categoria' => CategoriaSpesa::Viaggio->value,
            'origine' => OrigineSpesa::Km->value,
            'descrizione' => 'Milano → Bergamo (AB123CD)',
            'localita_partenza' => 'Milano',
            'localita_arrivo' => 'Bergamo',
            'veicolo_id' => $veicolo->id,
            'km' => 100,
            'importo' => 50,
        ]);
    }

    public function test_km_expense_amount_is_recalculated_server_side_regardless_of_client_input(): void
    {
        $user = User::factory()->create();
        $veicolo = Veicolo::factory()->for($user)->create();
        $rimborso = Rimborso::factory()->for($user)->create();
        Impostazione::set('tariffa_km', '0.42');

        $this->actingAs($user)->post(route('voci-spesa.km.store', $rimborso), [
            'veicolo_id' => $veicolo->id,
            'localita_partenza' => 'Milano',
            'localita_arrivo' => 'Torino',
            'km' => '200',
        ]);

        $voce = $rimborso->vociSpesa()->sole();

        $this->assertEquals(84.0, (float) $voce->importo);
    }

    public function test_km_expense_requires_distance_within_range(): void
    {
        $user = User::factory()->create();
        $veicolo = Veicolo::factory()->for($user)->create();
        $rimborso = Rimborso::factory()->for($user)->create();

        $this->actingAs($user)->post(route('voci-spesa.km.store', $rimborso), [
            'veicolo_id' => $veicolo->id,
            'localita_partenza' => 'Milano',
            'localita_arrivo' => 'Torino',
            'km' => '401',
        ])->assertSessionHasErrors('km');

        $this->assertDatabaseCount('voci_spesa', 0);
    }

    public function test_km_expense_cannot_use_a_vehicle_belonging_to_another_user(): void
    {
        $user = User::factory()->create();
        $altroUtente = User::factory()->create();
        $veicoloAltrui = Veicolo::factory()->for($altroUtente)->create();
        $rimborso = Rimborso::factory()->for($user)->create();

        $this->actingAs($user)->post(route('voci-spesa.km.store', $rimborso), [
            'veicolo_id' => $veicoloAltrui->id,
            'localita_partenza' => 'Milano',
            'localita_arrivo' => 'Torino',
            'km' => '50',
        ])->assertSessionHasErrors('veicolo_id');

        $this->assertDatabaseCount('voci_spesa', 0);
    }

    public function test_another_user_cannot_store_a_km_expense(): void
    {
        $owner = User::factory()->create();
        $altroUtente = User::factory()->create();
        $veicolo = Veicolo::factory()->for($altroUtente)->create();
        $rimborso = Rimborso::factory()->for($owner)->create();

        $this->actingAs($altroUtente)->post(route('voci-spesa.km.store', $rimborso), [
            'veicolo_id' => $veicolo->id,
            'localita_partenza' => 'Milano',
            'localita_arrivo' => 'Torino',
            'km' => '50',
        ])->assertForbidden();
    }

    public function test_km_expense_cannot_be_stored_on_a_non_modificabile_rimborso(): void
    {
        $user = User::factory()->create();
        $veicolo = Veicolo::factory()->for($user)->create();
        $rimborso = Rimborso::factory()->for($user)->inviata()->create();

        $this->actingAs($user)->post(route('voci-spesa.km.store', $rimborso), [
            'veicolo_id' => $veicolo->id,
            'localita_partenza' => 'Milano',
            'localita_arrivo' => 'Torino',
            'km' => '50',
        ])->assertNotFound();
    }

    public function test_the_detail_page_shows_the_add_expense_button_only_when_modificabile(): void
    {
        $user = User::factory()->create();
        $modificabile = Rimborso::factory()->for($user)->create();
        $inviata = Rimborso::factory()->for($user)->inviata()->create();

        $this->actingAs($user)->get(route('rimborsi.show', $modificabile))
            ->assertSee('Aggiungi spesa');

        $this->actingAs($user)->get(route('rimborsi.show', $inviata))
            ->assertDontSee('Aggiungi spesa');
    }
}
