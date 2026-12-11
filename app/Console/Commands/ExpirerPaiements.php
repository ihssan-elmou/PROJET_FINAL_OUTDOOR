<?php

namespace App\Console\Commands;

use App\Enums\StatutReservation;
use App\Models\Notification;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Services\PaiementService;
use Illuminate\Console\Command;

class ExpirerPaiements extends Command
{
    protected $signature = 'paiements:expirer';
    protected $description = 'Annule les reservations confirmees non payees dans le delai et libere les dates';

    public function handle(PaiementService $paiements): int
    {
        $limite = now()->subHours((int) Parametre::valeur('paiement_delai_heures'));
        $nb = 0;

        $enAttente = Paiement::where('type', 'location')
            ->where('statut', 'en_attente')
            ->where('created_at', '<=', $limite)
            ->with('reservation.annonce')
            ->get();

        foreach ($enAttente as $paiement) {
            $reservation = $paiement->reservation;

            if (! $reservation || $reservation->statut !== StatutReservation::Confirmee) {
                continue;
            }

            // Annulation par le systeme : ne compte pas comme une annulation du client (paliers).
            $reservation->update([
                'statut'          => StatutReservation::Annulee,
                'tardive'         => false,
                'etait_confirmee' => false,
                'date_annulation' => now(),
            ]);
            $paiements->marquerEchoue($paiement);

            $titre = $reservation->annonce->titre;
            Notification::envoyer($reservation->client_id, "Votre réservation pour « {$titre} » a été annulée : elle n'a pas été payée dans le délai.");
            Notification::envoyer($reservation->annonce->partenaire_id, "La réservation de « {$titre} » a été annulée : le client n'a pas payé dans le délai. Les dates sont libérées.");

            $nb++;
        }

        $this->info("$nb réservation(s) annulée(s) faute de paiement.");

        return self::SUCCESS;
    }
}