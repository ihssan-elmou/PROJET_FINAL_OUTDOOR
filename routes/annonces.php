<?php

use App\Http\Controllers\AnnonceController;
use App\Http\Controllers\DisponibiliteController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PartenaireController;
use App\Http\Controllers\PartenaireReservationController;
use Illuminate\Support\Facades\Route;

// Espace partenaire
Route::middleware(['auth', '2fa', 'partenaire'])
    ->prefix('partenaire')
    ->group(function () {

        // Tableau de bord
        Route::get('/tableau', [PartenaireController::class, 'tableau'])
            ->name('partenaire.tableau');

        // Réservations reçues, fiches clients, historique
        Route::get('/reservations', [PartenaireReservationController::class, 'index'])
            ->name('partenaire.reservations');

        Route::get('/fiches-clients', [PartenaireReservationController::class, 'fichesClients'])
            ->name('partenaire.fiches-clients');

            Route::get('/fiches-clients/{client}', [PartenaireReservationController::class, 'ficheClient'])
    ->whereNumber('client')
    ->name('partenaire.fiches-clients.show');

        Route::get('/historique', [PartenaireReservationController::class, 'historique'])
            ->name('partenaire.historique');

        // Messagerie partenaire
        Route::get('/messages', [MessageController::class, 'index'])
            ->name('partenaire.messages');

        // Compteur AJAX des messages non lus du partenaire.
        Route::get('/messages/compteur', [MessageController::class, 'compteurPartenaire'])
            ->name('partenaire.messages.compteur');

        // Récupérer les nouveaux messages avec AJAX
        Route::get(
            '/messages/annonce/{annonce}/client/{client}/nouveaux',
            [MessageController::class, 'nouveauxMessages']
        )->name('partenaire.messages.nouveaux');

        // Envoyer un message
        Route::post('/messages/annonce/{annonce}/client/{client}', [MessageController::class, 'store'])
            ->name('partenaire.messages.store');

        // Gestion des annonces
        Route::get('/annonces/creer', [AnnonceController::class, 'create'])
            ->name('annonces.create');

        Route::post('/annonces', [AnnonceController::class, 'store'])
            ->name('annonces.store');

        Route::get('/annonces/{annonce}/modifier', [AnnonceController::class, 'edit'])
            ->name('annonces.edit');

        Route::put('/annonces/{annonce}', [AnnonceController::class, 'update'])
            ->name('annonces.update');

        Route::delete('/annonces/{annonce}', [AnnonceController::class, 'destroy'])
            ->name('annonces.destroy');

        Route::delete('/annonces/{annonce}/photos/{photo}', [AnnonceController::class, 'destroyPhoto'])
            ->name('annonces.photos.destroy');

        // Disponibilités (jours de la semaine) d'une annonce
        Route::get('/annonces/{annonce}/disponibilites', [DisponibiliteController::class, 'edit'])
            ->name('disponibilites.edit');

        Route::put('/annonces/{annonce}/disponibilites', [DisponibiliteController::class, 'update'])
            ->name('disponibilites.update');
    });