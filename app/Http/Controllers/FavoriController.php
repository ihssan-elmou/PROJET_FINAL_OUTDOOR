<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Favori;

class FavoriController extends Controller
{
    public function index()
    {
        $annonces = Annonce::actives()
            ->whereIn('id', Favori::where('utilisateur_id', auth()->id())->select('annonce_id'))
            ->with(['photos', 'categorie', 'partenaire'])
            ->latest('id')
            ->paginate(9);

        return view('favoris.index', compact('annonces'));
    }

    /** Ajoute l'annonce aux favoris, ou l'en retire si elle y est déjà. */
public function basculer(Annonce $annonce)
{
    $favori = Favori::where('utilisateur_id', auth()->id())
        ->where('annonce_id', $annonce->id)
        ->first();

    if ($favori) {
        $favori->delete();
        $estFavori = false;
    } else {
        Favori::create([
            'utilisateur_id' => auth()->id(),
            'annonce_id'     => $annonce->id,
        ]);
        $estFavori = true;
    }

    return response()->json([
        'success' => true,
        'estFavori' => $estFavori,
        'message' => $estFavori
            ? 'Annonce ajoutée aux favoris.'
            : 'Annonce retirée des favoris.',
    ]);
}
}