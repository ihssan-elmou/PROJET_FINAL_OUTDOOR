<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class EspaceController extends Controller
{
    public function basculer(Request $request, string $espace)
    {
        $utilisateur = $request->user();

        abort_if($espace === 'partenaire' && ! $utilisateur->est_partenaire, 403, 'Accès réservé aux partenaires.');

        $request->session()->put('espace', $espace);

        return $espace === 'partenaire'
            ? redirect()->route('partenaire.tableau')
            : redirect()->route('accueil');
    }
}