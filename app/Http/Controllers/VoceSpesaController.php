<?php

namespace App\Http\Controllers;

use App\Enums\CategoriaSpesa;
use App\Enums\OrigineSpesa;
use App\Models\Impostazione;
use App\Models\Rimborso;
use App\Models\VoceSpesa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Scelta della modalità di aggiunta di una nuova voce di spesa a un
 * rimborso esistente (US-019): Da documento (riusa il wizard di
 * US-013/014/016/017/020 via `documenti.create?rimborso={id}`), Manuale
 * (US-021) e Chilometrico (US-022). Disponibile solo al proprietario di un
 * rimborso modificabile — vedi `Rimborso::modificabile()`.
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

    public function km(Request $request, Rimborso $rimborso): View
    {
        $this->autorizza($request, $rimborso);

        return view('voci-spesa.km', [
            'rimborso' => $rimborso,
            'veicoli' => $request->user()->veicoli,
            'tariffaKm' => Impostazione::tariffaKm(),
        ]);
    }

    /**
     * Crea la voce di spesa chilometrica (US-022): l'importo è sempre
     * ricalcolato server-side come km × tariffa corrente (US-008), mai
     * fidandosi di un valore inviato dal client, e la targa del veicolo
     * scelto compare nell'etichetta (descrizione) della voce.
     */
    public function storeKm(Request $request, Rimborso $rimborso): RedirectResponse
    {
        $this->autorizza($request, $rimborso);

        $data = $request->validate([
            'veicolo_id' => ['required', Rule::exists('veicoli', 'id')->where('user_id', $request->user()->id)],
            'localita_partenza' => ['required', 'string', 'max:255'],
            'localita_arrivo' => ['required', 'string', 'max:255'],
            'km' => ['required', 'integer', 'between:0,400'],
        ]);

        $veicolo = $request->user()->veicoli()->findOrFail($data['veicolo_id']);
        $importo = round($data['km'] * Impostazione::tariffaKm(), 2);

        $rimborso->vociSpesa()->create([
            'categoria' => CategoriaSpesa::Viaggio,
            'origine' => OrigineSpesa::Km,
            'descrizione' => "{$data['localita_partenza']} → {$data['localita_arrivo']} ({$veicolo->targa})",
            'data' => now()->toDateString(),
            'importo' => $importo,
            'localita_partenza' => $data['localita_partenza'],
            'localita_arrivo' => $data['localita_arrivo'],
            'veicolo_id' => $veicolo->id,
            'km' => $data['km'],
        ]);

        return redirect()->route('rimborsi.show', $rimborso)->with('status', 'Spesa aggiunta al rimborso');
    }

    /**
     * Dettaglio di una singola voce di spesa (US-023): anteprima del
     * giustificativo (se presente), etichetta, importo, categoria, data,
     * origine. Visibile in sola lettura sempre al proprietario; i pulsanti
     * "Modifica"/"Rimuovi" compaiono nella vista solo se il rimborso è
     * ancora modificabile (vedi `Rimborso::modificabile()`, US-019).
     */
    public function show(Request $request, Rimborso $rimborso, VoceSpesa $voceSpesa): View
    {
        $this->autorizzaLettura($request, $rimborso, $voceSpesa);

        return view('voci-spesa.show', [
            'rimborso' => $rimborso,
            'voceSpesa' => $voceSpesa,
        ]);
    }

    /**
     * Serve il giustificativo di una voce già persistita (a differenza di
     * `DocumentoController::anteprima()` che serve il file ancora in
     * sessione prima che un rimborso/voce esista) — stesso pattern di
     * ownership check applicativo, ma qui il proprietario è derivato dal
     * rimborso a cui la voce appartiene.
     */
    public function giustificativo(Request $request, Rimborso $rimborso, VoceSpesa $voceSpesa): StreamedResponse
    {
        $this->autorizzaLettura($request, $rimborso, $voceSpesa);
        abort_unless($voceSpesa->giustificativo_path, 404);

        return Storage::disk('local')->response($voceSpesa->giustificativo_path);
    }

    public function modifica(Request $request, Rimborso $rimborso, VoceSpesa $voceSpesa): View
    {
        $this->autorizzaModifica($request, $rimborso, $voceSpesa);

        if ($voceSpesa->origine === OrigineSpesa::Km) {
            return view('voci-spesa.km-modifica', [
                'rimborso' => $rimborso,
                'voceSpesa' => $voceSpesa,
                'veicoli' => $request->user()->veicoli,
                'tariffaKm' => Impostazione::tariffaKm(),
            ]);
        }

        return view('voci-spesa.manuale-modifica', [
            'rimborso' => $rimborso,
            'voceSpesa' => $voceSpesa,
            'categorie' => CategoriaSpesa::cases(),
            'dataMassima' => $this->dataMassima($rimborso),
        ]);
    }

    /**
     * Aggiorna una voce di spesa esistente (US-023): i campi modificabili
     * dipendono dall'origine della voce, stessa distinzione di forma già
     * usata dai form di creazione (`manuale()`/`km()`) — una voce "km"
     * ricalcola sempre l'importo da km × tariffa corrente, le altre origini
     * (manuale/ai) riusano gli stessi campi/validazioni del form manuale.
     * L'origine della voce non cambia mai in fase di modifica.
     */
    public function update(Request $request, Rimborso $rimborso, VoceSpesa $voceSpesa): RedirectResponse
    {
        $this->autorizzaModifica($request, $rimborso, $voceSpesa);

        if ($voceSpesa->origine === OrigineSpesa::Km) {
            $data = $request->validate([
                'veicolo_id' => ['required', Rule::exists('veicoli', 'id')->where('user_id', $request->user()->id)],
                'localita_partenza' => ['required', 'string', 'max:255'],
                'localita_arrivo' => ['required', 'string', 'max:255'],
                'km' => ['required', 'integer', 'between:0,400'],
            ]);

            $veicolo = $request->user()->veicoli()->findOrFail($data['veicolo_id']);

            $voceSpesa->update([
                'descrizione' => "{$data['localita_partenza']} → {$data['localita_arrivo']} ({$veicolo->targa})",
                'importo' => round($data['km'] * Impostazione::tariffaKm(), 2),
                'localita_partenza' => $data['localita_partenza'],
                'localita_arrivo' => $data['localita_arrivo'],
                'veicolo_id' => $veicolo->id,
                'km' => $data['km'],
            ]);
        } else {
            $maxMb = (int) config('rimborsi.upload_max_mb');

            $data = $request->validate([
                'categoria' => ['required', new Enum(CategoriaSpesa::class)],
                'descrizione' => ['required', 'string', 'max:255'],
                'data' => ['required', 'date', 'before_or_equal:'.$this->dataMassima($rimborso)],
                'importo' => ['required', 'numeric', 'gt:0'],
                'giustificativo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.($maxMb * 1024)],
            ]);

            $giustificativo = $data['giustificativo'] ?? null;
            unset($data['giustificativo']);

            if ($giustificativo) {
                $data['giustificativo_path'] = $giustificativo->store('giustificativi/'.$rimborso->id, 'local');
            }

            $voceSpesa->update($data);
        }

        return redirect()->route('voci-spesa.show', [$rimborso, $voceSpesa])->with('status', 'Voce di spesa aggiornata');
    }

    /**
     * Punto di ingresso per l'azione "Rimuovi" richiesta dall'AC di
     * US-023: la logica reale di rimozione (blocco se è l'ultima voce del
     * rimborso, toast di conferma) è l'oggetto della prossima story
     * (US-024) — stesso pattern "costruisci ora la destinazione, la
     * prossima story ne completa la logica" già usato per le viste
     * placeholder di US-014/017/019.
     */
    public function rimuoviPlaceholder(Request $request, Rimborso $rimborso, VoceSpesa $voceSpesa): View
    {
        $this->autorizzaModifica($request, $rimborso, $voceSpesa);

        return view('voci-spesa.rimuovi-placeholder', [
            'rimborso' => $rimborso,
            'voceSpesa' => $voceSpesa,
        ]);
    }

    private function autorizza(Request $request, Rimborso $rimborso): void
    {
        abort_unless($rimborso->user_id === $request->user()->id, 403);
        abort_unless($rimborso->modificabile(), 404);
    }

    private function autorizzaLettura(Request $request, Rimborso $rimborso, VoceSpesa $voceSpesa): void
    {
        abort_unless($rimborso->user_id === $request->user()->id, 403);
        abort_unless($voceSpesa->rimborso_id === $rimborso->id, 404);
    }

    private function autorizzaModifica(Request $request, Rimborso $rimborso, VoceSpesa $voceSpesa): void
    {
        $this->autorizzaLettura($request, $rimborso, $voceSpesa);
        abort_unless($rimborso->modificabile(), 404);
    }
}
