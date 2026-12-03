<?php

namespace App\Http\Controllers;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Reservation;

class PartenaireController extends Controller
{
    public function tableau()
    {
        $id = auth()->id();

        $annonces = Annonce::where('partenaire_id', $id)
            ->with(['categorie', 'photos'])
            ->orderByDesc('id')
            ->paginate(10);

        $reservationsDuPartenaire = Reservation::whereHas('annonce', fn ($q) => $q->where('partenaire_id', $id));

        $demandes = (clone $reservationsDuPartenaire)
            ->enAttente()
            ->with(['annonce', 'client'])
            ->latest()
            ->get();

        $nbConfirmees = (clone $reservationsDuPartenaire)
            ->where('statut', StatutReservation::Confirmee)
            ->count();

        $nbAnnoncesActives = Annonce::where('partenaire_id', $id)->where('archivee', false)->count();

        return view('partenaire.tableau', compact('annonces', 'demandes', 'nbConfirmees', 'nbAnnoncesActives'));
    }
}