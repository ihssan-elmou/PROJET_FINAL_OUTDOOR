<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Categorie;

class AccueilController extends Controller
{
    public function index()
    {
        $recentes = Annonce::actives()->nonPremium()
            ->with(['photos', 'categorie', 'partenaire'])
            ->latest('id')->take(3)->get();

        $premium = Annonce::actives()->premium()
            ->with(['photos', 'categorie', 'partenaire'])
            ->latest('id')->take(3)->get();

        $categories = Categorie::whereNotNull('parent_id')->orderBy('nom')->get();

        return view('accueil', compact('recentes', 'premium', 'categories'));
    }
}