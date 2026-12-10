<?php

use App\Http\Controllers\ReclamationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa'])->group(function () {
    Route::get('/reclamations', [ReclamationController::class, 'index'])->name('reclamations.index');
    Route::get('/reservations/{reservation}/reclamation', [ReclamationController::class, 'create'])->name('reclamations.create');
    Route::post('/reservations/{reservation}/reclamation', [ReclamationController::class, 'store'])->name('reclamations.store');
});