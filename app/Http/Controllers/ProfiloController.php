<?php

namespace App\Http\Controllers;

use App\Rules\Iban;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfiloController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profilo.edit', [
            'user' => $request->user(),
            'veicoli' => $request->user()->veicoli()->latest()->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'telefono' => ['nullable', 'string', 'max:30'],
            'istituto_bancario' => ['nullable', 'string', 'max:255'],
            'iban' => ['nullable', 'string', 'max:34', new Iban],
        ]);

        $request->user()->update($data);

        return redirect()->route('profilo.edit')->with('status', 'Profilo aggiornato.');
    }
}
