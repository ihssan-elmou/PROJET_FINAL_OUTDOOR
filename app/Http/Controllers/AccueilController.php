<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Categorie;

class AccueilController extends Controller
{
    public function index()
    {
        // Récupérer uniquement les annonces Premium actives
        $premium = Annonce::actives()
            ->premium()
            ->with(['photos', 'categorie', 'partenaire'])
            ->latest('id')
            ->take(6)
            ->get();

        $categories = Categorie::whereNotNull('parent_id')
            ->orderBy('nom')
            ->get();

        return view('accueil', compact('premium', 'categories'));
    }
}