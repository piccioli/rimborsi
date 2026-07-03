<?php

namespace App\Http\Controllers;

use App\Enums\Alimentazione;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

class VeicoloController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'targa' => ['required', 'string', 'max:16'],
            'modello' => ['required', 'string', 'max:255'],
            'alimentazione' => ['required', new Enum(Alimentazione::class)],
        ]);

        $request->user()->veicoli()->create($data);

        return redirect()->route('profilo.edit')->with('status', 'Auto aggiunta.');
    }
}
