<?php

namespace App\Services;

use App\Enums\ModeRecuperation;
use App\Enums\StatutReservation;
use App\Exceptions\ChevauchementException;
use App\Models\Annonce;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\Parametre;
use App\Models\Notification;

class ReservationService
{
    
    public function creerDemande(Utilisateur $client, Annonce $annonce, array $donnees): Reservation
    {
        $versionConditions = config('conditions_location.version');

if (! in_array($donnees['conditions'] ?? null, [true, 1, '1', 'yes', 'on', 'true'], true)) {
    throw new \DomainException(
        'Vous devez lire et accepter les conditions de location'
    );
}

if (($donnees['conditions_version'] ?? null) !== $versionConditions) {
    throw new \DomainException(
        'Les conditions ont changé. Veuillez les relire et les accepter.'
    );
}
        $debut = Carbon::parse($donnees['date_debut'])->startOfDay();
        $fin   = Carbon::parse($donnees['date_fin'])->startOfDay();
        $mode  = ModeRecuperation::from($donnees['mode_recuperation'] ?? 'retrait');


        if ($annonce->partenaire_id === $client->id) {
            throw new \DomainException('Vous ne pouvez pas réserver votre propre annonce.');
        }

                // Paliers d'annulation : blocage de 14 jours, puis une seule demande en attente
        if ($client->reservations_bloquees_jusqua && $client->reservations_bloquees_jusqua->isFuture()) {
            throw new \DomainException("Vos réservations sont suspendues jusqu'au {$client->reservations_bloquees_jusqua->format('d/m/Y')} (annulations répétées).");
        }
        if ($this->annulationsRecentes($client) >= 3 && Reservation::where('client_id', $client->id)->enAttente()->exists()) {
            throw new \DomainException("Suite à vos annulations, vous ne pouvez avoir qu'une seule demande en attente à la fois.");
        }

        if ($annonce->archivee) {
            throw new \DomainException("Cette annonce n'est plus disponible.");
        }
        
        if ($debut->lt(today())) {
            throw new \DomainException('La date de début ne peut pas être dans le passé.');
        }
        if ($fin->lt($debut)) {
            throw new \DomainException('La date de fin doit être postérieure ou égale à la date de début.');
        }

        $dureeMin = max(1, (int) $annonce->duree_min);

        if ($debut->diffInDays($fin) + 1 < $dureeMin) {
             throw new \DomainException("La durée minimale de location est de {$dureeMin} jours.");
        }

        if ($annonce->date_dispo && $debut->lt($annonce->date_dispo)) {
            throw new \DomainException("L'objet n'est disponible qu'à partir du {$annonce->date_dispo->format('d/m/Y')}.");
        }
        if ($annonce->date_fin_dispo && $fin->gt($annonce->date_fin_dispo)) {
            throw new \DomainException("L'objet n'est plus disponible après le {$annonce->date_fin_dispo->format('d/m/Y')}.");
        }
        if (! $annonce->couvre($debut, $fin)) {
            throw new \DomainException("L'objet n'est pas disponible sur toute la période demandée (créneaux du partenaire).");
        }
        if ($mode === ModeRecuperation::Livraison && ! $annonce->livraison_possible) {
            throw new \DomainException("La livraison n'est pas proposée pour cet objet.");
        }
        if (! $annonce->couvre($debut, $fin)) {
             throw new \DomainException("L'objet n'est pas disponible certains jours de cette période.");
        }

        return DB::transaction(function () use ($client, $annonce, $debut, $fin, $mode, $donnees, $versionConditions) {
            
            Annonce::whereKey($annonce->id)->lockForUpdate()->firstOrFail();

            if (! $this->estDisponible($annonce, $debut, $fin)) {
                throw new ChevauchementException('Cette période est déjà réservée pour cet objet.');
            }

            [$frais, $total] = $this->calculerPrix($annonce, $debut, $fin, $mode);

            return Reservation::create([
                'client_id' => $client->id,
                'annonce_id'        => $annonce->id,
                'date_debut'        => $debut,
                'date_fin'          => $fin,
                'statut'            => StatutReservation::EnAttente,
                'mode_recuperation' => $mode,
                'adresse_livraison' => $mode === ModeRecuperation::Livraison ? ($donnees['adresse_livraison'] ?? null) : null,
                'frais_livraison'   => $frais,
                'prix_total'        => $total,
                'date_expiration'   => now()->addHours(Parametre::valeur('expiration_demande_heures')),
                'conditions_acceptees_le' => now(),
                'conditions_version' => $versionConditions,
            ]);
        });
    }

    /** Vrai si aucune réservation bloquante ne chevauche la période demandée. */
    public function estDisponible(Annonce $annonce, Carbon $debut, Carbon $fin): bool
    {
        return ! Reservation::where('annonce_id', $annonce->id)
            ->bloquantes()
            ->chevauchant($debut, $fin)
            ->exists();
    }
    
