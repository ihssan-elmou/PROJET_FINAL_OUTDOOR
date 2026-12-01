<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\AnnonceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AccueilController::class, 'index'])->name('accueil');
Route::get('/annonces', [AnnonceController::class, 'index'])->name('annonces.index');
Route::get('/annonces/{annonce}', [AnnonceController::class, 'show'])
    ->whereNumber('annonce')->name('annonces.show');