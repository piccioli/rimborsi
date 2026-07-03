<?php

namespace App\Services\Documenti;

use Anthropic\Client;
use Anthropic\Messages\Base64ImageSource;
use Anthropic\Messages\Base64PDFSource;
use Anthropic\Messages\DocumentBlockParam;
use Anthropic\Messages\ImageBlockParam;
use Anthropic\Messages\JSONOutputFormat;
use Anthropic\Messages\OutputConfig;
use Anthropic\Messages\TextBlock;
use Anthropic\Messages\TextBlockParam;
use App\Services\Documenti\Contracts\ClienteEstrazioneDocumenti;

/**
 * Implementazione reale di ClienteEstrazioneDocumenti basata su Claude API
 * (modello con supporto vision, US-015). Invia il documento come blocco
 * immagine/documento più un prompt di classificazione, vincolando la
 * risposta a uno schema JSON strutturato (output_config.format) così da
 * ottenere sempre dati parsabili senza dover analizzare testo libero.
 */
class ClaudeClienteEstrazioneDocumenti implements ClienteEstrazioneDocumenti
{
    private const MAX_TOKENS = 1024;

    /** @var array<string, mixed> */
    private const SCHEMA = [
        'type' => 'object',
        'properties' => [
            'categoria' => [
                'type' => ['string', 'null'],
                'enum' => ['viaggio', 'vitto', 'alloggio', 'attrezzatura', null],
                'description' => 'Categoria della spesa individuata nel documento.',
            ],
            'tipo_documento' => [
                'type' => ['string', 'null'],
                'description' => 'Tipo di spesa specifico individuato, ad es.: treno, aereo, taxi, trasporti_urbani, pedaggio, telepass, ristorante, hotel, attrezzatura. Null se non determinabile.',
            ],
            'importo' => [
                'type' => ['number', 'null'],
                'description' => 'Importo totale del documento in euro, come numero decimale (es. 42.50). Null se non presente o non leggibile.',
            ],
            'data' => [
                'type' => ['string', 'null'],
                'description' => 'Data del documento in formato ISO 8601 (AAAA-MM-GG). Null se non presente.',
            ],
            'localita_partenza' => [
                'type' => ['string', 'null'],
                'description' => 'Località di partenza, solo per documenti di viaggio (es. biglietto treno/aereo). Null altrimenti.',
            ],
            'localita_arrivo' => [
                'type' => ['string', 'null'],
                'description' => 'Località di arrivo, solo per documenti di viaggio. Null altrimenti.',
            ],
            'affidabilita' => [
                'type' => 'number',
                'description' => 'Indicatore di affidabilità dell\'estrazione complessiva, da 0 (nessuna certezza) a 1 (massima certezza).',
            ],
        ],
        'required' => [
            'categoria', 'tipo_documento', 'importo', 'data',
            'localita_partenza', 'localita_arrivo', 'affidabilita',
        ],
        'additionalProperties' => false,
    ];

    public function __construct(
        private readonly Client $client,
        private readonly string $modello,
    ) {}

    public function estrai(string $base64, string $mimeType): ?array
    {
        $message = $this->client->messages->create(
            model: $this->modello,
            maxTokens: self::MAX_TOKENS,
            outputConfig: OutputConfig::with(format: JSONOutputFormat::with(schema: self::SCHEMA)),
            messages: [
                [
                    'role' => 'user',
                    'content' => [
                        $this->bloccoDocumento($base64, $mimeType),
                        TextBlockParam::with(text: $this->prompt()),
                    ],
                ],
            ],
        );

        foreach ($message->content as $blocco) {
            if ($blocco instanceof TextBlock) {
                $decodificato = json_decode($blocco->text, true);

                return is_array($decodificato) ? $decodificato : null;
            }
        }

        return null;
    }

    private function bloccoDocumento(string $base64, string $mimeType): ImageBlockParam|DocumentBlockParam
    {
        if ($mimeType === 'application/pdf') {
            return DocumentBlockParam::with(
                source: Base64PDFSource::with(data: $base64),
            );
        }

        return ImageBlockParam::with(
            source: Base64ImageSource::with(data: $base64, mediaType: $mimeType),
        );
    }

    private function prompt(): string
    {
        return <<<'TESTO'
            Analizza il documento di spesa allegato (scontrino, ricevuta, biglietto o
            fattura di un volontario CAI in trasferta) e classifica la spesa secondo lo
            schema JSON richiesto.

            Categorie disponibili: viaggio (treno, aereo, taxi/trasporti urbani,
            pedaggio/Telepass), vitto, alloggio, attrezzatura. Se il documento riguarda
            un viaggio, valorizza anche località di partenza e di arrivo quando sono
            leggibili (es. da un biglietto ferroviario o aereo).

            Valorizza sempre "affidabilita" con la tua reale confidenza
            sull'estrazione nel complesso (0 = nessuna certezza, 1 = massima
            certezza): usa un valore basso se il documento è poco leggibile, ambiguo o
            se mancano dati importanti come l'importo.
            TESTO;
    }
}
