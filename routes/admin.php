<?php

use App\Http\Controllers\Admin\TableauDeBordController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UtilisateurController;
use App\Http\Controllers\Admin\CategorieController;
use App\Http\Controllers\Admin\ParametreController;
use App\Http\Controllers\Admin\CompteBloqueController;
use App\Http\Controllers\Admin\ContestationAvisController;

Route::middleware(['auth', '2fa', 'admin'])->prefix('admin')->name('admin.')->group(function () {
Route::get('/', [TableauDeBordController::class, 'index'])->name('tableau');
Route::get('/utilisateurs', [UtilisateurController::class, 'index'])->name('utilisateurs.index');
Route::patch('/utilisateurs/{utilisateur}/suspendre', [UtilisateurController::class, 'suspendre'])->name('utilisateurs.suspendre');
Route::patch('/utilisateurs/{utilisateur}/reactiver', [UtilisateurController::class, 'reactiver'])->name('utilisateurs.reactiver');
Route::patch('/utilisateurs/{utilisateur}/debloquer', [UtilisateurController::class, 'debloquer'])->name('utilisateurs.debloquer');
Route::get('/categories', [CategorieController::class, 'index'])->name('categories.index');
Route::post('/categories', [CategorieController::class, 'store'])->name('categories.store');
Route::patch('/categories/{categorie}', [CategorieController::class, 'update'])->name('categories.update');
Route::delete('/categories/{categorie}', [CategorieController::class, 'destroy'])->name('categories.destroy');
Route::get('/parametres', [ParametreController::class, 'edit'])->name('parametres.edit');
Route::put('/parametres', [ParametreController::class, 'update'])->name('parametres.update');
Route::put('/parametres/tarifs/{categorie}', [ParametreController::class, 'updateTarif'])->name('parametres.tarifs.update');
Route::get('/comptes-bloques', [CompteBloqueController::class, 'index'])->name('comptes-bloques.index');
Route::get('/avis-contestes', [ContestationAvisController::class, 'index'])->name('avis-contestes.index');
Route::patch('/avis-contestes/{contestation}', [ContestationAvisController::class, 'decider'])->name('avis-contestes.decider');
});