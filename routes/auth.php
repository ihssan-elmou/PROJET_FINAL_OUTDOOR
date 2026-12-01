<?php

use App\Http\Controllers\Auth\ConnexionController;
use App\Http\Controllers\Auth\InscriptionController;
use App\Http\Controllers\DeuxFacteursController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/inscription', [InscriptionController::class, 'create'])->name('inscription');
    Route::post('/inscription', [InscriptionController::class, 'store']);
    Route::get('/connexion', [ConnexionController::class, 'create'])->name('login');
    Route::post('/connexion', [ConnexionController::class, 'store']);
});
Route::get('/2fa', [DeuxFacteursController::class, 'show'])->name('2fa.show');
Route::post('/2fa', [DeuxFacteursController::class, 'verify'])->name('2fa.verify');
Route::post('/deconnexion', [ConnexionController::class, 'destroy'])->name('deconnexion');