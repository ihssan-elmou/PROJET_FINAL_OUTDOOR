<?php

namespace App\Http\Controllers;

use App\Http\Requests\DemanderRetenueCautionRequest;
use App\Models\Reservation;
use App\Services\CautionService;
use DomainException;
use Illuminate\Http\RedirectResponse;

/** Côte partenaire : demander une retenue sur la caution d'une reservation. */
class CautionController extends Controller
{
    public function demander(DemanderRetenueCautionRequest $request, Reservation $reservation, CautionService $cautions): RedirectResponse
    {
        abort_unless((int) $reservation->annonce->partenaire_id === (int) $request->user()->id, 403);

        try {
            $cautions->demanderRetenue(
                $reservation,
                $request->user(),
                (float) $request->validated('montant'),
                $request->validated('motif')
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['montant' => $e->getMessage()]);
        }

        return back()->with('succes', 'Votre demande de retenue a été envoyée à l\'administrateur.');
    }
}