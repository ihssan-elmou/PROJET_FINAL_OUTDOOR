<?php

namespace App\Services\Paiement;

use App\Models\Reservation;
use App\Models\Paiement;
use YouCan\Pay\YouCanPay;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
        // Le sandbox de YouCan Pay n'a pas d'API de remboursement : on n'appelle rien.
        if (config('services.youcanpay.sandbox')) {
            Log::info('YouCanPay sandbox : remboursement non envoye a la passerelle', [
                'transaction' => $reference,
                'montant'     => $montant,
            ]);

            return;
        }

        $reponse = Http::withBasicAuth(config('services.youcanpay.private_key'), '')
            ->acceptJson()
            ->post('https://youcanpay.com/api/v2/refunds', [
                'transaction_id' => $reference,
                'amount'         => (int) round($montant * 100),   // en centimes
                'reason'         => 'requested-by-customer',
            ]);

        if ($reponse->failed()) {
            throw new RuntimeException('Remboursement refusé par YouCan Pay (HTTP ' . $reponse->status() . ') ' . $reponse->body());
        }
    }

        private function client(): YouCanPay
    {
        YouCanPay::setIsSandboxMode((bool) config('services.youcanpay.sandbox'));

        return YouCanPay::instance()->useKeys(
            config('services.youcanpay.private_key'),
            config('services.youcanpay.public_key')
        );
    }

    /** Crée le jeton de paiement : la page de paiement l'utilise pour afficher le formulaire. */
       /** Crée le jeton de paiement : la page de paiement l'utilise pour afficher le formulaire. */
    public function creerJeton(Paiement $paiement, string $ip, string $urlSucces, string $urlErreur, array $client): string
    {
        $reponse = Http::acceptJson()->post($this->urlApi() . 'tokenize', [
            'pri_key'     => config('services.youcanpay.private_key'),
            'amount'      => (int) round($paiement->montant * 100),   // en centimes
            'currency'    => 'MAD',
            'order_id'    => $paiement->reference,
            'success_url' => $urlSucces,
            'error_url'   => $urlErreur,
            'customer_ip' => $ip,
            'customer'    => $client,
            'metadata'    => ['paiement_id' => $paiement->id],
        ]);

        $id = $reponse->json('token.id');

        if (! $reponse->successful() || ! is_string($id)) {
            throw new RuntimeException('YouCan Pay : jeton non créé (' . $reponse->status() . ') ' . $reponse->body());
        }

        return $id;
    }

    /** Vérifie auprès de YouCan Pay que la transaction correspond bien à ce paiement. */
    public function verifier(string $transactionId, Paiement $paiement): bool
    {
        $reponse = Http::acceptJson()->get($this->urlApi() . 'transactions/' . $transactionId, [
            'pri_key' => config('services.youcanpay.private_key'),
        ]);

        \Log::info('YouCanPay verifier', ['id' => $transactionId, 'status' => $reponse->status(), 'body' => $reponse->body()]);

        if (! $reponse->successful()) {
            return false;
        }

        $montant = $reponse->json('base_amount') ?? $reponse->json('amount');

        return $reponse->json('order_id') === $paiement->reference
            && (int) $montant === (int) round($paiement->montant * 100);
    }
}