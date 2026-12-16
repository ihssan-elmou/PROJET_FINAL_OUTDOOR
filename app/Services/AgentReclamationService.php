<?php

namespace App\Services;

use App\Enums\StatutCaution;
use App\Models\Notification;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Models\Reclamation;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;

/** L'agent : il décide les réclamations et applique l'argent. */
class AgentReclamationService
{
    public const DELAI_REPONSE_HEURES = 48;

    public function __construct(private PaiementService $paiements, private CautionService $cautions)
    {
    }

    public function plafond(Reservation $reservation, string $espace, string $motif): float
    {
        return $espace === 'partenaire'
            ? (float) $reservation->caution_montant
            : round((float) $reservation->prix_total * $this->pourcentageMax($motif) / 100, 2);
    }

    /** Part maximale du prix qu'un client peut récupérer, réglée par l'admin. */
    public function pourcentageMax(string $motif): int
    {
        // materiel_manquant -> reclamation_manquant_pct
        return Parametre::valeur('reclamation_' . str_replace('materiel_', '', $motif) . '_pct');
    }

    /** Traite les réclamations acceptées ou dont le délai de réponse est écoulé. */
    public function traiter(): int
    {
        $ids = Reclamation::where('statut', '!=', 'cloturee')
            ->where(fn ($q) => $q->where('reponse', 'acceptee')
                ->orWhere('date_limite_reponse', '<=', now()))
            ->pluck('id');

        $nb = 0;
        foreach ($ids as $id) {
            try {
                $nb += $this->decider($id) ? 1 : 0;
            } catch (\Throwable $e) {
                report($e); // sera réessayée au prochain passage
            }
        }

        return $nb;
    }

    public function decider(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $r = Reclamation::whereKey($id)->lockForUpdate()->first();
            if (! $r || $r->statut === 'cloturee') {
                return false;
            }

            $reservation = Reservation::whereKey($r->reservation_id)->lockForUpdate()->firstOrFail();
            $etats = $reservation->etatsDesLieux()->where('reponse', 'valide')->get()->keyBy('moment');

            [$acceptee, $motif] = RegleReclamation::decider(
                $r->espace_auteur,
                $r->motif,
                $r->reponse,
                $etats->get('depart')?->only(['endommage', 'manquant', 'non_conforme']),
                $etats->get('retour')?->only(['endommage', 'manquant', 'non_conforme'])
            );

            $montant = 0.0;
            if ($acceptee) {
                if ($r->espace_auteur === 'partenaire') {
                    $montant = $this->retenirCaution($reservation, (float) $r->montant_demande, $motif);

                    if ($montant <= 0) {
                        $motif .= " Mais le blocage de la caution a expiré : aucun montant n'a pu être retenu.";
                    }
                } else {
                    $montant = $this->rembourserClient($reservation, (float) $r->montant_demande);
                }
            }

            $r->update([
                'statut'          => 'cloturee',
                'montant_accorde' => $montant,
                'reponse_admin'   => $motif,
            ]);

            // Réclamation du partenaire rejetée : la caution redevient libérable.
            if (! $acceptee && $r->espace_auteur === 'partenaire') {
                $this->cautions->rouvrir($reservation);
            }

            $message = 'Réclamation ' . ($acceptee ? "acceptée ({$montant} MAD). " : 'rejetée. ') . $motif;
            foreach ([$reservation->client_id, $reservation->annonce->partenaire_id] as $destinataire) {
                Notification::envoyer((int) $destinataire, $message);
            }

            return true;
        });
    }

    /**
     * Retient tout ou partie de la caution : capture le blocage bancaire puis note la décision.
     * Renvoie le montant retenu (0 si le blocage a expiré avant la décision).
     */
    private function retenirCaution(Reservation $reservation, float $montant, string $motif): float
    {
        $statutsRetenables = [StatutCaution::NonDebitee, StatutCaution::EnLitige];

        if (! in_array($reservation->caution_statut, $statutsRetenables, true)) {
            return 0.0;
        }

        $montant = min($montant, (float) $reservation->caution_montant);

        // Une erreur de la passerelle remonte : la transaction est annulée et l'agent réessaiera.
        $capture = $this->paiements->capturerCaution($reservation, $montant);

        if ($capture <= 0) {
            $reservation->update([
                'caution_statut'         => StatutCaution::Liberee,
                'caution_decision_motif' => "Le blocage bancaire a expiré avant la décision : rien à capturer.",
                'caution_traitee_le'     => now(),
            ]);

            return 0.0;
        }

        $reservation->update([
            'caution_statut'         => StatutCaution::Retenue,
            'caution_montant_retenu' => $capture,
            'caution_decision_motif' => $motif,
            'caution_traitee_le'     => now(),
        ]);

        return $capture;
    }

    private function rembourserClient(Reservation $reservation, float $montant): float
    {
        $paiement = Paiement::where('reservation_id', $reservation->id)
            ->where('type', 'location')->where('statut', 'paye')->first();

        if (! $paiement || (float) $paiement->montant <= 0) {
            return 0.0;
        }

        // PaiementService attend un pourcentage entier (arrondi vers le bas)
        $pourcentage = (int) min(100, floor($montant / (float) $paiement->montant * 100 + 0.0001));

        return $this->paiements->rembourser($reservation, $pourcentage);
    }
}
