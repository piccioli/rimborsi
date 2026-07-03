<?php

namespace App\Http\Controllers;

use App\Enums\CategoriaSpesa;
use App\Enums\OrigineSpesa;
use App\Enums\StatoRimborso;
use App\Models\Rimborso;
use App\Services\Documenti\EstrazioneDocumentoService;
use App\Services\Documenti\RisultatoEstrazioneDocumento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Acquisizione di un documento di spesa (US-013/014/016/017): source picker
 * -> upload -> schermata di conferma -> analisi AI -> revisione dati
 * estratti -> conferma. Se la sessione contiene un `rimborso_id` (impostato
 * visitando il picker con `?rimborso={id}`) l'ultimo passo (US-020)
 * aggiunge la voce di spesa al rimborso esistente; altrimenti l'ultimo
 * passo (US-018) crea il Rimborso e la sua prima VoceSpesa a partire dai
 * dati confermati in sessione. Fino a quel momento il documento caricato e
 * il risultato dell'estrazione AI restano in sessione, non in DB.
 */
class DocumentoController extends Controller
{
    private const SESSION_KEY = 'documento_wizard';

    private const SESSION_KEY_ESTRAZIONE = 'documento_wizard_estrazione';

    private const SESSION_KEY_RIMBORSO_ID = 'documento_wizard_rimborso_id';

