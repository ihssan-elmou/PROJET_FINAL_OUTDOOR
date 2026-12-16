<?php

namespace App\Services;

use App\Enums\StatutReservation;
use App\Models\Notification;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Models\Reservation;
use App\Notifications\PaiementRecu;
use App\Services\Paiement\PasserelleCaution;
use App\Services\Paiement\PasserellePaiement;
use App\Services\Paiement\SimuleCautionPasserelle;
use App\Services\Paiement\SimulePasserelle;
use App\Services\Paiement\YouCanPayPasserelle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaiementService
{
    private PasserellePaiement $passerelle;
    private PasserelleCaution $passerelleCaution;

    public function __construct(?PasserellePaiement $passerelle = null, ?PasserelleCaution $passerelleCaution = null)
    {
        $this->passerelle = $passerelle ?? (config('services.paiement.passerelle') === 'youcanpay'
            ? new YouCanPayPasserelle()
            : new SimulePasserelle());

        // Tant qu'aucune vraie passerelle ne sait bloquer une caution, on utilise la simulation.
        $this->passerelleCaution = $passerelleCaution ?? new SimuleCautionPasserelle();
    }

    /** Vrai si la passerelle est la passerelle simulée (tests, démo). */
    public function estSimule(): bool
    {
        return $this->passerelle instanceof SimulePasserelle;
    }

    /** Rembourse une transaction (utilisé par le premium quand l'annonce n'est plus éligible). */
    public function rembourserTransaction(string $reference, float $montant): void
    {
        $this->passerelle->rembourser($reference, $montant);
    }

    /** R18 : débit à la confirmation du partenaire (paiement simulé). */
    public function debiter(Reservation $reservation): Paiement
    {
        $existant = Paiement::where('reservation_id', $reservation->id)
            ->where('type', 'location')
            ->first();
        if ($existant) {
            return $existant; // évite un double débit
        }

        $montant    = (float) $reservation->prix_total;
        $commission = round($montant * Parametre::valeur('commission_pct') / 100, 2);

        return Paiement::create([
            'reservation_id' => $reservation->id,
            'annonce_id'     => $reservation->annonce_id,
            'type'           => 'location',
            'montant'        => $montant,
            'commission'     => $commission,
            'net_partenaire' => round($montant - $commission, 2),
            'statut'         => 'paye',
            'reference'      => $this->passerelle->encaisser($reservation, $montant),
            'date_paiement'  => now(),
        ]);
    }

    /**
     * Paiement simulé : tout de suite, avec blocage de la caution.
     * Vraie passerelle : on prépare un paiement en attente (la caution n'est pas encore bloquée).
     *
     * @throws \App\Exceptions\CautionPaiementException si la banque refuse le blocage de la caution :
     *         rien n'est alors débité (transaction annulée).
     */
    public function declencher(Reservation $reservation): Paiement
    {
        if (! $this->estSimule()) {
            return $this->preparer($reservation);
        }

        return DB::transaction(function () use ($reservation) {
            $paiement = $this->debiter($reservation);
            $this->autoriserCaution($reservation);

            return $paiement;
        });
    }

    /** Crée le paiement « en attente » : le client le règle ensuite sur la page de paiement. */
    public function preparer(Reservation $reservation): Paiement
    {
        $existant = Paiement::where('reservation_id', $reservation->id)
            ->where('type', 'location')
            ->first();
        if ($existant) {
            return $existant;
        }

        $montant    = (float) $reservation->prix_total;
        $commission = round($montant * Parametre::valeur('commission_pct') / 100, 2);

        return Paiement::create([
            'reservation_id' => $reservation->id,
            'annonce_id'     => $reservation->annonce_id,
            'type'           => 'location',
            'montant'        => $montant,
            'commission'     => $commission,
            'net_partenaire' => round($montant - $commission, 2),
            'statut'         => 'en_attente',
            'reference'      => 'PAY-' . strtoupper(Str::random(10)),
        ]);
    }

    /** Le client a payé : on enregistre la transaction de la passerelle. */
    public function marquerPaye(Paiement $paiement, string $transactionId): Paiement
    {
        if ($paiement->statut === 'paye') {
            return $paiement;   // évite un double traitement
        }

        $paiement->update([
            'statut'         => 'paye',
            'transaction_id' => $transactionId,
            'date_paiement'  => now(),
        ]);

        return $paiement;
    }

    public function marquerEchoue(Paiement $paiement): void
    {
        if ($paiement->statut === 'en_attente') {
            $paiement->update(['statut' => 'echoue']);
        }
    }

    /** 100 % à 7 jours ou plus, 50 % de 2 à 6 jours, 0 % en dessous. */
    public function pourcentageClient(Reservation $reservation): int
    {
        $jours = today()->diffInDays($reservation->date_debut->copy()->startOfDay(), false);

        return match (true) {
            $jours >= Parametre::valeur('remboursement_total_jours')   => 100,
            $jours >= Parametre::valeur('remboursement_partiel_jours') => Parametre::valeur('remboursement_partiel_pct'),
            default                                                    => 0,
        };
    }

    /** Rembourse un pourcentage du paiement. Renvoie le montant remboursé (0 si rien à rembourser). */
    public function rembourser(Reservation $reservation, int $pourcentage): float
    {
        $paiement = Paiement::where('reservation_id', $reservation->id)
            ->where('type', 'location')
            ->where('statut', 'paye')
            ->first();

        if (! $paiement || $pourcentage <= 0) {
            return 0.0;
        }

        $montant = round((float) $paiement->montant * $pourcentage / 100, 2);
        $this->passerelle->rembourser($paiement->transaction_id ?? $paiement->reference, $montant);

        // La commission ne porte que sur la part que le partenaire garde.
        $total = (float) $paiement->montant;
        $partGardee = $total > 0 ? ($total - $montant) / $total : 0;

        $paiement->update([
            'montant_rembourse' => $montant,
            'statut'            => $pourcentage >= 100 ? 'rembourse' : 'rembourse_partiel',
            'commission'        => round((float) $paiement->commission * $partGardee, 2),
            'net_partenaire'    => round((float) $paiement->net_partenaire * $partGardee, 2),
        ]);

        return $montant;
    }

    
    //  Caution : blocage (préautorisation), libération, capture
    

    /** Le blocage de caution encore actif de la réservation, s'il existe. */
    public function cautionBloquee(Reservation $reservation): ?Paiement
    {
        return Paiement::where('reservation_id', $reservation->id)
            ->where('type', 'caution')
            ->where('statut', 'autorise')
            ->first();
    }

    /**
     * Bloque la caution sur la carte du client (sans la débiter).
     * Renvoie null si l'annonce n'a pas de caution.
     *
     * @throws \App\Exceptions\CautionPaiementException si la banque refuse
     */
    public function autoriserCaution(Reservation $reservation): ?Paiement
    {
        $montant = (float) $reservation->caution_montant;
        if ($montant <= 0) {
            return null;
        }

        $existant = Paiement::where('reservation_id', $reservation->id)->where('type', 'caution')->first();
        if ($existant) {
            return $existant; // évite un double blocage
        }

        $autorisation = $this->passerelleCaution->autoriser($reservation, $montant);

        return Paiement::create([
            'reservation_id'         => $reservation->id,
            'annonce_id'             => $reservation->annonce_id,
            'type'                   => 'caution',
            'montant'                => $montant,
            'commission'             => 0,      // aucune commission sur une caution
            'net_partenaire'         => 0,      // sera égal au montant retenu si le partenaire l'obtient
            'statut'                 => 'autorise',
            'reference'              => $autorisation->reference,
            'date_paiement'          => now(),
            'autorisation_expire_le' => $autorisation->expireLe,
        ]);
    }

    /**
     * Lève le blocage : le client n'a jamais été débité.
     * Si le blocage a déjà expiré, il n'y a rien à annuler auprès de la passerelle.
     * Une erreur de la passerelle remonte : l'appelant réessaiera plus tard.
     */
    public function libererCaution(Reservation $reservation): void
    {
        $blocage = $this->cautionBloquee($reservation);
        if (! $blocage) {
            return;
        }

        if ($blocage->autorisation_expire_le?->isPast()) {
            $blocage->update(['statut' => 'expire']);

            return;
        }

        $this->passerelleCaution->annuler($blocage);
        $blocage->update(['statut' => 'annule', 'montant_rembourse' => $blocage->montant]);
    }

    /**
     * Débite tout ou partie de la caution (retenue acceptée). Renvoie le montant réellement capturé.
     *
     *  - Aucun blocage (ancienne réservation, ou vraie passerelle sans préautorisation) : la décision
     *    seule compte, on renvoie le montant plafonné à la caution (comportement d'avant).
     *  - Blocage expiré : rien à capturer, on renvoie 0.
     *  - Passerelle sans capture partielle : on capture tout, puis on rend la différence au client.
     */
    public function capturerCaution(Reservation $reservation, float $montant): float
    {
        $montant = round(max(0.0, min($montant, (float) $reservation->caution_montant)), 2);

        $blocage = $this->cautionBloquee($reservation);
        if (! $blocage) {
            return $montant;
        }

        if ($blocage->autorisation_expire_le?->isPast()) {
            $blocage->update(['statut' => 'expire']);

            return 0.0;
        }

        $total   = (float) $blocage->montant;
        $montant = min($montant, $total);

        if ($montant >= $total || $this->passerelleCaution->supporteCapturePartielle()) {
            $this->passerelleCaution->capturer($blocage, $montant);
        } else {
            $this->passerelleCaution->capturer($blocage, $total);
            $this->passerelleCaution->rembourser($blocage, round($total - $montant, 2));
        }

        $blocage->update([
            'statut'            => 'capture',
            'montant_capture'   => $montant,
            'montant_rembourse' => round($total - $montant, 2),
            'net_partenaire'    => $montant,   // montant à reverser au partenaire
        ]);

        return $montant;
    }

    /**
     * Point unique pour enregistrer un paiement réussi (page de retour ET webhook).
     * Retourne 'paye', 'deja' (déjà traité) ou 'rembourse' (réservation annulée entre-temps,
     * ou annonce premium devenue non éligible).
     */
    public function enregistrerPaiementRecu(Paiement $paiement, string $transactionId): string
    {
        if ($paiement->statut === 'paye') {
            return 'deja';
        }

        // Paiement d'un premium : pas de réservation, on active l'annonce.
        if ($paiement->type === 'premium') {
            return app(PremiumService::class)->finaliser($paiement, $transactionId);
        }

        $reservation = $paiement->reservation;

        // Réservation annulée entre-temps (délai de paiement dépassé) : on rembourse tout de suite
        if ($reservation->statut !== StatutReservation::Confirmee) {
            $this->passerelle->rembourser($transactionId, (float) $paiement->montant);
            $paiement->update([
                'statut'            => 'rembourse',
                'transaction_id'    => $transactionId,
                'montant_rembourse' => $paiement->montant,
                'commission'        => 0,
                'net_partenaire'    => 0,
            ]);

            return 'rembourse';
        }

        $this->marquerPaye($paiement, $transactionId);

        try {
            $reservation->client->notify(new PaiementRecu($paiement));
        } catch (\Throwable $e) {
            report($e);
        }

        $titre = $reservation->annonce->titre;
        Notification::envoyer($reservation->client_id, "Paiement de {$paiement->montant} DH enregistré pour « {$titre} ».");
        Notification::envoyer($reservation->annonce->partenaire_id, "Le client a payé la réservation de « {$titre} ».");

        return 'paye';
    }
}