<?php

namespace App\Services;

use App\Enums\StatutCaution;
use App\Enums\StatutReservation;
use App\Models\Notification;
use App\Models\Reservation;


class CautionService
{
     
    /** Libère les cautions sans demande une fois le délai écoulé. Renvoie le nombre de cautions libérées. */
    public function libererAutomatiquement(): int
    {
        $nb = 0;

        Reservation::where('caution_statut', StatutCaution::NonDebitee)
            // La caution reste bloquée tant qu'une réclamation du partenaire est ouverte
            ->whereDoesntHave('reclamations', fn ($q) => $q->where('espace_auteur', 'partenaire')
                ->where('statut', '!=', 'cloturee')
                ->whereNotNull('date_limite_reponse'))
            ->where('caution_montant', '>', 0)
            ->whereIn('statut', [StatutReservation::Confirmee, StatutReservation::Terminee])
            ->whereDate('date_fin', '<=', today())
            ->with('annonce.objet')
            ->chunkById(100, function ($lot) use (&$nb) {
                foreach ($lot as $r) {
                    if ($r->limiteDemandeRetenue()->isFuture()) {
                        continue;
                    }

                    // Mise à jour conditionnelle : si le partenaire vient de faire une demande, on n'écrase rien.
                    $modifiees = Reservation::whereKey($r->id)
                        ->where('caution_statut', StatutCaution::NonDebitee)
                        ->update(['caution_statut' => StatutCaution::Liberee, 'caution_traitee_le' => now()]);

                    if ($modifiees === 1) {
                        $nb++;
                        $titre = $r->annonce->titre;
                        Notification::envoyer($r->client_id, "Votre caution pour « {$titre} » est libérée : aucune retenue n'a été demandée.");
                        Notification::envoyer($r->annonce->partenaire_id, "La caution de « {$titre} » est libérée : le délai pour demander une retenue est écoulé.");
                    }
                }
            });

        return $nb;
    }
}