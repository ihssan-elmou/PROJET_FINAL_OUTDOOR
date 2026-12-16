<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\CatalogueController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AccueilController::class, 'index'])->name('accueil');
Route::get('/annonces', [CatalogueController::class, 'index'])->name('annonces.index');
Route::get('/annonces/{annonce}', [CatalogueController::class, 'show'])
    ->whereNumber('annonce')->name('annonces.show');