    public function calculerPrix(Annonce $annonce, Carbon $debut, Carbon $fin, ModeRecuperation $mode): array
    {
        $jours = $debut->diffInDays($fin) + 1;
        $frais = $mode === ModeRecuperation::Livraison ? (float) $annonce->frais_livraison : 0.0;

        return [$frais, round($jours * (float) $annonce->prix_jour + $frais, 2)];
    }

    
public function confirmer(Reservation $reservation): Reservation
{
    $r = DB::transaction(function () use ($reservation) {
        $r = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

        if ($r->statut !== StatutReservation::EnAttente) {
            throw new \DomainException("Cette demande n'est plus en attente.");
        }
        if ($r->date_expiration && $r->date_expiration->isPast()) {
            $r->update(['statut' => StatutReservation::Expiree]);
            return $r; // pas d'exception : le statut est enregistré
        }

        $r->update(['statut' => StatutReservation::Confirmee]);

        app(PaiementService::class)->declencher($r);

        $r->update(['statut' => StatutReservation::Confirmee,
                    'etait_confirmee' => true,
                    ]);
        return $r;
    });

    if ($r->statut === StatutReservation::Expiree) {
        throw new \DomainException('Cette demande a expiré.');
    }
    return $r;
}

public function refuser(Reservation $reservation): Reservation
{
    return DB::transaction(function () use ($reservation) {
        $r = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

        if ($r->statut !== StatutReservation::EnAttente) {
            throw new \DomainException("Cette demande n'est plus en attente.");
        }
        $r->update(['statut' => StatutReservation::Refusee]);
        return $r;
    });
}

    /**  le client annule sa réservation, avant son début. */
public function annuler(Reservation $reservation, Utilisateur $client): Reservation
{
    return DB::transaction(function () use ($reservation, $client) {
        $r = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

        if ((int) $r->client_id !== (int) $client->id) {
            throw new \DomainException('Vous ne pouvez annuler que vos propres réservations.');
        }
        if (! in_array($r->statut, [StatutReservation::EnAttente, StatutReservation::Confirmee], true)) {
            throw new \DomainException('Cette réservation ne peut plus être annulée.');
        }
        if ($r->date_debut->lte(today())) {
            throw new \DomainException('Une réservation commencée ne peut plus être annulée.');
        }

        $etaitConfirmee = $r->statut === StatutReservation::Confirmee;

        // tardive = confirmée et début dans moins de 2 jours
        $joursAvant = today()->diffInDays($r->date_debut->copy()->startOfDay(), false);
        $tardive = $etaitConfirmee && $joursAvant < Parametre::valeur('annulation_tardive_jours');

        $r->update([
            'statut'=> StatutReservation::Annulee,
            'annulee_par'     => 'client',
            'tardive'         => $tardive,
            'etait_confirmee' => $etaitConfirmee,
            'date_annulation' => now(),
        ]);

        //  remboursement 100 / 50 / 0 %, seulement si le paiement a eu lieu
        if ($etaitConfirmee) {
            $paiements = app(PaiementService::class);
            $paiements->rembourser($r, $paiements->pourcentageClient($r));
            $this->libererCaution($r);
        }
                if ($etaitConfirmee) {
            $this->appliquerPaliers($client);
        }

        return $r;
    });
}


// le partenaire annule une réservation confirmée, et le client est remboursé à 100 %
public function annulerParPartenaire(Reservation $reservation, Utilisateur $partenaire): Reservation
{
    return DB::transaction(function () use ($reservation, $partenaire) {
        $r = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

        if ((int) $r->annonce->partenaire_id !== (int) $partenaire->id) {
            throw new \DomainException('Vous ne pouvez annuler que les réservations de vos annonces.');
        }
        if ($r->statut !== StatutReservation::Confirmee) {
            throw new \DomainException('Seule une réservation confirmée peut être annulée (sinon, refusez la demande).');
        }
        if ($r->date_debut->lte(today())) {
            throw new \DomainException('Une réservation commencée ne peut plus être annulée.');
        }

        $r->update([
            'statut'          => StatutReservation::Annulee,
            'annulee_par'     => 'partenaire',
            'tardive'         => false,
            'etait_confirmee' => true,
            'date_annulation' => now(),
        ]);

        // remboursement intégral du client
                app(PaiementService::class)->rembourser($r, 100);
        $this->libererCaution($r);

        return $r;
    });
}

     /** Lève le blocage de la caution sans jamais empêcher l'annulation */
    private function libererCaution(Reservation $r): void
    {
        try {
            app(CautionService::class)->liberer($r);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Annulations par le client de réservations confirmées, sur les 90 derniers jours. */
    public function annulationsRecentes(Utilisateur $client): int
    {
        return Reservation::where('client_id', $client->id)
            ->where('annulee_par', 'client')
            ->where('etait_confirmee', true)
            ->where('date_annulation', '>=', now()->subDays(90))
            ->count();
    }

    /** Paliers : 2 = avertissement, 3 = une seule demande en attente, 4 et plus = blocage 14 jours. */
        /** Paliers : 2 = avertissement, 3 = une seule demande en attente, 4 et plus = blocage 14 jours ; au 3e blocage, suspension. */
    private function appliquerPaliers(Utilisateur $client): void
    {
        $n = $this->annulationsRecentes($client);

        if ($n >= 4) {
            // Un blocage est déjà en cours : on ne le recompte pas.
            if ($client->reservations_bloquees_jusqua?->isFuture()) {
                return;
            }

            $client->increment('nb_blocages_reservation');

            if ($client->nb_blocages_reservation >= 3) {
                $client->statut = 'suspendu';
                $client->save();
                $client->notify(new \App\Notifications\CompteSuspendu());

                return;
            }

            $client->update(['reservations_bloquees_jusqua' => now()->addDays(14)]);
            Notification::envoyer($client->id, 'Vos réservations sont suspendues pendant 14 jours à cause de vos annulations répétées. Au 3e blocage, votre compte sera suspendu.');
        } elseif ($n === 3) {
            Notification::envoyer($client->id, "Attention : 3 annulations en 90 jours. Vous ne pouvez plus avoir qu'une seule demande en attente à la fois.");
        } elseif ($n === 2) {
            Notification::envoyer($client->id, 'Avertissement : 2 annulations de réservations confirmées en 90 jours. Au-delà, vos réservations seront limitées.');
        }
    }
}