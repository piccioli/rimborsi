<?php

namespace App\Http\Controllers;

use App\Enums\CategoriaSpesa;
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
 * visitando il picker con `?rimborso={id}`) il flusso serve ad aggiungere
 * una spesa a un rimborso esistente (US-019/020); altrimenti è la prima
 * spesa di un nuovo rimborso, che verrà creato solo in US-018 — fino a quel
 * momento il documento caricato e il risultato dell'estrazione AI sono
 * tenuti in sessione, non in DB.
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
                ->whereIn('stato', [StatoRimborso::InLavorazione, StatoRimborso::Approfondimenti])
                ->first();

            abort_unless($rimborso, 404);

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

        return view('documenti.prossimo-passo', [
            'aggiuntaARimborsoEsistente' => (bool) $request->session()->get(self::SESSION_KEY_RIMBORSO_ID),
        ]);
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
