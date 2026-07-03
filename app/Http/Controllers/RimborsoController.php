<?php

namespace App\Http\Controllers;

use App\Models\Rimborso;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dettaglio di un rimborso (US-018+). Vista ancora minima (riferimento,
 * motivo, stato, totale, elenco voci): US-025 la completerà con timeline,
 * card "Dati del viaggio" e banner di approfondimenti; le story successive
 * (US-019 in poi) aggiungeranno qui le azioni disponibili per stato/ruolo.
 * Per ora visibile solo al proprietario — l'accesso di Responsabile/
 * Tesoriere sarà aperto quando le rispettive Home (US-028/029) esisteranno.
 */
class RimborsoController extends Controller
{
    public function show(Request $request, Rimborso $rimborso): View
    {
        abort_unless($rimborso->user_id === $request->user()->id, 403);

        $rimborso->load('vociSpesa');

        return view('rimborsi.show', [
            'rimborso' => $rimborso,
            'totale' => $rimborso->vociSpesa->sum('importo'),
        ]);
    }
}
