<?php

use App\Http\Controllers\Admin\TableauDeBordController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UtilisateurController;

Route::middleware(['auth', '2fa', 'admin'])->prefix('admin')->name('admin.')->group(function () {
Route::get('/', [TableauDeBordController::class, 'index'])->name('tableau');
Route::get('/utilisateurs', [UtilisateurController::class, 'index'])->name('utilisateurs.index');
Route::patch('/utilisateurs/{utilisateur}/suspendre', [UtilisateurController::class, 'suspendre'])->name('utilisateurs.suspendre');
Route::patch('/utilisateurs/{utilisateur}/reactiver', [UtilisateurController::class, 'reactiver'])->name('utilisateurs.reactiver');
});