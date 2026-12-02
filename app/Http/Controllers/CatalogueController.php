<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Categorie;
use Illuminate\Http\Request;

class CatalogueController extends Controller
{
    public function index(Request $request)
    {
        $annonces = Annonce::actives()
            ->dansVille($request->input('ville'))
            ->deCategorie($request->input('categorie'))
            ->parPrix($request->input('prix_min'), $request->input('prix_max'))
            ->disponible($request->input('date_debut'), $request->input('date_fin'))
            ->with(['photos', 'categorie', 'partenaire'])
            ->latest('id')
            ->paginate(9)
            ->withQueryString();

        $categories = Categorie::whereNotNull('parent_id')->orderBy('nom')->get();

        return view('annonces.index', compact('annonces', 'categories'));
    }

    public function show(Annonce $annonce)
    {
        abort_if($annonce->archivee, 404);

        $annonce->load(['photos', 'categorie', 'partenaire']);

        return view('annonces.show', compact('annonce'));
    }
}