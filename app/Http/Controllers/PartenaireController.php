<?php

namespace App\Http\Controllers;

use App\Models\Annonce;

class PartenaireController extends Controller
{
    public function tableau()
    {
        $annonces = Annonce::where('partenaire_id', auth()->id())
            ->with(['categorie', 'photos'])
            ->orderByDesc('id')
            ->paginate(10);

        return view('partenaire.tableau', compact('annonces'));
    }
}