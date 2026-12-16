<?php

use App\Http\Controllers\SuiviController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa'])->group(function () {
    Route::get('/suivis', [SuiviController::class, 'index'])->name('suivis.index');
    Route::post('/partenaires/{partenaire}/suivre', [SuiviController::class, 'basculer'])
        ->whereNumber('partenaire')
        ->name('suivis.basculer');
});