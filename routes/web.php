<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfiloController;
use App\Http\Controllers\RimborsoController;
use App\Http\Controllers\VeicoloController;
use App\Http\Controllers\VoceSpesaController;
use App\Support\HomeRedirect;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect(auth()->check() ? HomeRedirect::path(auth()->user()) : route('login'));
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/rimborsi', [HomeController::class, 'utente'])->name('rimborsi.index');
    Route::get('/approvazioni', [HomeController::class, 'responsabile'])->name('approvazioni.index');
    Route::get('/pagamenti', [HomeController::class, 'tesoriere'])->name('pagamenti.index');

    Route::get('/profilo', [ProfiloController::class, 'edit'])->name('profilo.edit');
    Route::put('/profilo', [ProfiloController::class, 'update'])->name('profilo.update');

    Route::post('/profilo/veicoli', [VeicoloController::class, 'store'])->name('veicoli.store');

    Route::get('/rimborsi/nuovo', [DocumentoController::class, 'create'])->name('documenti.create');
    Route::post('/rimborsi/nuovo', [DocumentoController::class, 'store'])->name('documenti.store');
    Route::get('/rimborsi/nuovo/conferma', [DocumentoController::class, 'conferma'])->name('documenti.conferma');
    Route::get('/rimborsi/nuovo/anteprima', [DocumentoController::class, 'anteprima'])->name('documenti.anteprima');
    Route::post('/rimborsi/nuovo/analisi', [DocumentoController::class, 'avviaAnalisi'])->name('documenti.analisi.avvia');
    Route::get('/rimborsi/nuovo/analisi', [DocumentoController::class, 'analisi'])->name('documenti.analisi');
    Route::post('/rimborsi/nuovo/analisi/esegui', [DocumentoController::class, 'eseguiAnalisi'])->name('documenti.analisi.esegui');
    Route::get('/rimborsi/nuovo/revisione', [DocumentoController::class, 'revisione'])->name('documenti.revisione');
    Route::post('/rimborsi/nuovo/revisione', [DocumentoController::class, 'confermaRevisione'])->name('documenti.revisione.conferma');
    Route::get('/rimborsi/nuovo/prossimo-passo', [DocumentoController::class, 'prossimoPasso'])->name('documenti.prossimo-passo');
    Route::post('/rimborsi/nuovo/crea', [DocumentoController::class, 'creaRimborso'])->name('documenti.crea-rimborso');
    Route::post('/rimborsi/nuovo/aggiungi-spesa', [DocumentoController::class, 'aggiungiSpesa'])->name('documenti.aggiungi-spesa');

    Route::get('/rimborsi/{rimborso}', [RimborsoController::class, 'show'])->whereNumber('rimborso')->name('rimborsi.show');

    Route::get('/rimborsi/{rimborso}/nuova-spesa', [VoceSpesaController::class, 'create'])->whereNumber('rimborso')->name('voci-spesa.scegli-modalita');
    Route::get('/rimborsi/{rimborso}/nuova-spesa/manuale', [VoceSpesaController::class, 'manuale'])->whereNumber('rimborso')->name('voci-spesa.manuale');
    Route::post('/rimborsi/{rimborso}/nuova-spesa/manuale', [VoceSpesaController::class, 'storeManuale'])->whereNumber('rimborso')->name('voci-spesa.manuale.store');
    Route::get('/rimborsi/{rimborso}/nuova-spesa/km', [VoceSpesaController::class, 'km'])->whereNumber('rimborso')->name('voci-spesa.km');
    Route::post('/rimborsi/{rimborso}/nuova-spesa/km', [VoceSpesaController::class, 'storeKm'])->whereNumber('rimborso')->name('voci-spesa.km.store');

    Route::get('/rimborsi/{rimborso}/voci/{voceSpesa}', [VoceSpesaController::class, 'show'])->whereNumber(['rimborso', 'voceSpesa'])->name('voci-spesa.show');
    Route::get('/rimborsi/{rimborso}/voci/{voceSpesa}/giustificativo', [VoceSpesaController::class, 'giustificativo'])->whereNumber(['rimborso', 'voceSpesa'])->name('voci-spesa.giustificativo');
    Route::get('/rimborsi/{rimborso}/voci/{voceSpesa}/modifica', [VoceSpesaController::class, 'modifica'])->whereNumber(['rimborso', 'voceSpesa'])->name('voci-spesa.modifica');
    Route::put('/rimborsi/{rimborso}/voci/{voceSpesa}', [VoceSpesaController::class, 'update'])->whereNumber(['rimborso', 'voceSpesa'])->name('voci-spesa.update');
    Route::get('/rimborsi/{rimborso}/voci/{voceSpesa}/rimuovi', [VoceSpesaController::class, 'rimuoviPlaceholder'])->whereNumber(['rimborso', 'voceSpesa'])->name('voci-spesa.rimuovi-placeholder');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
