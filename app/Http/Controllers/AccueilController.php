<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Categorie;

class AccueilController extends Controller
{
    public function index()
{
    $premium = Annonce::actives()->sansDemandeEnAttente()
        ->premium()
        ->with(['photos', 'categorie', 'partenaire'])
        ->latest('id')
        ->get();

    // Annonces de secours : seulement s'il n'y a aucune premium
    $recentes = collect();
    if ($premium->isEmpty()) {
        $recentes = Annonce::actives()->sansDemandeEnAttente()
            ->with(['photos', 'categorie', 'partenaire'])
            ->latest('id')
            ->take(6)
            ->get();
    }

    $categories = Categorie::whereNotNull('parent_id')
        ->orderBy('nom')
        ->get();

    return view('accueil', compact('premium', 'recentes', 'categories'));
}
}