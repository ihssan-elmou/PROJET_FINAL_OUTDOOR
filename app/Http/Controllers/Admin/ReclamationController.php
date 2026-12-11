<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reclamation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReclamationController extends Controller
{
    public const STATUTS = [
        'ouverte' => 'Ouverte',
        'en_cours' => 'En cours',
        'cloturee' => 'Clôturée',
    ];

    public const MOTIFS = [
        'materiel_endommage' => 'Matériel endommagé',
        'materiel_manquant' => 'Matériel manquant',
        'non_conforme' => 'Non conforme',
        'autre' => 'Autre',
    ];

    public function index(Request $request): View
    {
        $statut = $request->query('statut');

        $reclamations = Reclamation::with(['auteur', 'reservation.annonce'])
            ->when(array_key_exists($statut, self::STATUTS), fn ($q) => $q->where('statut', $statut))
            ->latest('date_creation')
            ->paginate(10)
            ->withQueryString();

        return view('admin.reclamations', [
            'reclamations' => $reclamations,
            'statut' => $statut,
            'statuts' => self::STATUTS,
            'motifs' => self::MOTIFS,
        ]);
    }

    public function statut(Request $request, Reclamation $reclamation): RedirectResponse
    {
        $donnees = $request->validate([
            'statut' => ['required', Rule::in(array_keys(self::STATUTS))],
        ]);

        $reclamation->update($donnees);

        return back()->with('succes', 'Statut de la réclamation mis à jour.');
    }
}