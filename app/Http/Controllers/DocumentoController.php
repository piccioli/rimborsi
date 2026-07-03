<?php

namespace App\Http\Controllers;

use App\Enums\CategoriaSpesa;
use App\Services\Documenti\EstrazioneDocumentoService;
use App\Services\Documenti\RisultatoEstrazioneDocumento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Acquisizione del primo documento di spesa di un nuovo rimborso (US-013/014/016):
 * source picker -> upload -> schermata di conferma -> analisi AI -> revisione
 * dati estratti. Il rimborso vero e proprio non esiste ancora a questo punto
 * del flusso (viene creato solo in US-018), quindi il documento caricato e il
 * risultato dell'estrazione AI sono tenuti in sessione, non in DB. La
 * schermata di revisione dati costruita qui è ancora minima: US-017 la
 * completerà con badge "AI"/manuale e i pulsanti Continua/Aggiungi al
 * rimborso.
 */
class DocumentoController extends Controller
{
    private const SESSION_KEY = 'documento_wizard';

    private const SESSION_KEY_ESTRAZIONE = 'documento_wizard_estrazione';

    public function create(): View
    {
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
