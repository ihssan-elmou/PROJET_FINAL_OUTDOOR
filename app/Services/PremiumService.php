<?php

namespace App\Services;

use App\Models\Annonce;
use App\Models\Notification;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Models\TacheAgent;
use App\Models\TarifPremium;
use App\Models\Utilisateur;
use App\Notifications\PremiumActive;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PremiumService
{
    /** Formules proposées (durées en jours). Les prix sont réglés par l'admin : premium_prix_7j, _15j, _30j. */
    public const FORMULES = [7, 15, 30];

    /** Nombre maximum d'annonces premium simultanées par partenaire. */
    public const MAX_PAR_PARTENAIRE = 3;

    /** Le rappel de fin de premium est envoyé X jours avant la fin. */
    public const RAPPEL_JOURS = 2;

    public function __construct(private PaiementService $paiements)
    {
    }

    /** [durée => prix] pour une catégorie (ou les prix globaux si aucune catégorie). */
    public function formules(?int $categorieId = null): array
    {
        $liste = [];
        foreach (self::FORMULES as $jours) {
            $liste[$jours] = $this->prix($jours, $categorieId);
        }

        return $liste;
    }

    /** Tarif de la catégorie s'il existe, sinon prix global réglé par l'admin. */
    public function prix(int $jours, ?int $categorieId = null): int
    {
        if ($categorieId !== null) {
            $tarif = TarifPremium::where('categorie_id', $categorieId)
                ->where('jours', $jours)
                ->value('prix');

            if ($tarif !== null) {
                return (int) $tarif;
            }
        }

        return Parametre::valeur("premium_prix_{$jours}j");
    }

    /** Annonces du partenaire premium en ce moment ou programmées. */
    public function nbPremiumsDuPartenaire(Utilisateur $partenaire): int
    {
        return Annonce::whereHas('objet', fn ($q) => $q->where('proprietaire_id', $partenaire->id))
            ->whereNotNull('premium_fin')
            ->where('premium_fin', '>=', today())
            ->count();
    }

    /**
     * Démarre un achat de premium.
     *  - Paiement simulé (tests, démo sans passerelle) : encaissé et activé tout de suite, statut « paye ».
     *  - Vraie passerelle (YouCan Pay) : crée un paiement « en_attente ». Le partenaire paie ensuite sur la
     *    page de paiement ; le premium est activé par finaliser() (page de retour ou webhook).
     *
     * @throws DomainException message prêt à afficher au partenaire
     */
    public function demarrer(Annonce $annonce, int $dureeJours): Paiement
    {
        $paiement = DB::transaction(function () use ($annonce, $dureeJours) {
            // Verrou : évite deux demandes simultanées pour la même annonce
            $annonce = Annonce::whereKey($annonce->id)->lockForUpdate()->firstOrFail();

            $this->verifierPossible($annonce);

            // Un ancien paiement jamais terminé pour cette annonce est abandonné.
            Paiement::where('annonce_id', $annonce->id)
                ->where('type', 'premium')
                ->where('statut', 'en_attente')
                ->update(['statut' => 'echoue']);

            return Paiement::create([
                'reservation_id' => null,
                'annonce_id'     => $annonce->id,
                'type'           => 'premium',
                'montant'        => $this->prix($dureeJours, $annonce->categorie_id),
                'duree_jours'    => $dureeJours,
                'statut'         => 'en_attente',
                'reference'      => 'PRM-' . strtoupper(Str::random(10)),
            ]);
        });

        if ($this->paiements->estSimule()) {
            $this->finaliser($paiement);
        }

        return $paiement->fresh();
    }

    /**
     * Le paiement est confirmé : on active le premium.
     * Appelée par la page de retour ET par le webhook (donc idempotente).
     *
     * Retourne 'paye', 'deja' (déjà traité) ou 'rembourse' (l'annonce n'est plus éligible : le client est remboursé).
     */
    public function finaliser(Paiement $paiement, ?string $transactionId = null): string
    {
        if ($paiement->statut === 'paye') {
            return 'deja';
        }

        try {
            $annonce = DB::transaction(function () use ($paiement, $transactionId) {
                $annonce = Annonce::whereKey($paiement->annonce_id)->lockForUpdate()->firstOrFail();

                // L'annonce a pu être archivée, devenir premium ou atteindre la limite pendant le paiement.
                $this->verifierPossible($annonce);

                $debut = today();
                $fin   = $debut->copy()->addDays(max(1, (int) $paiement->duree_jours) - 1);

                $annonce->update([
                    'premium_debut' => $debut->toDateString(),
                    'premium_fin'   => $fin->toDateString(),
                ]);

                $paiement->update([
                    'statut'         => 'paye',
                    'transaction_id' => $transactionId,
                    'date_paiement'  => now(),
                ]);

                // L'agent préviendra le partenaire avant la fin du premium
                TacheAgent::create([
                    'type'            => 'fin_premium',
                    'annonce_id'      => $annonce->id,
                    'destinataire_id' => $annonce->objet->proprietaire_id,
                    'date_prevue'     => max(
                        now(),
                        $fin->copy()->subDays(self::RAPPEL_JOURS)->setTime(9, 0)
                    ),
                    'statut'          => 'en_attente',
                ]);

                return $annonce;
            });
        } catch (DomainException $e) {
            // Le client a déjà payé mais le premium n'est plus possible : remboursement complet.
            if ($transactionId !== null) {
                $this->paiements->rembourserTransaction($transactionId, (float) $paiement->montant);
            }

            $paiement->update([
                'statut'            => 'rembourse',
                'transaction_id'    => $transactionId,
                'montant_rembourse' => $paiement->montant,
            ]);

            return 'rembourse';
        }

        $this->prevenir($paiement->setRelation('annonce', $annonce));

        return 'paye';
    }

    /** @throws DomainException */
    private function verifierPossible(Annonce $annonce): void
    {
        if ($annonce->archivee) {
            throw new DomainException('Une annonce archivée ne peut pas être mise en avant.');
        }

        if ($annonce->premium_fin !== null && $annonce->premium_fin->gte(today())) {
            throw new DomainException(
                'Cette annonce est déjà premium jusqu\'au ' . $annonce->premium_fin->format('d/m/Y') . '.'
            );
        }

        $max = self::MAX_PAR_PARTENAIRE;
        if ($this->nbPremiumsDuPartenaire($annonce->objet->proprietaire) >= $max) {
            throw new DomainException("Vous ne pouvez pas avoir plus de $max annonces premium en même temps.");
        }
    }

    /** Notifications hors transaction : un échec d'email ne doit pas annuler le paiement. */
    private function prevenir(Paiement $paiement): void
    {
        $annonce    = $paiement->annonce;
        $partenaire = $annonce->objet->proprietaire;

        Notification::envoyer(
            $partenaire->id,
            "Votre annonce « {$annonce->titre} » est premium du "
            . $annonce->premium_debut->format('d/m/Y') . ' au ' . $annonce->premium_fin->format('d/m/Y') . '.'
        );

        try {
            $partenaire->notify(new PremiumActive($paiement));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}