<?php

namespace App\Http\Controllers;

use App\Enums\RuoloUtente;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Home per ruolo dopo il login (US-009). Le pagine sono ancora dei
 * placeholder: il contenuto reale (liste, filtri, sezioni) è costruito
 * dalle story dedicate US-027 (Utente), US-028 (Responsabile), US-029
 * (Tesoriere) — questo controller esiste già per fornire la destinazione
 * del redirect basato sul ruolo e il titolo corretto di ciascuna Home.
 */
class HomeController extends Controller
{
    public function utente(Request $request): View
    {
        abort_unless($request->user()->role === RuoloUtente::Utente, 403);

        return view('home.utente');
    }

    public function responsabile(Request $request): View
    {
        abort_unless($request->user()->role === RuoloUtente::Responsabile, 403);

        return view('home.responsabile');
    }

    public function tesoriere(Request $request): View
    {
        abort_unless($request->user()->role === RuoloUtente::Tesoriere, 403);

        return view('home.tesoriere');
    }
}
