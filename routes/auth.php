<?php

use App\Http\Controllers\Auth\ConnexionController;
use App\Http\Controllers\Auth\InscriptionController;
use App\Http\Controllers\DeuxFacteursController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\MotDePasseController;

Route::middleware('guest')->group(function () {
    Route::get('/inscription', [InscriptionController::class, 'create'])->name('inscription');
    Route::post('/inscription', [InscriptionController::class, 'store'])
        ->middleware('throttle:10,1');

    Route::get('/connexion', [ConnexionController::class, 'create'])->name('connexion');
    Route::post('/connexion', [ConnexionController::class, 'store'])
        ->middleware('throttle:5,1');
    Route::get('/mot-de-passe-oublie', [MotDePasseController::class, 'demande'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [MotDePasseController::class, 'envoyer'])
        ->middleware('throttle:3,1')
        ->name('password.email');
    Route::get('/reinitialiser-mot-de-passe/{token}', [MotDePasseController::class, 'formulaire'])->name('password.reset');
    Route::post('/reinitialiser-mot-de-passe', [MotDePasseController::class, 'reinitialiser'])
        ->middleware('throttle:5,1')
        ->name('password.update');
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