<?php

use App\Http\Controllers\AnnonceController;
use App\Http\Controllers\PartenaireController;
use Illuminate\Support\Facades\Route;

// Espace partenaire
Route::middleware(['auth', '2fa', 'partenaire'])->prefix('partenaire')->group(function () {
    Route::get('/tableau', [PartenaireController::class, 'tableau'])->name('partenaire.tableau');

    Route::get('/annonces/creer', [AnnonceController::class, 'create'])->name('annonces.create');
    Route::post('/annonces', [AnnonceController::class, 'store'])->name('annonces.store');
    Route::get('/annonces/{annonce}/modifier', [AnnonceController::class, 'edit'])->name('annonces.edit');
    Route::put('/annonces/{annonce}', [AnnonceController::class, 'update'])->name('annonces.update');
    Route::delete('/annonces/{annonce}', [AnnonceController::class, 'destroy'])->name('annonces.destroy');
    Route::delete('/annonces/{annonce}/photos/{photo}', [AnnonceController::class, 'destroyPhoto'])
        ->name('annonces.photos.destroy');
});