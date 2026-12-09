<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\View\View;

class TableauDeBordController extends Controller
{
    public function index(): View
    {
        return view('admin.tableau', [
            'nbUtilisateurs' => Utilisateur::count(),
            'nbAnnonces' => Annonce::count(),
            'nbReservations' => Reservation::count(),
        ]);
    }
}