<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfiloTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/profilo')->assertRedirect('/login');
    }

    public function test_profilo_shows_the_users_anagrafica(): void
    {
        $user = User::factory()->create([
            'nome' => 'Mario',
            'cognome' => 'Rossi',
            'indirizzo' => 'Via Roma 1',
            'codice_fiscale' => 'RSSMRA80A01H501U',
            'telefono' => '333123456',
            'istituto_bancario' => 'Banca Esempio',
            'iban' => 'DE89370400440532013000',
        ]);

        $this->actingAs($user)
            ->get('/profilo')
            ->assertSuccessful()
            ->assertSee('Mario Rossi')
            ->assertSee('Via Roma 1')
            ->assertSee('RSSMRA80A01H501U')
            ->assertSee('333123456')
            ->assertSee('Banca Esempio')
            ->assertSee('DE89370400440532013000')
            ->assertSee('Esci');
    }

    public function test_user_can_update_telefono_istituto_bancario_and_iban(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put('/profilo', [
            'telefono' => '3331234567',
            'istituto_bancario' => 'Nuova Banca',
            'iban' => 'DE89370400440532013000',
        ]);

        $response->assertRedirect(route('profilo.edit'));
        $user->refresh();

        $this->assertSame('3331234567', $user->telefono);
        $this->assertSame('Nuova Banca', $user->istituto_bancario);
        $this->assertSame('DE89370400440532013000', $user->iban);
    }

    public function test_user_cannot_change_nome_cognome_or_codice_fiscale_via_profilo(): void
    {
        $user = User::factory()->create([
            'nome' => 'Mario',
            'cognome' => 'Rossi',
            'codice_fiscale' => 'RSSMRA80A01H501U',
        ]);

        $this->actingAs($user)->put('/profilo', [
            'nome' => 'Luigi',
            'cognome' => 'Verdi',
            'codice_fiscale' => 'VRDLGU80A01H501X',
            'telefono' => '3331234567',
        ]);

        $user->refresh();

        $this->assertSame('Mario', $user->nome);
        $this->assertSame('Rossi', $user->cognome);
        $this->assertSame('RSSMRA80A01H501U', $user->codice_fiscale);
    }

    public function test_invalid_iban_is_rejected(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put('/profilo', [
            'iban' => 'NOT-AN-IBAN',
        ]);

        $response->assertSessionHasErrors('iban');
        $this->assertNotSame('NOT-AN-IBAN', $user->refresh()->iban);
    }
}
