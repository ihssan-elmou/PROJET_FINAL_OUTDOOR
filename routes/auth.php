<?php

use App\Http\Controllers\Auth\ConnexionController;
use App\Http\Controllers\Auth\InscriptionController;
use App\Http\Controllers\DeuxFacteursController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/inscription', [InscriptionController::class, 'create'])->name('inscription');
    Route::post('/inscription', [InscriptionController::class, 'store'])
        ->middleware('throttle:10,1');

    Route::get('/connexion', [ConnexionController::class, 'create'])->name('connexion');
    Route::post('/connexion', [ConnexionController::class, 'store'])
        ->middleware('throttle:5,1');
});

Route::get('/2fa', [DeuxFacteursController::class, 'show'])->name('2fa.afficher');
Route::post('/2fa', [DeuxFacteursController::class, 'verify'])
    ->middleware('throttle:10,1')
    ->name('2fa.verifier');
Route::post('/2fa/renvoyer', [DeuxFacteursController::class, 'resend'])
    ->middleware('throttle:3,1')
    ->name('2fa.renvoyer');

Route::post('/deconnexion', [ConnexionController::class, 'destroy'])
    ->middleware('auth')
    ->name('deconnexion');