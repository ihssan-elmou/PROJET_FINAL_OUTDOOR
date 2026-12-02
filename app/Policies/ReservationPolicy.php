<?php
namespace App\Policies;

use App\Models\Reservation;
use App\Models\Utilisateur;

class ReservationPolicy
{
    /** Seul le partenaire de l'annonce confirme ou refuse. */
    public function decider(Utilisateur $user, Reservation $reservation): bool
    {
        return (int) $user->id === (int) $reservation->annonce->partenaire_id;
    }
}