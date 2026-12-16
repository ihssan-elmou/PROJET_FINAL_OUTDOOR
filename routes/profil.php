<?php

use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa'])->group(function () {

    // Profil
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/compteur', [NotificationController::class, 'compteur'])->name('notifications.compteur');
    Route::post('/notifications/lire', [NotificationController::class, 'toutLire'])->name('notifications.toutLire');
    Route::post('/notifications/{notification}/lire', [NotificationController::class, 'lire'])->name('notifications.lire');
});