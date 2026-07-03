<?php

namespace Tests\Unit\Services\Documenti;

use App\Enums\CategoriaSpesa;
use App\Services\Documenti\Contracts\ClienteEstrazioneDocumenti;
use App\Services\Documenti\EstrazioneDocumentoService;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class EstrazioneDocumentoServiceTest extends TestCase
{
    private function fakeDocumento(): string
    {
        Storage::fake('local');

        $path = 'documenti-temp/1/scontrino.jpg';
        Storage::disk('local')->put($path, 'contenuto-finto-immagine');

        return $path;
    }

    public function test_estrazione_riuscita_restituisce_i_dati_valorizzati(): void
    {
        $path = $this->fakeDocumento();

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

        $risultato = $this->app->make(EstrazioneDocumentoService::class)->estrai($path, 'image/jpeg');

        $this->assertTrue($risultato->riuscita);
        $this->assertSame(CategoriaSpesa::Viaggio, $risultato->categoria);
        $this->assertSame('treno', $risultato->tipoDocumento);
        $this->assertSame(45.5, $risultato->importo);
        $this->assertNotNull($risultato->data);
        $this->assertSame('2026-03-10', $risultato->data->toDateString());
        $this->assertSame('Milano', $risultato->localitaPartenza);
        $this->assertSame('Torino', $risultato->localitaArrivo);
        $this->assertSame(0.92, $risultato->affidabilita);
    }

    public function test_bassa_affidabilita_restituisce_comunque_un_risultato_riuscito(): void
    {
        $path = $this->fakeDocumento();

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldReceive('estrai')->once()->andReturn([
                'categoria' => 'vitto',
                'tipo_documento' => null,
                'importo' => null,
                'data' => null,
                'localita_partenza' => null,
                'localita_arrivo' => null,
                'affidabilita' => 0.15,
            ]);
        });

        $risultato = $this->app->make(EstrazioneDocumentoService::class)->estrai($path, 'image/jpeg');

        $this->assertTrue($risultato->riuscita);
        $this->assertSame(CategoriaSpesa::Vitto, $risultato->categoria);
        $this->assertNull($risultato->importo);
        $this->assertNull($risultato->data);
        $this->assertSame(0.15, $risultato->affidabilita);
    }

    public function test_errore_o_timeout_del_client_restituisce_un_risultato_vuoto_senza_eccezioni(): void
    {
        $path = $this->fakeDocumento();

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldReceive('estrai')->once()->andThrow(new RuntimeException('timeout di rete'));
        });

        $risultato = $this->app->make(EstrazioneDocumentoService::class)->estrai($path, 'image/jpeg');

        $this->assertFalse($risultato->riuscita);
        $this->assertNull($risultato->categoria);
        $this->assertNull($risultato->importo);
        $this->assertNull($risultato->affidabilita);
    }

    public function test_risposta_non_valida_del_client_restituisce_un_risultato_vuoto(): void
    {
        $path = $this->fakeDocumento();

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldReceive('estrai')->once()->andReturn(null);
        });

        $risultato = $this->app->make(EstrazioneDocumentoService::class)->estrai($path, 'image/jpeg');

        $this->assertFalse($risultato->riuscita);
    }

    public function test_documento_mancante_su_disco_restituisce_un_risultato_vuoto_senza_chiamare_il_client(): void
    {
        Storage::fake('local');

        $this->mock(ClienteEstrazioneDocumenti::class, function ($mock) {
            $mock->shouldNotReceive('estrai');
        });

        $risultato = $this->app->make(EstrazioneDocumentoService::class)->estrai('documenti-temp/1/non-esiste.jpg', 'image/jpeg');

        $this->assertFalse($risultato->riuscita);
    }
}
