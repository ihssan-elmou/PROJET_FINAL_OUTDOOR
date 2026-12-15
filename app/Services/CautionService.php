<?php

namespace App\Services;

use App\Enums\StatutCaution;
use App\Enums\StatutReservation;
use App\Models\Notification;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;


class CautionService
{
    public function __construct(private PaiementService $paiements)
    {
    }

    /** Libère les cautions dont le délai de réclamation est écoulé. Renvoie le nombre de cautions libérées. */
    public function libererAutomatiquement(): int
    {
        $nb = 0;

        Reservation::where('caution_statut', StatutCaution::NonDebitee)
            // Ancien mécanisme conservé : une réclamation partenaire ouverte bloque la libération
            ->whereDoesntHave('reclamations', fn ($q) => $q->where('espace_auteur', 'partenaire')
                ->where('statut', '!=', 'cloturee')
                ->whereNotNull('date_limite_reponse'))
            ->where('caution_montant', '>', 0)
            ->whereIn('statut', [StatutReservation::Confirmee, StatutReservation::Terminee])
            ->whereDate('date_fin', '<=', today())
            ->with('annonce.objet')
            ->chunkById(100, function ($lot) use (&$nb) {
                foreach ($lot as $r) {
                    if ($r->limiteReclamation()->isFuture()) {
                        continue;
                    }

                    try {
                        if (! $this->liberer($r)) {
                            continue;   // une réclamation vient d'être déposée : on n'y touche pas
                        }
                    } catch (\Throwable $e) {
                        report($e);     // la passerelle a échoué : réessayé à la prochaine exécution (toutes les heures)
                        continue;
                    }

                    $nb++;
                    $titre = $r->annonce->titre;
                    Notification::envoyer($r->client_id, "Le blocage de votre caution pour « {$titre} » est levé : aucune réclamation n'a été déposée. Selon votre banque, il peut mettre quelques jours à disparaître de votre compte.");
                    Notification::envoyer($r->annonce->partenaire_id, "La caution de « {$titre} » est libérée : le délai de réclamation est écoulé.");
                }
            });

        return $nb;
    }

    
    public function liberer(Reservation $reservation): bool
    {
        return DB::transaction(function () use ($reservation) {
            $r = Reservation::whereKey($reservation->id)->lockForUpdate()->first();

            if (! $r || $r->caution_statut !== StatutCaution::NonDebitee) {
                return false;
            }

            $this->paiements->libererCaution($r);

            $r->update(['caution_statut' => StatutCaution::Liberee, 'caution_traitee_le' => now()]);

            return true;
        });
    }

    
    public function bloquerPourLitige(Reservation $reservation): bool
    {
        return DB::transaction(function () use ($reservation) {
            $r = Reservation::whereKey($reservation->id)->lockForUpdate()->first();

            if (! $r || $r->caution_statut !== StatutCaution::NonDebitee) {
                return false;
            }

            $r->update(['caution_statut' => StatutCaution::EnLitige]);

            return true;
        });
    }

    /** Réclamation rejetée : la caution redevient libérable par la commande horaire. */
    public function rouvrir(Reservation $reservation): bool
    {
        return Reservation::whereKey($reservation->id)
            ->where('caution_statut', StatutCaution::EnLitige)
            ->update(['caution_statut' => StatutCaution::NonDebitee]) === 1;
    }
}