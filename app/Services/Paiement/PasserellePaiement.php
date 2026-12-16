<?php

namespace App\Services\Paiement;

use App\Models\Reservation;

/** Ce que doit savoir faire une passerelle de paiement (simulée ou réelle). */
interface PasserellePaiement
{
    /** Encaisse le montant et renvoie la référence de la transaction. */
    public function encaisser(Reservation $reservation, float $montant): string;

    /** Rembourse une partie ou la totalité d'une transaction. */
    public function rembourser(string $reference, float $montant): void;
}