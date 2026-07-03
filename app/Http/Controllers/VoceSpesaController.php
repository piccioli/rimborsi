<?php

namespace App\Http\Controllers;

use App\Models\Rimborso;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Scelta della modalità di aggiunta di una nuova voce di spesa a un
 * rimborso esistente (US-019): Da documento (riusa il wizard di
 * US-013/014/016/017/020 via `documenti.create?rimborso={id}`), Manuale
 * (US-021, per ora placeholder) e Chilometrico (US-022, per ora
 * placeholder). Disponibile solo al proprietario di un rimborso
 * modificabile — vedi `Rimborso::modificabile()`.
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

    public function manualePlaceholder(Request $request, Rimborso $rimborso): View
    {
        $this->autorizza($request, $rimborso);

        return view('voci-spesa.placeholder', [
            'rimborso' => $rimborso,
            'titolo' => 'Aggiunta spesa manuale',
            'messaggio' => 'Il form per inserire una spesa manuale sarà disponibile a breve (US-021).',
        ]);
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