    public function create(Request $request): View
    {
        if ($request->filled('rimborso')) {
            $rimborso = Rimborso::query()
                ->where('id', $request->query('rimborso'))
                ->where('user_id', $request->user()->id)
                ->first();

            abort_unless($rimborso && $rimborso->modificabile(), 404);

            $request->session()->put(self::SESSION_KEY_RIMBORSO_ID, $rimborso->id);
        }

        return view('documenti.source-picker', [
            'maxMb' => (int) config('rimborsi.upload_max_mb'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $maxMb = (int) config('rimborsi.upload_max_mb');

        $data = $request->validate([
            'documento' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.($maxMb * 1024)],
        ]);

        $file = $data['documento'];
        $path = $file->store('documenti-temp/'.$request->user()->id, 'local');

        $request->session()->put(self::SESSION_KEY, [
            'path' => $path,
            'nome_originale' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
        ]);
        $request->session()->forget(self::SESSION_KEY_ESTRAZIONE);

        return redirect()->route('documenti.conferma');
    }

    public function conferma(Request $request): View|RedirectResponse
    {
        $documento = $request->session()->get(self::SESSION_KEY);

        if (! $documento) {
            return redirect()->route('documenti.create');
        }

        return view('documenti.conferma', [
            'documento' => $documento,
        ]);
    }

    public function anteprima(Request $request): StreamedResponse
    {
        $documento = $request->session()->get(self::SESSION_KEY);

        abort_unless($documento, 404);
        abort_unless(Str::startsWith($documento['path'], "documenti-temp/{$request->user()->id}/"), 403);

        return Storage::disk('local')->response($documento['path'], null, [
            'Content-Type' => $documento['mime'],
        ]);
    }

    public function avviaAnalisi(Request $request): RedirectResponse
    {
        if (! $request->session()->has(self::SESSION_KEY)) {
            return redirect()->route('documenti.create');
        }

        return redirect()->route('documenti.analisi');
    }

    public function analisi(Request $request): View|RedirectResponse
    {
        $documento = $request->session()->get(self::SESSION_KEY);

        if (! $documento) {
            return redirect()->route('documenti.create');
        }

        return view('documenti.analisi', [
            'documento' => $documento,
        ]);
    }

    public function eseguiAnalisi(Request $request, EstrazioneDocumentoService $servizio): RedirectResponse
    {
        $documento = $request->session()->get(self::SESSION_KEY);

        if (! $documento) {
            return redirect()->route('documenti.create');
        }

        $risultato = $servizio->estrai($documento['path'], $documento['mime']);

        $request->session()->put(self::SESSION_KEY_ESTRAZIONE, $this->risultatoInArray($risultato));

        return redirect()->route('documenti.revisione');
    }

    public function revisione(Request $request): View|RedirectResponse
    {
        $documento = $request->session()->get(self::SESSION_KEY);

        if (! $documento) {
            return redirect()->route('documenti.create');
        }

        $estrazione = $request->session()->get(self::SESSION_KEY_ESTRAZIONE);

        if (! $estrazione) {
            return redirect()->route('documenti.conferma');
        }

        $affidabile = $estrazione['riuscita']
            && ($estrazione['affidabilita'] === null || $estrazione['affidabilita'] >= (float) config('rimborsi.affidabilita_minima'));

        return view('documenti.revisione', [
            'documento' => $documento,
            'categorie' => CategoriaSpesa::cases(),
            'campi' => $affidabile ? [
                'categoria' => $estrazione['categoria'],
                'tipo_documento' => $estrazione['tipo_documento'],
                'importo' => $estrazione['importo'],
                'data' => $estrazione['data'],
                'localita_partenza' => $estrazione['localita_partenza'],
                'localita_arrivo' => $estrazione['localita_arrivo'],
            ] : [
                'categoria' => null,
                'tipo_documento' => null,
                'importo' => null,
                'data' => null,
                'localita_partenza' => null,
                'localita_arrivo' => null,
            ],
            'estrattoDaAi' => $affidabile,
            'aggiuntaARimborsoEsistente' => (bool) $request->session()->get(self::SESSION_KEY_RIMBORSO_ID),
        ]);
    }

    public function confermaRevisione(Request $request): RedirectResponse
    {
        if (! $request->session()->has(self::SESSION_KEY)) {
            return redirect()->route('documenti.create');
        }

        if (! $request->session()->has(self::SESSION_KEY_ESTRAZIONE)) {
            return redirect()->route('documenti.conferma');
        }

        $data = $request->validate([
            'categoria' => ['nullable', new Enum(CategoriaSpesa::class)],
            'data' => ['nullable', 'date'],
            'importo' => ['nullable', 'numeric'],
            'localita_partenza' => ['nullable', 'string', 'max:255'],
            'localita_arrivo' => ['nullable', 'string', 'max:255'],
        ]);

        $estrazione = $request->session()->get(self::SESSION_KEY_ESTRAZIONE);
        $request->session()->put(self::SESSION_KEY_ESTRAZIONE, array_merge($estrazione, $data));

        return redirect()->route('documenti.prossimo-passo');
    }

    public function prossimoPasso(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has(self::SESSION_KEY) || ! $request->session()->has(self::SESSION_KEY_ESTRAZIONE)) {
            return redirect()->route('documenti.create');
        }

        $aggiuntaARimborsoEsistente = (bool) $request->session()->get(self::SESSION_KEY_RIMBORSO_ID);

        return view('documenti.prossimo-passo', [
            'aggiuntaARimborsoEsistente' => $aggiuntaARimborsoEsistente,
            'motivoProposto' => $aggiuntaARimborsoEsistente
                ? null
                : $this->motivoProposto($request->session()->get(self::SESSION_KEY_ESTRAZIONE)),
        ]);
    }

    /**
     * Crea il rimborso a partire dalla prima spesa acquisita (US-018): solo
     * il "motivo" è chiesto esplicitamente all'utente, il resto (riferimento
     * progressivo, stato, proprietario, gruppo, dati di viaggio e prima
     * voce di spesa) è derivato dal documento/utente corrente.
     */
    public function creaRimborso(Request $request): RedirectResponse
    {
        if (! $request->session()->has(self::SESSION_KEY) || ! $request->session()->has(self::SESSION_KEY_ESTRAZIONE)) {
            return redirect()->route('documenti.create');
        }

        abort_if($request->session()->has(self::SESSION_KEY_RIMBORSO_ID), 404);

        $data = $request->validate([
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        $documento = $request->session()->get(self::SESSION_KEY);
        $estrazione = $request->session()->get(self::SESSION_KEY_ESTRAZIONE);
        $user = $request->user();

        $rimborso = Rimborso::create([
            'riferimento' => Rimborso::prossimoRiferimento(),
            'motivo' => $data['motivo'],
            'stato' => StatoRimborso::InLavorazione,
            'user_id' => $user->id,
            'gruppo_id' => $user->gruppo_id,
            'localita' => $estrazione['localita_arrivo'] ?? $estrazione['localita_partenza'] ?? null,
            'data_partenza' => $estrazione['data'] ?? null,
            'data_rientro' => $estrazione['data'] ?? null,
        ]);

        $rimborso->vociSpesa()->create(array_merge(
            $this->voceSpesaAttributes($estrazione),
            ['giustificativo_path' => $this->spostaGiustificativo($documento['path'], $rimborso->id)],
        ));

        $request->session()->forget([self::SESSION_KEY, self::SESSION_KEY_ESTRAZIONE, self::SESSION_KEY_RIMBORSO_ID]);

        return redirect()->route('rimborsi.show', $rimborso)->with('status', 'Rimborso creato');
    }

    /**
     * Aggiunge la voce di spesa acquisita a un rimborso esistente
     * (US-020): riusa lo stesso wizard di acquisizione documento+AI di
     * US-013/014/016/017, ma senza chiedere il "motivo" (già presente sul
     * rimborso) e senza creare un nuovo Rimborso.
     */
    public function aggiungiSpesa(Request $request): RedirectResponse
    {
        if (! $request->session()->has(self::SESSION_KEY) || ! $request->session()->has(self::SESSION_KEY_ESTRAZIONE)) {
            return redirect()->route('documenti.create');
        }

        abort_unless($request->session()->has(self::SESSION_KEY_RIMBORSO_ID), 404);

        $rimborso = Rimborso::findOrFail($request->session()->get(self::SESSION_KEY_RIMBORSO_ID));

        abort_unless($rimborso->user_id === $request->user()->id, 403);
        abort_unless($rimborso->modificabile(), 404);

        $documento = $request->session()->get(self::SESSION_KEY);
        $estrazione = $request->session()->get(self::SESSION_KEY_ESTRAZIONE);

        $rimborso->vociSpesa()->create(array_merge(
            $this->voceSpesaAttributes($estrazione),
            ['giustificativo_path' => $this->spostaGiustificativo($documento['path'], $rimborso->id)],
        ));

        $request->session()->forget([self::SESSION_KEY, self::SESSION_KEY_ESTRAZIONE, self::SESSION_KEY_RIMBORSO_ID]);

        return redirect()->route('rimborsi.show', $rimborso)->with('status', 'Spesa aggiunta al rimborso');
    }

    /**
     * @param  array{categoria: ?string, tipo_documento: ?string, importo: ?float, data: ?string, localita_partenza: ?string, localita_arrivo: ?string, affidabilita: ?float}  $estrazione
     * @return array<string, mixed>
     */
    private function voceSpesaAttributes(array $estrazione): array
    {
        return [
            'categoria' => CategoriaSpesa::from($estrazione['categoria'] ?? CategoriaSpesa::Viaggio->value),
            'origine' => OrigineSpesa::Ai,
            'descrizione' => $estrazione['tipo_documento'] ?? 'Spesa da documento',
            'data' => $estrazione['data'] ?? now()->toDateString(),
            'importo' => $estrazione['importo'] ?? 0,
            'tipo_documento' => $estrazione['tipo_documento'] ?? null,
            'localita_partenza' => $estrazione['localita_partenza'] ?? null,
            'localita_arrivo' => $estrazione['localita_arrivo'] ?? null,
            'affidabilita' => $estrazione['affidabilita'] !== null ? (int) round($estrazione['affidabilita'] * 100) : null,
        ];
    }

    /**
     * Sposta il giustificativo dallo storage temporaneo (`documenti-temp/`,
     * per-utente) a una posizione permanente legata al rimborso appena
     * creato — il file temporaneo non deve sopravvivere oltre la sessione
     * di acquisizione.
     */
    private function spostaGiustificativo(string $pathTemporaneo, int $rimborsoId): string
    {
        $nuovoPath = 'giustificativi/'.$rimborsoId.'/'.basename($pathTemporaneo);

        Storage::disk('local')->move($pathTemporaneo, $nuovoPath);

        return $nuovoPath;
    }

    /**
     * @param  array{tipo_documento: ?string, localita_arrivo: ?string}  $estrazione
     */
    private function motivoProposto(array $estrazione): ?string
    {
        if (filled($estrazione['localita_arrivo'] ?? null)) {
            return 'Trasferta a '.$estrazione['localita_arrivo'];
        }

        return $estrazione['tipo_documento'] ?? null;
    }

    /**
     * @return array{riuscita: bool, categoria: ?string, tipo_documento: ?string, importo: ?float, data: ?string, localita_partenza: ?string, localita_arrivo: ?string, affidabilita: ?float}
     */
    private function risultatoInArray(RisultatoEstrazioneDocumento $risultato): array
    {
        return [
            'riuscita' => $risultato->riuscita,
            'categoria' => $risultato->categoria?->value,
            'tipo_documento' => $risultato->tipoDocumento,
            'importo' => $risultato->importo,
            'data' => $risultato->data?->toDateString(),
            'localita_partenza' => $risultato->localitaPartenza,
            'localita_arrivo' => $risultato->localitaArrivo,
            'affidabilita' => $risultato->affidabilita,
        ];
    }
}
