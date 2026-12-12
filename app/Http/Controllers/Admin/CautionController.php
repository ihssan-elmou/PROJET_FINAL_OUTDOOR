<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatutCaution;
use App\Http\Controllers\Controller;
use App\Http\Requests\DecisionCautionRequest;
use App\Models\Reservation;
use App\Services\CautionService;
use DomainException;

class CautionController extends Controller
{
    public function index()
    {
        $enLitige = Reservation::where('caution_statut', StatutCaution::EnLitige)
            ->with(['annonce.objet.proprietaire', 'client'])
            ->orderBy('caution_demandee_le')
            ->get();

        $traitees = Reservation::whereNotNull('caution_decision_motif')
            ->with(['annonce', 'client'])
            ->latest('caution_traitee_le')
            ->paginate(10);

        return view('admin.cautions', compact('enLitige', 'traitees'));
    }

    public function decider(DecisionCautionRequest $request, Reservation $reservation, CautionService $cautions)
    {
        $v = $request->validated();

        try {
            if ($v['decision'] === 'accorder') {
                $cautions->accorder($reservation, (float) $v['montant'], $v['motif']);
                $message = 'Retenue accordée.';
            } else {
                $cautions->refuser($reservation, $v['motif']);
                $message = 'Demande refusée : la caution est libérée.';
            }
        } catch (DomainException $e) {
            return back()->withInput()->with('erreur', $e->getMessage());
        }

        return redirect()->route('admin.cautions.index')->with('succes', $message);
    }
}