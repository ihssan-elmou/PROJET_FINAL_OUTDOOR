<?php

namespace App\Services;

use App\Enums\StatutCaution;
use App\Enums\StatutReservation;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\Utilisateur;
use DomainException;
use Illuminate\Support\Facades\DB;


class CautionService
{
    /** Le partenaire demande de retenir tout ou partie de la caution. */
    public function demanderRetenue(Reservation $reservation, Utilisateur $partenaire, float $montant, string $motif): Reservation
    {
        $montant = round($montant, 2);

        $r = DB::transaction(function () use ($reservation, $partenaire, $montant, $motif) {
            $r = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            $r->load('annonce.objet');

            if ((int) $r->annonce->partenaire_id !== (int) $partenaire->id) {
                throw new DomainException('Cette réservation ne concerne pas vos annonces.');
            }
            if ((float) $r->caution_montant <= 0) {
                throw new DomainException('Cette réservation n\'a pas de caution.');
            }
            if ($r->caution_statut !== StatutCaution::NonDebitee) {
                throw new DomainException('La caution a déjà fait l\'objet d\'une demande ou d\'une décision.');
            }
            if (! in_array($r->statut, [StatutReservation::Confirmee, StatutReservation::Terminee], true)) {
                throw new DomainException('Cette réservation n\'est pas concernée par la caution.');
            }
            if ($r->date_fin->copy()->startOfDay()->gt(today())) {
                throw new DomainException('La location n\'est pas encore terminée.');
            }
            if (now()->gt($r->limiteDemandeRetenue())) {
                throw new DomainException(
                    'Le délai pour demander une retenue est dépassé (jusqu\'au ' . $r->limiteDemandeRetenue()->format('d/m/Y H:i') . ').'
                );
            }
            if ($montant <= 0) {
                throw new DomainException('Le montant demandé doit être supérieur à 0.');
            }
            if ($montant > (float) $r->caution_montant) {
                throw new DomainException('Le montant ne peut pas dépasser la caution (' . number_format((float) $r->caution_montant, 2, ',', ' ') . ' MAD).');
            }

            $r->update([
                'caution_statut' => StatutCaution::EnLitige,
                'caution_montant_demande' => $montant,
                'caution_motif' => $motif,
                'caution_demandee_le'=> now(),
            ]);

            return $r;
        });

        $titre = $r->annonce->titre;
        Notification::envoyer(
            $r->client_id,
            "Le partenaire demande de retenir {$montant} MAD de votre caution pour « {$titre} » : {$motif} L'administrateur va examiner la demande."
        );
        Utilisateur::where('est_admin', true)->pluck('id')->each(
            fn ($id) => Notification::envoyer((int) $id, "Litige de caution à traiter : « {$titre} » ({$montant} MAD demandés).")
        );

        return $r;
    }

    /** L'admin accorde la retenue (totale ou partielle). */
    public function accorder(Reservation $reservation, float $montant, string $motif): Reservation
    {
        $montant = round($montant, 2);

        $r = DB::transaction(function () use ($reservation, $montant, $motif) {
            $r = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($r->caution_statut !== StatutCaution::EnLitige) {
                throw new DomainException('Ce litige n\'est plus en cours.');
            }
            if ($montant <= 0) {
                throw new DomainException('Le montant accordé doit être supérieur à 0 (sinon, refusez la demande).');
            }
            if ($montant > (float) $r->caution_montant_demande) {
                throw new DomainException('Le montant accordé ne peut pas dépasser le montant demandé (' . number_format((float) $r->caution_montant_demande, 2, ',', ' ') . ' MAD).');
            }

            $r->update([
                'caution_statut' => StatutCaution::Retenue,
                'caution_montant_retenu' => $montant,
                'caution_decision_motif' => $motif,
                'caution_traitee_le'=> now(),
            ]);

            return $r;
        });

        $r->load('annonce.objet');
        $titre = $r->annonce->titre;
        Notification::envoyer($r->client_id, "Décision de l'administrateur : {$montant} MAD de votre caution sont retenus pour « {$titre} ». Motif : {$motif}");
        Notification::envoyer($r->annonce->partenaire_id, "Votre demande est accordée : {$montant} MAD de la caution de « {$titre} » sont retenus.");

        return $r;
    }

    /** L'admin refuse la demande : la caution est libérée en entier. */
    public function refuser(Reservation $reservation, string $motif): Reservation
    {
        $r = DB::transaction(function () use ($reservation, $motif) {
            $r = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($r->caution_statut !== StatutCaution::EnLitige) {
                throw new DomainException('Ce litige n\'est plus en cours.');
            }

            $r->update([
                'caution_statut' => StatutCaution::Liberee,
                'caution_montant_retenu' => 0,
                'caution_decision_motif' => $motif,
                'caution_traitee_le' => now(),
            ]);

            return $r;
        });

        $r->load('annonce.objet');
        $titre = $r->annonce->titre;
        Notification::envoyer($r->client_id, "Votre caution pour « {$titre} » est libérée : la demande de retenue a été refusée. Motif : {$motif}");
        Notification::envoyer($r->annonce->partenaire_id, "Votre demande de retenue pour « {$titre} » a été refusée. Motif : {$motif}");

        return $r;
    }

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