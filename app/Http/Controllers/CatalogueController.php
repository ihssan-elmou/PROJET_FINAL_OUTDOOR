<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Categorie;
use Illuminate\Http\Request;

class CatalogueController extends Controller
{
        public function index(Request $request)
    {
        $requete = Annonce::actives()
            ->dansVille($request->input('ville'))
            ->deCategorie($request->input('categorie'))
            ->parPrix($request->input('prix_min'), $request->input('prix_max'))
            ->disponible($request->input('date_debut'), $request->input('date_fin'))
            ->avecLivraison($request->boolean('livraison'))
            ->with(['photos', 'categorie', 'partenaire']);

        match ($request->input('tri')) {
            'prix_asc'  => $requete->orderBy('prix_jour'),
            'prix_desc' => $requete->orderByDesc('prix_jour'),
            'recentes'  => $requete->latest('id'),
            default     => $requete
                ->orderByRaw('COALESCE(premium_debut <= CURDATE() AND premium_fin >= CURDATE(), 0) DESC')
                ->latest('id'),
        };

        $annonces = $requete->paginate(8)->withQueryString();

        $categories = Categorie::whereNotNull('parent_id')->orderBy('nom')->get();

        return view('annonces.index', compact('annonces', 'categories'));
    }

    public function show(Annonce $annonce)
    {
        abort_if($annonce->archivee, 404);

        $annonce->load(['photos', 'categorie', 'partenaire']);

        $offresPremium = Annonce::actives()->premium()
    ->where('id', '!=', $annonce->id)
    ->whereHas('objet', fn ($q) => $q->where('categorie_id', $annonce->categorie_id))
    ->with('objet')
    ->limit(4)
    ->get();

return view('annonces.show', compact('annonce', 'offresPremium'));
    }
}