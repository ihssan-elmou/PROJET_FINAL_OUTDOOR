<?php

namespace App\Http\Controllers;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Reservation;
use App\Models\Paiement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartenaireController extends Controller
{
    public function tableau(Request $request)
    {
        $id = auth()->id();
        $section = $request->query('section', 'tableau');

        if (! in_array($section, ['tableau', 'annonces'], true)) {
            $section = 'tableau';
        }

        
        $deMoi = fn ($query) => $query->where('proprietaire_id', $id);

        $annonces = Annonce::whereHas('objet', $deMoi)
            ->with(['categorie', 'photos'])
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        
        $reservationsDuPartenaire = Reservation::whereHas('annonce.objet', $deMoi);

        $demandes = (clone $reservationsDuPartenaire)
            ->enAttente()
            ->with(['annonce', 'client'])
            ->orderBy('date_debut')
            ->get();

        $nbConfirmees = (clone $reservationsDuPartenaire)
            ->where('statut', StatutReservation::Confirmee->value)
            ->count();

        
        $nbAnnoncesActives = Annonce::actives()
            ->whereHas('objet', $deMoi)
            ->count();

        
        $noteMoyenne = DB::table('evaluations')
            ->join('reservations', 'evaluations.reservation_id', '=', 'reservations.id')
            ->join('annonces', 'reservations.annonce_id', '=', 'annonces.id')
            ->join('objets', 'annonces.objet_id', '=', 'objets.id')
            ->where('objets.proprietaire_id', $id)
            ->where('evaluations.cible', 'partenaire')
            ->where('evaluations.visible', true)
            ->avg('evaluations.note');

        $nbAvis = DB::table('evaluations')
            ->join('reservations', 'evaluations.reservation_id', '=', 'reservations.id')
            ->join('annonces', 'reservations.annonce_id', '=', 'annonces.id')
            ->join('objets', 'annonces.objet_id', '=', 'objets.id')
            ->where('objets.proprietaire_id', $id)
            ->where('evaluations.cible', 'partenaire')
            ->where('evaluations.visible', true)
            ->count();

        $revenuMois = Paiement::where('type', 'location')
            ->where('statut', 'paye')
            ->whereHas('reservation', fn ($r) => $r
            ->whereHas('annonce.objet', $deMoi)
            ->whereBetween('date_debut', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()]))
            ->sum('net_partenaire');

        $prochainesReservations = (clone $reservationsDuPartenaire)
            ->whereIn('statut', [StatutReservation::EnAttente->value, StatutReservation::Confirmee->value])
            ->whereDate('date_fin', '>=', today())
            ->with(['annonce', 'client'])
            ->orderBy('date_debut')
            ->limit(4)
            ->get();

        $activiteRecente = (clone $reservationsDuPartenaire)
            ->with(['annonce', 'client'])
            ->latest()
            ->limit(3)
            ->get();

        return view('partenaire.tableau', compact(
            'section', 'annonces', 'demandes', 'nbConfirmees', 'nbAnnoncesActives',
            'revenuMois', 'noteMoyenne', 'nbAvis', 'prochainesReservations', 'activiteRecente'
        ));
    }
}