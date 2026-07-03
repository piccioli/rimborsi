<?php

namespace App\Services\Documenti;

use App\Enums\CategoriaSpesa;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Esito dell'estrazione AI di un documento di spesa (US-015): valore di
 * ritorno di EstrazioneDocumentoService::estrai(), consumato dalle story
 * successive (US-016/017) per precompilare la schermata di revisione dati.
 * `riuscita = false` significa "nessun dato disponibile" (errore, timeout o
 * risposta non valida), non "bassa affidabilità" — un'estrazione con
 * `affidabilita` bassa è comunque `riuscita = true`.
 */
final readonly class RisultatoEstrazioneDocumento
{
    public function __construct(
        public bool $riuscita,
        public ?CategoriaSpesa $categoria = null,
        public ?string $tipoDocumento = null,
        public ?float $importo = null,
        public ?CarbonImmutable $data = null,
        public ?string $localitaPartenza = null,
        public ?string $localitaArrivo = null,
        public ?float $affidabilita = null,
    ) {}

    public static function vuoto(): self
    {
        return new self(riuscita: false);
    }

    /**
     * @param  array<string, mixed>  $dati  Array grezzo restituito dal client AI (già decodificato da JSON).
     */
    public static function daArray(array $dati): self
    {
        return new self(
            riuscita: true,
            categoria: is_string($dati['categoria'] ?? null) ? CategoriaSpesa::tryFrom($dati['categoria']) : null,
            tipoDocumento: is_string($dati['tipo_documento'] ?? null) && $dati['tipo_documento'] !== '' ? $dati['tipo_documento'] : null,
            importo: is_numeric($dati['importo'] ?? null) ? round((float) $dati['importo'], 2) : null,
            data: self::parseData($dati['data'] ?? null),
            localitaPartenza: is_string($dati['localita_partenza'] ?? null) && $dati['localita_partenza'] !== '' ? $dati['localita_partenza'] : null,
            localitaArrivo: is_string($dati['localita_arrivo'] ?? null) && $dati['localita_arrivo'] !== '' ? $dati['localita_arrivo'] : null,
            affidabilita: is_numeric($dati['affidabilita'] ?? null) ? max(0.0, min(1.0, (float) $dati['affidabilita'])) : null,
        );
    }

    private static function parseData(mixed $valore): ?CarbonImmutable
    {
        if (! is_string($valore) || $valore === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($valore)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
