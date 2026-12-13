<?php

use App\Http\Controllers\EtatDesLieuxController;
use App\Http\Controllers\ReclamationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa'])->group(function () {
    Route::get('/reservations/{reservation}/etat-des-lieux', [EtatDesLieuxController::class, 'show'])->name('etats.show');
    Route::post('/reservations/{reservation}/etat-des-lieux', [EtatDesLieuxController::class, 'store'])->name('etats.store');
    Route::post('/reservations/{reservation}/etat-des-lieux/{etat}', [EtatDesLieuxController::class, 'repondre'])->name('etats.repondre');
    Route::post('/reclamations/{reclamation}/repondre', [ReclamationController::class, 'repondre'])->name('reclamations.repondre');
    Route::get('/reclamations', [ReclamationController::class, 'index'])->name('reclamations.index');
    Route::get('/reservations/{reservation}/reclamation', [ReclamationController::class, 'create'])->name('reclamations.create');
    Route::post('/reservations/{reservation}/reclamation', [ReclamationController::class, 'store'])->name('reclamations.store');
});
