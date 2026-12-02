<?php

use App\Http\Controllers\Auth\ConnexionController;
use App\Http\Controllers\Auth\InscriptionController;
use App\Http\Controllers\DeuxFacteursController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/inscription', [InscriptionController::class, 'create'])->name('inscription');
    Route::post('/inscription', [InscriptionController::class, 'store']);

    Route::get('/connexion', [ConnexionController::class, 'create'])->name('connexion');
    Route::post('/connexion', [ConnexionController::class, 'store']);
});

Route::get('/2fa', [DeuxFacteursController::class, 'show'])->name('2fa.afficher');
Route::post('/2fa', [DeuxFacteursController::class, 'verify'])->name('2fa.verifier');
Route::post('/2fa/renvoyer', [DeuxFacteursController::class, 'resend'])->name('2fa.renvoyer');

Route::post('/deconnexion', [ConnexionController::class, 'destroy'])
    ->middleware('auth')
    ->name('deconnexion');