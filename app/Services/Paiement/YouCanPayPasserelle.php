<?php

namespace App\Services\Paiement;

use App\Models\Reservation;
use Illuminate\Support\Facades\Http;
use LogicException;
use RuntimeException;

/** Vraie passerelle YouCan Pay. */
class YouCanPayPasserelle implements PasserellePaiement
{
    private function urlApi(): string
    {
        return config('services.youcanpay.sandbox')
            ? 'https://youcanpay.com/sandbox/api/'
            : 'https://youcanpay.com/api/';
    }

    /** Le client paie sur la page YouCan Pay : l'encaissement n'est pas immédiat (étape 4). */
    public function encaisser(Reservation $reservation, float $montant): string
    {
        throw new LogicException("Avec YouCan Pay, le paiement passe par la page de paiement.");
    }

    public function rembourser(string $reference, float $montant): void
    {
        $reponse = Http::withBasicAuth((string) config('services.youcanpay.private_key'), '')
            ->acceptJson()
            ->post($this->urlApi() . 'v2/refunds', [
                'transaction_id' => $reference,
                'amount'         => (int) round($montant * 100),   // en centimes
                'reason'         => 'requested-by-customer',
            ]);

        if ($reponse->failed()) {
            throw new RuntimeException('Remboursement refusé par YouCan Pay (HTTP ' . $reponse->status() . ').');
        }
    }
}