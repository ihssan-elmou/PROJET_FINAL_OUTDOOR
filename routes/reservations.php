<?php

use App\Http\Controllers\ReservationController;
use App\Http\Controllers\PaiementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa'])->group(function () {

    // Client
    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/annonces/{annonce}/reserver', [ReservationController::class, 'create'])->name('reservations.create');
    Route::post('/annonces/{annonce}/reserver', [ReservationController::class, 'store'])->name('reservations.store');
    Route::get('/annonces/{annonce}/disponibilite', [ReservationController::class, 'disponibilite'])
    ->middleware('throttle:30,1')
    ->name('reservations.disponibilite');
    Route::post('/reservations/{reservation}/annuler', [ReservationController::class, 'annuler']) ->name('reservations.annuler');
    Route::get('/reservations/{reservation}/payer', [PaiementController::class, 'payer'])->name('paiement.payer');
    Route::get('/paiement/{paiement}/retour', [PaiementController::class, 'retour'])->name('paiement.retour');

    // Partenaire : accepter ou refuser
    Route::middleware('partenaire')->prefix('partenaire')->name('partenaire.')->group(function () {
        Route::post('/reservations/{reservation}/confirmer', [ReservationController::class, 'confirmer'])->name('reservations.confirmer');
        Route::post('/reservations/{reservation}/refuser', [ReservationController::class, 'refuser'])->name('reservations.refuser');
        Route::post('/reservations/{reservation}/annuler', [ReservationController::class, 'annulerParPartenaire'])->name('reservations.annuler');
    });

    Route::view('/conditions-location', 'conditions.location')
    ->name('conditions.location');
});