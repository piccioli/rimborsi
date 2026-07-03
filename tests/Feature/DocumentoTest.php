<?php

namespace Tests\Feature;

use App\Enums\OrigineSpesa;
use App\Enums\StatoRimborso;
use App\Models\Rimborso;
use App\Models\User;
use App\Services\Documenti\Contracts\ClienteEstrazioneDocumenti;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_see_the_source_picker(): void
    {
        $this->get('/rimborsi/nuovo')->assertRedirect('/login');
    }

    public function test_authenticated_user_sees_the_three_source_options(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/rimborsi/nuovo')
            ->assertSuccessful()
            ->assertSee('Scatta foto')
            ->assertSee('Carica da galleria')
            ->assertSee('Carica da file');
    }

    public function test_user_can_upload_a_jpg_and_is_redirected_to_the_confirmation_screen(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $response = $this->actingAs($user)->post('/rimborsi/nuovo', [
            'documento' => $file,
        ]);

        $response->assertRedirect(route('documenti.conferma'));
        $this->assertNotNull(session('documento_wizard'));
        Storage::disk('local')->assertExists(session('documento_wizard')['path']);
    }

    public function test_user_can_upload_a_pdf(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $file = UploadedFile::fake()->create('scontrino.pdf', 100, 'application/pdf');

        $this->actingAs($user)->post('/rimborsi/nuovo', [
            'documento' => $file,
        ])->assertRedirect(route('documenti.conferma'));
    }

    public function test_upload_rejects_unsupported_file_types(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $file = UploadedFile::fake()->create('note.txt', 10, 'text/plain');

        $response = $this->actingAs($user)->post('/rimborsi/nuovo', [
            'documento' => $file,
        ]);

        $response->assertSessionHasErrors('documento');
        $this->assertNull(session('documento_wizard'));
    }

    public function test_upload_rejects_files_larger_than_the_configured_limit(): void
    {
        Storage::fake('local');
        config(['rimborsi.upload_max_mb' => 10]);
        $user = User::factory()->create();

        $file = UploadedFile::fake()->create('ricevuta.jpg', 11 * 1024, 'image/jpeg');

        $response = $this->actingAs($user)->post('/rimborsi/nuovo', [
            'documento' => $file,
        ]);

        $response->assertSessionHasErrors('documento');
        $this->assertNull(session('documento_wizard'));
    }

    public function test_confirmation_screen_redirects_back_to_the_picker_without_a_pending_upload(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/rimborsi/nuovo/conferma')
            ->assertRedirect(route('documenti.create'));
    }

    public function test_confirmation_screen_shows_the_uploaded_document_preview(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);

        $this->actingAs($user)->get('/rimborsi/nuovo/conferma')
            ->assertSuccessful()
            ->assertSee('ricevuta.jpg');
    }

    public function test_confirmation_screen_shows_the_extract_and_change_document_actions(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);

        $this->actingAs($user)->get('/rimborsi/nuovo/conferma')
            ->assertSuccessful()
            ->assertSee("Estrai i dati con l'AI", false)
            ->assertSee('Cambia documento');
    }

    public function test_extracting_without_a_pending_upload_redirects_to_the_picker(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/rimborsi/nuovo/analisi')
            ->assertRedirect(route('documenti.create'));
    }

    public function test_extracting_redirects_to_the_analysis_screen(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);

        $this->actingAs($user)->post('/rimborsi/nuovo/analisi')
            ->assertRedirect(route('documenti.analisi'));
    }

    public function test_analysis_screen_redirects_back_to_the_picker_without_a_pending_upload(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/rimborsi/nuovo/analisi')
            ->assertRedirect(route('documenti.create'));
    }

    public function test_analysis_screen_shows_the_pending_document(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);

        $this->actingAs($user)->get('/rimborsi/nuovo/analisi')
            ->assertSuccessful()
            ->assertSee('ricevuta.jpg');
    }

    public function test_changing_document_goes_back_to_the_picker_without_losing_session_state(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);

        $this->actingAs($user)->get('/rimborsi/nuovo')->assertSuccessful();

        $this->assertNotNull(session('documento_wizard'));
    }

    public function test_anteprima_streams_the_uploaded_file_content_type(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);

        $response = $this->actingAs($user)->get(route('documenti.anteprima'));

        $response->assertSuccessful();
        $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));
    }

    public function test_anteprima_returns_404_without_a_pending_upload(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('documenti.anteprima'))->assertNotFound();
    }

    public function test_running_the_extraction_without_a_pending_upload_redirects_to_the_picker(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('documenti.analisi.esegui'))
            ->assertRedirect(route('documenti.create'));
    }

    public function test_running_the_extraction_redirects_to_the_review_screen(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldReceive('estrai')->once()->andReturn([
                'categoria' => 'viaggio',
                'tipo_documento' => 'treno',
                'importo' => 45.5,
                'data' => '2026-03-10',
                'localita_partenza' => 'Milano',
                'localita_arrivo' => 'Torino',
                'affidabilita' => 0.92,
            ]);
        });

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);

        $this->actingAs($user)->post(route('documenti.analisi.esegui'))
            ->assertRedirect(route('documenti.revisione'));
    }

    public function test_review_screen_without_a_pending_upload_redirects_to_the_picker(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('documenti.revisione'))
            ->assertRedirect(route('documenti.create'));
    }

    public function test_review_screen_without_a_completed_extraction_redirects_to_the_confirmation_screen(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);

        $this->actingAs($user)->get(route('documenti.revisione'))
            ->assertRedirect(route('documenti.conferma'));
    }

    public function test_review_screen_shows_the_extracted_fields_when_reliable(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldReceive('estrai')->once()->andReturn([
                'categoria' => 'viaggio',
                'tipo_documento' => 'treno',
                'importo' => 45.5,
                'data' => '2026-03-10',
                'localita_partenza' => 'Milano',
                'localita_arrivo' => 'Torino',
                'affidabilita' => 0.92,
            ]);
        });

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));

        $response = $this->actingAs($user)->get(route('documenti.revisione'))
            ->assertSuccessful()
            ->assertSee('Milano')
            ->assertSee('Torino')
            ->assertSee('45.5', false)
            ->assertSee('>AI<', false)
            ->assertSee('Continua');

        $this->assertGreaterThanOrEqual(5, substr_count($response->getContent(), '>AI<'));
    }

    public function test_review_screen_shows_empty_fields_when_the_extraction_fails(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldReceive('estrai')->once()->andThrow(new \RuntimeException('timeout di rete'));
        });

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));

        $response = $this->actingAs($user)->get(route('documenti.revisione'))
            ->assertSuccessful();

        $response->assertDontSee('>AI<', false);
        $response->assertDontSee('Milano');
    }

    public function test_review_screen_shows_empty_fields_when_reliability_is_below_the_threshold(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldReceive('estrai')->once()->andReturn([
                'categoria' => 'viaggio',
                'tipo_documento' => 'treno',
                'importo' => 45.5,
                'data' => '2026-03-10',
                'localita_partenza' => 'Milano',
                'localita_arrivo' => 'Torino',
                'affidabilita' => 0.1,
            ]);
        });

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));

        $response = $this->actingAs($user)->get(route('documenti.revisione'))
            ->assertSuccessful();

        $response->assertDontSee('>AI<', false);
        $response->assertDontSee('Milano');
    }

    public function test_uploading_a_new_document_clears_a_previous_extraction_result(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldReceive('estrai')->once()->andReturn([
                'categoria' => 'viaggio',
                'tipo_documento' => 'treno',
                'importo' => 45.5,
                'data' => '2026-03-10',
                'localita_partenza' => 'Milano',
                'localita_arrivo' => 'Torino',
                'affidabilita' => 0.92,
            ]);
        });

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));

        $altroFile = UploadedFile::fake()->image('altra-ricevuta.jpg');
        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $altroFile]);

        $this->actingAs($user)->get(route('documenti.revisione'))
            ->assertRedirect(route('documenti.conferma'));
    }

    public function test_starting_the_flow_for_an_existing_rimborso_stores_the_context_in_session(): void
    {
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->create();

        $this->actingAs($user)->get(route('documenti.create', ['rimborso' => $rimborso->id]))
            ->assertSuccessful();

        $this->assertSame($rimborso->id, session('documento_wizard_rimborso_id'));
    }

    public function test_starting_the_flow_for_a_rimborso_owned_by_another_user_is_forbidden(): void
    {
        $user = User::factory()->create();
        $altroUtente = User::factory()->create();
        $rimborso = Rimborso::factory()->for($altroUtente)->create();

        $this->actingAs($user)->get(route('documenti.create', ['rimborso' => $rimborso->id]))
            ->assertNotFound();
    }

    public function test_starting_the_flow_for_a_rimborso_that_is_not_editable_is_forbidden(): void
    {
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->inviata()->create();

        $this->actingAs($user)->get(route('documenti.create', ['rimborso' => $rimborso->id]))
            ->assertNotFound();
    }

    public function test_review_screen_shows_the_continua_button_for_a_new_rimborso(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));

        $this->actingAs($user)->get(route('documenti.revisione'))
            ->assertSuccessful()
            ->assertSee('Continua')
            ->assertDontSee('Aggiungi al rimborso');
    }

    public function test_review_screen_shows_the_aggiungi_al_rimborso_button_when_adding_to_an_existing_rimborso(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->get(route('documenti.create', ['rimborso' => $rimborso->id]));
        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));

        $this->actingAs($user)->get(route('documenti.revisione'))
            ->assertSuccessful()
            ->assertSee('Aggiungi al rimborso');
    }

    public function test_confirming_the_review_without_a_completed_extraction_redirects_to_the_confirmation_screen(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);

        $this->actingAs($user)->post(route('documenti.revisione.conferma'), [])
            ->assertRedirect(route('documenti.conferma'));
    }

    public function test_confirming_the_review_saves_the_edited_fields_and_redirects_to_the_next_step(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldReceive('estrai')->once()->andReturn([
                'categoria' => 'viaggio',
                'tipo_documento' => 'treno',
                'importo' => 45.5,
                'data' => '2026-03-10',
                'localita_partenza' => 'Milano',
                'localita_arrivo' => 'Torino',
                'affidabilita' => 0.92,
            ]);
        });

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));

        $this->actingAs($user)->post(route('documenti.revisione.conferma'), [
            'categoria' => 'vitto',
            'data' => '2026-03-11',
            'importo' => 12.3,
            'localita_partenza' => 'Milano',
            'localita_arrivo' => 'Roma',
        ])->assertRedirect(route('documenti.prossimo-passo'));

        $this->assertSame('vitto', session('documento_wizard_estrazione')['categoria']);
        $this->assertSame('Roma', session('documento_wizard_estrazione')['localita_arrivo']);
    }

    public function test_prossimo_passo_screen_without_a_confirmed_extraction_redirects_to_the_picker(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('documenti.prossimo-passo'))
            ->assertRedirect(route('documenti.create'));
    }

    public function test_prossimo_passo_screen_mentions_the_rimborso_when_adding_to_an_existing_one(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->get(route('documenti.create', ['rimborso' => $rimborso->id]));
        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));
        $this->actingAs($user)->post(route('documenti.revisione.conferma'), []);

        $this->actingAs($user)->get(route('documenti.prossimo-passo'))
            ->assertSuccessful()
            ->assertSee('rimborso esistente');
    }

    public function test_prossimo_passo_screen_shows_a_motivo_field_proposed_from_the_extracted_destination(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldReceive('estrai')->once()->andReturn([
                'categoria' => 'viaggio',
                'tipo_documento' => 'treno',
                'importo' => 45.5,
                'data' => '2026-03-10',
                'localita_partenza' => 'Milano',
                'localita_arrivo' => 'Torino',
                'affidabilita' => 0.92,
            ]);
        });

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));
        $this->actingAs($user)->post(route('documenti.revisione.conferma'), [
            'categoria' => 'viaggio',
            'data' => '2026-03-10',
            'importo' => 45.5,
            'localita_partenza' => 'Milano',
            'localita_arrivo' => 'Torino',
        ]);

        $this->actingAs($user)->get(route('documenti.prossimo-passo'))
            ->assertSuccessful()
            ->assertSee('Motivo del rimborso')
            ->assertSee('Trasferta a Torino', false);
    }

    public function test_creating_a_rimborso_without_a_confirmed_extraction_redirects_to_the_picker(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('documenti.crea-rimborso'), ['motivo' => 'Corso di soccorso'])
            ->assertRedirect(route('documenti.create'));
    }

    public function test_creating_a_rimborso_requires_a_motivo(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));
        $this->actingAs($user)->post(route('documenti.revisione.conferma'), []);

        $this->actingAs($user)->post(route('documenti.crea-rimborso'), [])
            ->assertSessionHasErrors('motivo');

        $this->assertSame(0, Rimborso::count());
    }

    public function test_creating_a_rimborso_is_forbidden_when_adding_to_an_existing_rimborso(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $rimborsoEsistente = Rimborso::factory()->for($user)->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->get(route('documenti.create', ['rimborso' => $rimborsoEsistente->id]));
        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));
        $this->actingAs($user)->post(route('documenti.revisione.conferma'), []);

        $this->actingAs($user)->post(route('documenti.crea-rimborso'), ['motivo' => 'Corso di soccorso'])
            ->assertNotFound();
    }

    public function test_creating_a_rimborso_persists_it_with_its_first_voce_and_redirects_to_the_detail_screen(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldReceive('estrai')->once()->andReturn([
                'categoria' => 'viaggio',
                'tipo_documento' => 'Biglietto treno',
                'importo' => 45.5,
                'data' => '2026-03-10',
                'localita_partenza' => 'Milano',
                'localita_arrivo' => 'Torino',
                'affidabilita' => 0.92,
            ]);
        });

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $percorsoTemporaneo = session('documento_wizard')['path'];
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));
        $this->actingAs($user)->post(route('documenti.revisione.conferma'), [
            'categoria' => 'viaggio',
            'data' => '2026-03-10',
            'importo' => 45.5,
            'localita_partenza' => 'Milano',
            'localita_arrivo' => 'Torino',
        ]);

        $response = $this->actingAs($user)->post(route('documenti.crea-rimborso'), [
            'motivo' => 'Corso di soccorso alpino',
        ]);

        $this->assertSame(1, Rimborso::count());
        $rimborso = Rimborso::sole();

        $response->assertRedirect(route('rimborsi.show', $rimborso));
        $response->assertSessionHas('status', 'Rimborso creato');

        $this->assertSame('Corso di soccorso alpino', $rimborso->motivo);
        $this->assertSame(StatoRimborso::InLavorazione, $rimborso->stato);
        $this->assertSame($user->id, $rimborso->user_id);
        $this->assertSame($user->gruppo_id, $rimborso->gruppo_id);
        $this->assertSame('Torino', $rimborso->localita);
        $this->assertStringStartsWith('RIM-', $rimborso->riferimento);

        $this->assertSame(1, $rimborso->vociSpesa()->count());
        $voce = $rimborso->vociSpesa()->sole();
        $this->assertSame('viaggio', $voce->categoria->value);
        $this->assertSame(OrigineSpesa::Ai, $voce->origine);
        $this->assertSame('Biglietto treno', $voce->descrizione);
        $this->assertEquals(45.5, $voce->importo);
        $this->assertSame(92, $voce->affidabilita);
        $this->assertNotSame($percorsoTemporaneo, $voce->giustificativo_path);

        Storage::disk('local')->assertMissing($percorsoTemporaneo);
        Storage::disk('local')->assertExists($voce->giustificativo_path);

        $this->assertNull(session('documento_wizard'));
        $this->assertNull(session('documento_wizard_estrazione'));
    }

    public function test_creating_a_rimborso_falls_back_to_sensible_defaults_when_extraction_has_no_data(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldReceive('estrai')->once()->andThrow(new \RuntimeException('timeout di rete'));
        });

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));
        $this->actingAs($user)->post(route('documenti.revisione.conferma'), []);

        $this->actingAs($user)->post(route('documenti.crea-rimborso'), [
            'motivo' => 'Riunione di coordinamento',
        ])->assertRedirect(route('rimborsi.show', Rimborso::sole()));

        $voce = Rimborso::sole()->vociSpesa()->sole();
        $this->assertSame('viaggio', $voce->categoria->value);
        $this->assertEquals(0, $voce->importo);
        $this->assertSame('Spesa da documento', $voce->descrizione);
    }

    public function test_aggiungi_spesa_without_a_confirmed_extraction_redirects_to_the_picker(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('documenti.aggiungi-spesa'))
            ->assertRedirect(route('documenti.create'));
    }

    public function test_aggiungi_spesa_is_forbidden_when_creating_a_new_rimborso(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));
        $this->actingAs($user)->post(route('documenti.revisione.conferma'), []);

        $this->actingAs($user)->post(route('documenti.aggiungi-spesa'))
            ->assertNotFound();
    }

    public function test_aggiungi_spesa_adds_the_voce_to_the_existing_rimborso_and_redirects_to_the_detail_screen(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldReceive('estrai')->once()->andReturn([
                'categoria' => 'vitto',
                'tipo_documento' => 'Scontrino ristorante',
                'importo' => 18.4,
                'data' => '2026-03-12',
                'localita_partenza' => null,
                'localita_arrivo' => null,
                'affidabilita' => 0.8,
            ]);
        });

        $this->actingAs($user)->get(route('documenti.create', ['rimborso' => $rimborso->id]));
        $this->actingAs($user)->post('/rimborsi/nuovo', ['documento' => $file]);
        $percorsoTemporaneo = session('documento_wizard')['path'];
        $this->actingAs($user)->post(route('documenti.analisi.esegui'));
        $this->actingAs($user)->post(route('documenti.revisione.conferma'), [
            'categoria' => 'vitto',
            'data' => '2026-03-12',
            'importo' => 18.4,
        ]);

        $response = $this->actingAs($user)->post(route('documenti.aggiungi-spesa'));

        $response->assertRedirect(route('rimborsi.show', $rimborso));
        $response->assertSessionHas('status', 'Spesa aggiunta al rimborso');

        $this->assertSame(1, $rimborso->vociSpesa()->count());
        $voce = $rimborso->vociSpesa()->sole();
        $this->assertSame('vitto', $voce->categoria->value);
        $this->assertSame(OrigineSpesa::Ai, $voce->origine);
        $this->assertSame('Scontrino ristorante', $voce->descrizione);
        $this->assertEquals(18.4, $voce->importo);
        $this->assertSame(80, $voce->affidabilita);
        $this->assertNotSame($percorsoTemporaneo, $voce->giustificativo_path);

        Storage::disk('local')->assertMissing($percorsoTemporaneo);
        Storage::disk('local')->assertExists($voce->giustificativo_path);

        $this->assertNull(session('documento_wizard'));
        $this->assertNull(session('documento_wizard_estrazione'));
        $this->assertNull(session('documento_wizard_rimborso_id'));
    }

    public function test_aggiungi_spesa_is_forbidden_for_a_rimborso_owned_by_another_user(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $altroUtente = User::factory()->create();
        $rimborso = Rimborso::factory()->for($owner)->create();
        $file = UploadedFile::fake()->image('ricevuta.jpg');

        $this->actingAs($owner)->get(route('documenti.create', ['rimborso' => $rimborso->id]));
        $this->actingAs($owner)->post('/rimborsi/nuovo', ['documento' => $file]);
        $this->actingAs($owner)->post(route('documenti.analisi.esegui'));
        $this->actingAs($owner)->post(route('documenti.revisione.conferma'), []);

        $this->actingAs($altroUtente)->post(route('documenti.aggiungi-spesa'))
            ->assertForbidden();
    }
}
