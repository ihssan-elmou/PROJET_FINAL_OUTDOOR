<?php

namespace App\Http\Controllers;

use App\Models\Paiement;
use App\Models\Reservation;
use App\Services\Paiement\YouCanPayPasserelle;
use App\Services\PaiementService;
use Illuminate\Http\Request;

class PaiementController extends Controller
{
    public function payer(Request $request, Reservation $reservation, YouCanPayPasserelle $passerelle)
    {
        abort_unless($reservation->client_id === $request->user()->id, 403);

        $paiement = Paiement::where('reservation_id', $reservation->id)
            ->where('type', 'location')->firstOrFail();

        if ($paiement->statut === 'paye') {
            return redirect()->route('reservations.index')->with('succes', 'Cette réservation est déjà payée.');
        }
        abort_unless($paiement->statut === 'en_attente', 403);

        $user = $request->user();
        $jeton = $passerelle->creerJeton(
            $paiement,
            $request->ip(),
            route('paiement.retour', $paiement),
            route('paiement.retour', $paiement) . '?echec=1',
            [
                'name'         => $user->name,
                'email'        => $user->email,
                'address'      => 'Tétouan',
                'zip_code'     => '93000',
                'city'         => 'Tétouan',
                'state'        => 'Tanger-Tétouan-Al Hoceima',
                'country_code' => 'MA',
                'phone'        => $user->telephone ?? '0600000000',
            ]
        );

        return view('paiements.payer', compact('reservation', 'paiement', 'jeton'));
    }

    public function retour(Request $request, Paiement $paiement, YouCanPayPasserelle $passerelle, PaiementService $service)
    {
        abort_unless($paiement->reservation->client_id === $request->user()->id, 403);

        $transactionId = $request->query('transaction_id');

        if (! $request->boolean('echec') && $transactionId && $passerelle->verifier($transactionId, $paiement)) {
            $dejaPaye = $paiement->statut === 'paye';
            $service->marquerPaye($paiement, $transactionId);

            if (! $dejaPaye) {
                try {
                    $paiement->reservation->client->notify(new \App\Notifications\PaiementRecu($paiement));
                } catch (\Throwable $e) {
                    report($e);
                }
                \App\Models\Notification::envoyer($paiement->reservation->client_id, "Paiement de {$paiement->montant} DH enregistré pour « {$paiement->reservation->annonce->titre} ».");
                \App\Models\Notification::envoyer($paiement->reservation->annonce->partenaire_id, "Le client a payé la réservation de « {$paiement->reservation->annonce->titre} ».");
            }

            return redirect()->route('reservations.index')->with('succes', 'Paiement réussi. Votre réservation est confirmée.');
        }

        return redirect()->route('reservations.index')->with('erreur', 'Le paiement a échoué. Vous pouvez réessayer.');
    }
}