<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatutReservation;
use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\View\View;

class TableauDeBordController extends Controller
{
    public function index(): View
    {
        $debut = now()->startOfMonth();
        $fin = now()->endOfMonth();

        $locationsDuMois = Paiement::where('type', 'location')
            ->whereIn('statut', ['paye', 'rembourse_partiel', 'rembourse'])
            ->whereBetween('date_paiement', [$debut, $fin]);

        $dejaPayees = Paiement::where('type', 'location')
            ->where('statut', 'paye')
            ->whereNotNull('reservation_id')
            ->select('reservation_id');

        return view('admin.tableau', [
            'nbUtilisateurs' => Utilisateur::count(),
            'nbAnnonces' => Annonce::count(),
            'nbReservations' => Reservation::count(),
            'commissionsMois' => (clone $locationsDuMois)->sum('commission'),
            'chiffreAffairesMois' => (clone $locationsDuMois)->sum('montant'),
            'remboursementsMois' => Paiement::where('type', 'location')
                ->where('montant_rembourse', '>', 0)
                ->whereBetween('updated_at', [$debut, $fin])
                ->sum('montant_rembourse'),
            'nbEnAttente' => Reservation::enAttente()->count(),
            'nbAPayer' => Reservation::where('statut', StatutReservation::Confirmee)
                ->whereNotIn('id', $dejaPayees)
                ->count(),
            'nbTerminees' => Reservation::where('statut', StatutReservation::Terminee)->count(),
        ]);
    }
}