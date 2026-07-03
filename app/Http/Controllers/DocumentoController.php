<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Acquisizione del primo documento di spesa di un nuovo rimborso (US-013/014):
 * source picker -> upload -> schermata di conferma -> avvio analisi AI. Il
 * rimborso vero e proprio non esiste ancora a questo punto del flusso (viene
 * creato solo in US-018), quindi il documento caricato è tenuto in sessione,
 * non in DB. La schermata di analisi è per ora un placeholder: la vera
 * chiamata al servizio Claude (US-015) e il feedback di avanzamento vengono
 * collegati in US-016.
 */
class DocumentoController extends Controller
{
    private const SESSION_KEY = 'documento_wizard';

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
}
