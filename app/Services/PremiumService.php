<?php

namespace App\Services;

use App\Models\Annonce;
use App\Models\Notification;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Models\TacheAgent;
use App\Models\Utilisateur;
use App\Notifications\PremiumActive;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\TarifPremium;

class PremiumService
{
    /** Formules proposées (durées en jours). Les prix sont réglés par l'admin : premium_prix_7j, _15j, _30j. */
    public const FORMULES = [7, 15, 30];

    /** Nombre maximum d'annonces premium simultanées par partenaire. */
    public const MAX_PAR_PARTENAIRE = 3;

    /** Le rappel de fin de premium est envoyé X jours avant la fin. */
    public const RAPPEL_JOURS = 2;

    /** [durée => prix] avec les prix actuels de l'admin. */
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
     * Paiement simulé puis activation du premium.
     * Démarre aujourd'hui, dernier jour inclus : 7 jours à partir du 10 finissent le 16.
     *
     * @throws DomainException message prêt à afficher au partenaire
     */
    public function activer(Annonce $annonce, int $dureeJours): Paiement
    {
        $debut = today();
        $fin   = $debut->copy()->addDays($dureeJours - 1);

        $paiement = DB::transaction(function () use ($annonce, $debut, $fin, $dureeJours) {
            // Verrou : évite deux paiements simultanés pour la même annonce
            $annonce = Annonce::whereKey($annonce->id)->lockForUpdate()->firstOrFail();
            $partenaire = $annonce->objet->proprietaire;

            if ($annonce->archivee) {
                throw new DomainException('Une annonce archivée ne peut pas être mise en avant.');
            }

            if ($annonce->premium_fin !== null && $annonce->premium_fin->gte(today())) {
                throw new DomainException(
                    'Cette annonce est déjà premium jusqu\'au ' . $annonce->premium_fin->format('d/m/Y') . '.'
                );
            }

            $max = self::MAX_PAR_PARTENAIRE;
            if ($this->nbPremiumsDuPartenaire($partenaire) >= $max) {
                throw new DomainException("Vous ne pouvez pas avoir plus de $max annonces premium en même temps.");
            }

            $annonce->update(['premium_debut' => $debut->toDateString(), 'premium_fin' => $fin->toDateString()]);

            $paiement = Paiement::create([
                'reservation_id' => null,
                'annonce_id'     => $annonce->id,
                'type'           => 'premium',
                'montant'        => $this->prix($dureeJours, $annonce->categorie_id),
                'statut'         => 'paye',
                'reference'      => 'PRM-' . strtoupper(Str::random(10)),
                'date_paiement'  => now(),
            ]);

            //  l'agent préviendra le partenaire avant la fin du premium
            TacheAgent::create([
                'type'            => 'fin_premium',
                'annonce_id'      => $annonce->id,  
                'destinataire_id' => $partenaire->id,
                'date_prevue'     => max(
                    now(),
                    $fin->copy()->subDays(self::RAPPEL_JOURS)->setTime(9, 0)
                ),
                'statut'          => 'en_attente',
            ]);

            return $paiement->setRelation('annonce', $annonce);
        });

        $this->prevenir($paiement);

        return $paiement;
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