<?php

use App\Http\Controllers\PremiumController;
use Illuminate\Support\Facades\Route;

// Espace partenaire : mise en avant (premium) d'une annonce 
Route::middleware(['auth', '2fa', 'partenaire'])->prefix('partenaire')->group(function () {
    Route::get('/premium', [PremiumController::class, 'index'])->name('premium.index');
    Route::post('/premium', [PremiumController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('premium.store');
});