<?php

namespace App\Http\Controllers;

use App\Enums\CategoriaSpesa;
use App\Enums\OrigineSpesa;
use App\Models\Rimborso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;

/**
 * Scelta della modalità di aggiunta di una nuova voce di spesa a un
 * rimborso esistente (US-019): Da documento (riusa il wizard di
 * US-013/014/016/017/020 via `documenti.create?rimborso={id}`), Manuale
 * (US-021) e Chilometrico (US-022, per ora placeholder). Disponibile solo
 * al proprietario di un rimborso modificabile — vedi
 * `Rimborso::modificabile()`.
 */
class VoceSpesaController extends Controller
{
    public function create(Request $request, Rimborso $rimborso): View
    {
        $this->autorizza($request, $rimborso);

        return view('voci-spesa.scegli-modalita', [
            'rimborso' => $rimborso,
        ]);
    }

    public function manuale(Request $request, Rimborso $rimborso): View
    {
        $this->autorizza($request, $rimborso);

        return view('voci-spesa.manuale', [
            'rimborso' => $rimborso,
            'categorie' => CategoriaSpesa::cases(),
            'dataMassima' => $this->dataMassima($rimborso),
        ]);
    }

    /**
     * Crea la voce di spesa manuale (US-021): a differenza del wizard
     * documento+AI (US-013/018/020) non esiste alcuno stato in sessione,
     * il form POSTa direttamente i dati definitivi e un giustificativo
     * opzionale viene salvato subito nella posizione permanente
     * `giustificativi/{rimborso_id}/...` (il rimborso esiste già).
     */
    public function storeManuale(Request $request, Rimborso $rimborso): RedirectResponse
    {
        $this->autorizza($request, $rimborso);

        $maxMb = (int) config('rimborsi.upload_max_mb');

        $data = $request->validate([
            'categoria' => ['required', new Enum(CategoriaSpesa::class)],
            'descrizione' => ['required', 'string', 'max:255'],
            'data' => ['required', 'date', 'before_or_equal:'.$this->dataMassima($rimborso)],
            'importo' => ['required', 'numeric', 'gt:0'],
            'giustificativo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.($maxMb * 1024)],
        ]);

        $giustificativoPath = $request->hasFile('giustificativo')
            ? $request->file('giustificativo')->store('giustificativi/'.$rimborso->id, 'local')
            : null;

        $rimborso->vociSpesa()->create([
            'categoria' => $data['categoria'],
            'origine' => OrigineSpesa::Manuale,
            'descrizione' => $data['descrizione'],
            'data' => $data['data'],
            'importo' => $data['importo'],
            'giustificativo_path' => $giustificativoPath,
        ]);

        return redirect()->route('rimborsi.show', $rimborso)->with('status', 'Spesa aggiunta al rimborso');
    }

    /**
     * La data di una voce manuale non può essere futura oltre la data del
     * viaggio corrente (`data_rientro`); se il rimborso non ha ancora dati
     * di viaggio, il limite ricade su "oggi".
     */
    private function dataMassima(Rimborso $rimborso): string
    {
        return $rimborso->data_rientro?->toDateString() ?? now()->toDateString();
    }

    public function kmPlaceholder(Request $request, Rimborso $rimborso): View
    {
        $this->autorizza($request, $rimborso);

        return view('voci-spesa.placeholder', [
            'rimborso' => $rimborso,
            'titolo' => 'Aggiunta spesa chilometrica',
            'messaggio' => 'Il calcolo del rimborso chilometrico sarà disponibile a breve (US-022).',
        ]);
    }

    private function autorizza(Request $request, Rimborso $rimborso): void
    {
        abort_unless($rimborso->user_id === $request->user()->id, 403);
        abort_unless($rimborso->modificabile(), 404);
    }
}
