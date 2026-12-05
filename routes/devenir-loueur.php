<?php

use App\Http\Controllers\DevenirLoueurController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa'])->prefix('devenir-loueur')->group(function () {
    Route::get('/', [DevenirLoueurController::class, 'recapitulatif'])->name('loueur.devenir');
    Route::post('/envoyer', [DevenirLoueurController::class, 'envoyerCode'])->middleware('throttle:3,1')->name('loueur.envoyer');
    Route::get('/code', [DevenirLoueurController::class, 'afficherCode'])->name('loueur.code');
    Route::post('/code', [DevenirLoueurController::class, 'valider'])->middleware('throttle:10,1')->name('loueur.valider');
    Route::get('/succes', [DevenirLoueurController::class, 'succes'])->name('loueur.succes');
});