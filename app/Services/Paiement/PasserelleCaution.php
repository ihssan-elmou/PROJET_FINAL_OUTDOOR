<?php

namespace App\Services\Paiement;

use App\Exceptions\CautionPaiementException;
use App\Models\Paiement;
use App\Models\Reservation;


interface PasserelleCaution
{
    /**
     * Bloque le montant sur la carte du client, sans le débiter.
     *
     * @throws CautionPaiementException si la banque refuse le blocage
     */
    public function autoriser(Reservation $reservation, float $montant): AutorisationCaution;

    /**
     * Transforme le blocage en débit réel (tout ou partie).
     *
     * @throws CautionPaiementException si le blocage a expiré ou si la capture partielle est impossible
     */
    public function capturer(Paiement $blocage, float $montant): void;

    /** Lève le blocage : le client n'est pas débité. */
    public function annuler(Paiement $blocage): void;

    /** Rend au client une partie d'un montant déjà capturé (utile si la capture partielle n'existe pas). */
    public function rembourser(Paiement $blocage, float $montant): void;

    public function supporteCapturePartielle(): bool;
}