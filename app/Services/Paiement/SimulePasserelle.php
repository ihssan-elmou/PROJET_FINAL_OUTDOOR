<?php

namespace App\Services\Paiement;

use App\Models\Reservation;
use Illuminate\Support\Str;

/** Passerelle simulée : aucune banque, mais le même déroulement qu'un vrai paiement. */
class SimulePasserelle implements PasserellePaiement
{
    public function encaisser(Reservation $reservation, float $montant): string
    {
        return 'PAY-' . strtoupper(Str::random(10));
    }

    public function rembourser(string $reference, float $montant): void
    {
        // Rien à faire : l'argent n'a pas réellement bougé.
    }
}