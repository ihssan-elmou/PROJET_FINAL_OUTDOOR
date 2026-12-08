<?php

use App\Http\Controllers\FavoriController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa'])->group(function () {
    Route::get('/favoris', [FavoriController::class, 'index'])->name('favoris.index');
    Route::post('/annonces/{annonce}/favori', [FavoriController::class, 'basculer'])->name('favoris.basculer');
});