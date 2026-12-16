<?php

namespace App\Models\Concerns;
use App\Enums\StatutAnnonce;

use Illuminate\Database\Eloquent\Builder;

trait FiltreAnnonces
{
    /** Annonces visibles : non indisponibles et objet non archivé */
public function scopeActives(Builder $query): Builder
{
    return $query->where('statut', '!=', StatutAnnonce::Indisponible->value)
                 ->whereHas('objet', fn (Builder $q) => $q->where('archive', false));
}

    /** Filtre par ville (recherche partielle) */
    public function scopeDansVille(Builder $query, $ville): Builder
    {
        if (blank($ville)) {
            return $query;
        }

        return $query->where('ville', 'like', '%' . $ville . '%');
    }

    /** Filtre par catégorie */
    public function scopeDeCategorie(Builder $query, $categorieId): Builder
    {
    if (blank($categorieId)) {
        return $query;
    }

    return $query->whereHas('objet', fn (Builder $q) => $q->where('categorie_id', $categorieId));
    }

    /** Filtre par prix par jour (minimum et/ou maximum) */
    public function scopeParPrix(Builder $query, $min, $max): Builder
    {
        if (! blank($min)) {
            $query->where('prix_jour', '>=', $min);
        }
        if (! blank($max)) {
            $query->where('prix_jour', '<=', $max);
        }

        return $query;
    }

    /** Annonces premium en cours (R7) */
    public function scopePremium(Builder $query): Builder
    {
        return $query->where('premium_debut', '<=', today())
                     ->where('premium_fin', '>=', today());
    }

    /** Disponible sur toute la période demandée (dates de l'annonce) */
       /** Disponible sur la période demandée : dates de l'annonce, et aucune réservation en attente ou confirmée */
    public function scopeDisponible(Builder $query, $debut, $fin): Builder
    {
        if (blank($debut) || blank($fin)) {
            return $query;
        }

        return $query->where('date_dispo', '<=', $debut)
                     ->where(function (Builder $q) use ($fin) {
                         $q->whereNull('date_fin_dispo')
                           ->orWhere('date_fin_dispo', '>=', $fin);
                     })
                     // Pas de réservation confirmée ou en attente qui chevauche la période
                     ->whereNotIn($query->getModel()->getTable() . '.id', function ($sous) use ($debut, $fin) {
                         $sous->select('annonce_id')
                              ->from('reservations')
                              ->where('statut', 'en_attente')
                              ->where('date_debut', '<=', $fin)
                              ->where('date_fin', '>=', $debut);
                     });
    }
        /** Annonces avec livraison possible (si la case est cochée) */
    public function scopeAvecLivraison(Builder $query, $actif): Builder
    {
        return $actif ? $query->where('livraison_possible', true) : $query;
    }

        /** Annonces qui ne sont pas premium en ce moment */
    public function scopeNonPremium(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('premium_debut')
              ->orWhereNull('premium_fin')
              ->orWhere('premium_debut', '>', today())
              ->orWhere('premium_fin', '<', today());
        });
    }

        /** Annonces sans demande de réservation en attente (non expirée) : seules celles-ci sont proposées au public */
    public function scopeSansDemandeEnAttente(Builder $query): Builder
    {
        return $query->whereNotIn($query->getModel()->getTable() . '.id', function ($sous) {
            $sous->select('annonce_id')
                 ->from('reservations')
                 ->where('statut', 'en_attente')
                 ->where(function ($q) {
                     $q->whereNull('date_expiration')
                       ->orWhere('date_expiration', '>', now());
                 });
        });
    }
}