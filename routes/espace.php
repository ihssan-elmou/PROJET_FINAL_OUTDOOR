<?php

use App\Http\Controllers\EspaceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa'])->post('/espace/{espace}', [EspaceController::class, 'basculer'])
    ->whereIn('espace', ['client', 'partenaire'])
    ->name('espace.basculer');