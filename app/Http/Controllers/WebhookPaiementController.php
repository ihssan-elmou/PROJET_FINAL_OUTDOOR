<?php

namespace App\Http\Controllers;

use App\Models\Paiement;
use App\Services\PaiementService;
use Illuminate\Http\Request;

class WebhookPaiementController extends Controller
{
    public function youcanpay(Request $request, PaiementService $service)
    {
        // 1. La requête doit être signée avec notre clé privée (HMAC-SHA256 du corps brut)
        $signature = (string) $request->header('X-YOUCANPAY-SIGNATURE', '');
        $attendue  = hash_hmac('sha256', $request->getContent(), (string) config('services.youcanpay.private_key'));

        if ($signature === '' || ! hash_equals($attendue, $signature)) {
            return response('Signature invalide', 401);
        }

        // 2. On ne traite que les paiements réussis
        if ($request->input('event_name') !== 'transaction.paid') {
            return response('Événement ignoré', 200);
        }

        $transaction = (array) $request->input('payload.transaction', []);
        $paiement = Paiement::where('reference', $transaction['order_id'] ?? '')->first();

        if (! $paiement || empty($transaction['id'])) {
            return response('Paiement inconnu', 200);   // 200 : inutile que YouCan Pay réessaie
        }

        // 3. Le montant doit correspondre (centimes ou dirhams selon le format reçu)
        $montant = (float) ($transaction['amount'] ?? 0);
        $attendu = (float) $paiement->montant;
        if ($montant !== round($attendu * 100) && $montant !== $attendu) {
            report(new \RuntimeException("Webhook YouCan Pay : montant inattendu ({$montant}) pour {$paiement->reference}"));

            return response('Montant inattendu', 200);
        }

        // 4. Enregistrement (idempotent : un doublon ne fait rien). Une erreur renvoie 500 : YouCan Pay réessaiera.
        $service->enregistrerPaiementRecu($paiement, (string) $transaction['id']);

        return response('OK', 200);
    }
}