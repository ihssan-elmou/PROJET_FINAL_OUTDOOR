<?php

namespace App\Providers;

use App\Models\Notification;
use App\Models\Message;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
{
    // Compteurs de la barre de navigation client.
    View::composer('partials.navbar', function ($vue) {

        if (auth()->check()) {
            $utilisateurId = auth()->id();

            // Nombre de notifications non lues.
            $nbNotificationsNonLues = Notification::where('utilisateur_id', $utilisateurId)
                ->where('lue', false)
                ->count();

            // Nombre de messages reçus et non lus côté client.
            $nbMessagesNonLus = Message::where('client_id', $utilisateurId)
                ->where('expediteur_id', '!=', $utilisateurId)
                ->where('lu', false)
                ->count();
        } else {
            $nbNotificationsNonLues = 0;
            $nbMessagesNonLus = 0;
        }

        $vue->with([
            'nbNotificationsNonLues' => $nbNotificationsNonLues,
            'nbMessagesNonLus' => $nbMessagesNonLus,
        ]);
    });

    // Compteur des messages non lus dans l'espace partenaire.
    View::composer('layouts.partenaire', function ($vue) {

        $nbMessagesNonLusPartenaire = 0;

        if (auth()->check()) {
            $utilisateurId = auth()->id();

            $nbMessagesNonLusPartenaire = Message::where('lu', false)
                ->where('expediteur_id', '!=', $utilisateurId)
                ->whereHas('annonce.objet', function ($query) use ($utilisateurId) {
                    $query->where('proprietaire_id', $utilisateurId);
                })
                ->count();
        }

        $vue->with([
            'nbMessagesNonLusPartenaire' => $nbMessagesNonLusPartenaire,
        ]);
    });
}
}