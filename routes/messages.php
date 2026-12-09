<?php

use App\Http\Controllers\MessageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa'])
    ->prefix('messages')
    ->name('messages.')
    ->group(function () {

    // Compteur AJAX.
    Route::get('/compteur', [MessageController::class, 'compteur'])
    ->name('compteur');

    // Récupérer les nouveaux messages avec AJAX.
Route::get(
    '/annonce/{annonce}/client/{client}/nouveaux',
    [MessageController::class, 'nouveauxMessages']
)->name('nouveaux');

        // Liste des conversations
        Route::get('/', [MessageController::class, 'index'])
            ->name('index');

        // Démarrer une conversation depuis une annonce
        Route::get('/annonce/{annonce}/contacter', [MessageController::class, 'demarrer'])
            ->name('demarrer');

        // Afficher une conversation
        Route::get('/annonce/{annonce}/client/{client}', [MessageController::class, 'show'])
            ->name('show');

        // Envoyer un message
        Route::post('/annonce/{annonce}/client/{client}', [MessageController::class, 'store'])
            ->name('store');
    });