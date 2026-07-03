<?php

namespace App\Services\Documenti\Contracts;

/**
 * Confine testabile verso il provider AI (Claude) usato per l'estrazione
 * dati dai documenti di spesa (US-015). Isolare l'SDK dietro questa
 * interfaccia permette ai test di EstrazioneDocumentoService di mockare la
 * risposta "API" senza eseguire chiamate di rete reali.
 */
interface ClienteEstrazioneDocumenti
{
    /**
     * Analizza un documento (immagine o PDF, contenuto codificato base64) e
     * restituisce i dati estratti come array associativo grezzo (conforme
     * allo schema atteso da RisultatoEstrazioneDocumento::daArray()), oppure
     * null se la risposta non contiene un'estrazione utilizzabile.
     *
     * @return array<string, mixed>|null
     *
     * @throws \Throwable in caso di errore di rete/API o timeout — il
     *                    chiamante deve intercettarlo e trattarlo come
     *                    estrazione fallita, senza propagare l'eccezione.
     */
    public function estrai(string $base64, string $mimeType): ?array;
}
