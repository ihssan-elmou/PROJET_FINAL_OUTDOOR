<?php

namespace App\Services\Paiement;

use App\Exceptions\CautionPaiementException;
use App\Models\Paiement;
use App\Models\Reservation;
use Illuminate\Support\Str;


class SimuleCautionPasserelle implements PasserelleCaution
{
    public function __construct(
        private ?bool $capturePartielle = null,
        private ?int $validiteJours = null,
        private ?array $montantsRefuses = null,
    ) {
        $this->capturePartielle ??= (bool) config('services.paiement.caution_simulee.capture_partielle', true);
        $this->validiteJours    ??= (int) config('services.paiement.caution_simulee.validite_jours', 30);
        $this->montantsRefuses  ??= (array) config('services.paiement.caution_simulee.montants_refuses', []);
    }

    public function autoriser(Reservation $reservation, float $montant): AutorisationCaution
    {
        foreach ($this->montantsRefuses as $refuse) {
            if (abs((float) $refuse - $montant) < 0.005) {
                throw CautionPaiementException::refusee($montant);
            }
        }

        return new AutorisationCaution(
            'HOLD-' . strtoupper(Str::random(10)),
            now()->addDays($this->validiteJours)
        );
    }

    public function capturer(Paiement $blocage, float $montant): void
    {
        if ($blocage->autorisation_expire_le?->isPast()) {
            throw CautionPaiementException::expiree();
        }

        if (! $this->capturePartielle && abs($montant - (float) $blocage->montant) > 0.005) {
            throw CautionPaiementException::capturePartielleImpossible();
        }
        // Rien d'autre à faire : l'argent n'a pas réellement bougé.
    }

    public function annuler(Paiement $blocage): void
    {
        // Rien à faire : aucune carte n'a été bloquée.
    }

    public function rembourser(Paiement $blocage, float $montant): void
    {
        // Rien à faire : aucune carte n'a été débitée.
    }

    public function supporteCapturePartielle(): bool
    {
        return $this->capturePartielle;
    }
}