<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'string', 'email']]);

        // Risposta identica indipendentemente dal fatto che l'email esista o
        // meno: nessuna enumerazione utenti, come richiesto da US-009.
        Password::sendResetLink($request->only('email'));

        return back()->with('status', 'Se l\'indirizzo email risulta registrato, riceverai a breve un link per reimpostare la password.');
    }
}
