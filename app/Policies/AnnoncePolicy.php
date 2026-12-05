<?php

namespace App\Policies;

use App\Models\Annonce;
use App\Models\Utilisateur;

class AnnoncePolicy
{
    public function create(Utilisateur $user): bool
    {
        return $user->est_partenaire;
    }

    public function update(Utilisateur $user, Annonce $annonce): bool
    {
        return (int) $user->id === (int) $annonce->objet->proprietaire_id;
    }

    public function delete(Utilisateur $user, Annonce $annonce): bool
    {
        return (int) $user->id === (int) $annonce->objet->proprietaire_id;
    }
}