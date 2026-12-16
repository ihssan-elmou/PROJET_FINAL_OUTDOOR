<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Evaluation;

class AccueilController extends Controller
{
   public function index()
{
    $premium = Annonce::actives()->sansDemandeEnAttente()
        ->premium()
        ->with(['photos', 'categorie', 'partenaire'])
        ->addSelect($this->sousRequetesNotes())
        ->latest('id')
        ->get();

    // Annonces de secours : seulement s'il n'y a aucune premium
    $recentes = collect();

    if ($premium->isEmpty()) {
        $recentes = Annonce::actives()->sansDemandeEnAttente()
            ->with(['photos', 'categorie', 'partenaire'])
            ->addSelect($this->sousRequetesNotes())
            ->latest('id')
            ->take(6)
            ->get();
    }

    $categories = Categorie::whereNotNull('parent_id')
        ->orderBy('nom')
        ->get();

    return view('accueil', compact('premium', 'recentes', 'categories'));
}
private function sousRequetesNotes()
{
    return [
        'note_moyenne' => Evaluation::query()
            ->selectRaw('AVG(evaluations.note)')
            ->join('reservations', 'reservations.id', '=', 'evaluations.reservation_id')
            ->whereColumn('reservations.annonce_id', 'annonces.id')
            ->where('evaluations.cible', 'objet')
            ->where('evaluations.visible', true),

        'nb_avis' => Evaluation::query()
            ->selectRaw('COUNT(*)')
            ->join('reservations', 'reservations.id', '=', 'evaluations.reservation_id')
            ->whereColumn('reservations.annonce_id', 'annonces.id')
            ->where('evaluations.cible', 'objet')
            ->where('evaluations.visible', true),
    ];
}
}