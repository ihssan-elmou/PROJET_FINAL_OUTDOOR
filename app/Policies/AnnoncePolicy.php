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
        return $user->id === $annonce->partenaire_id;
    }

    public function delete(Utilisateur $user, Annonce $annonce): bool
    {
        return $user->id === $annonce->partenaire_id;
    }
}