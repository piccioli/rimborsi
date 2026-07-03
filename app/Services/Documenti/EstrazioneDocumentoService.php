<?php

namespace App\Services\Documenti;

use App\Services\Documenti\Contracts\ClienteEstrazioneDocumenti;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Servizio di classificazione ed estrazione dati dai documenti di spesa via
 * Claude API (US-015). Orchestrazione: legge il file dal disco 'local',
 * delega l'analisi a ClienteEstrazioneDocumenti e traduce la risposta grezza
 * in RisultatoEstrazioneDocumento. Qualsiasi errore (rete, timeout, file
 * mancante, risposta non valida) produce un risultato vuoto invece di
 * un'eccezione non gestita, in modo che il flusso utente (US-016) possa
 * sempre proseguire verso la schermata di revisione dati.
 */
class EstrazioneDocumentoService
{
    public function __construct(
        private readonly ClienteEstrazioneDocumenti $cliente,
    ) {}

    public function estrai(string $path, string $mimeType): RisultatoEstrazioneDocumento
    {
        try {
            $binario = Storage::disk('local')->get($path);

            if ($binario === null) {
                return RisultatoEstrazioneDocumento::vuoto();
            }

            $dati = $this->cliente->estrai(base64_encode($binario), $mimeType);

            if ($dati === null) {
                return RisultatoEstrazioneDocumento::vuoto();
            }

            return RisultatoEstrazioneDocumento::daArray($dati);
        } catch (Throwable $e) {
            Log::warning('Estrazione AI del documento fallita, restituito risultato vuoto.', [
                'path' => $path,
                'errore' => $e->getMessage(),
            ]);

            return RisultatoEstrazioneDocumento::vuoto();
        }
    }
}
