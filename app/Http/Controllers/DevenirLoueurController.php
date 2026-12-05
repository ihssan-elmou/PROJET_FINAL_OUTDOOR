<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\DeuxFacteursService;

class DevenirLoueurController extends Controller
{
    public function recapitulatif(Request $request)
    {
        $utilisateur = $request->user();

        if ($utilisateur->est_partenaire) {
            return redirect()->route('partenaire.tableau');
        }

        return view('devenir-loueur.recapitulatif', compact('utilisateur'));
    }
    public function envoyerCode(Request $request, DeuxFacteursService $deuxFacteurs)
    {
        $utilisateur = $request->user();

        if ($utilisateur->est_partenaire) {
            return redirect()->route('partenaire.tableau');
        }

        $deuxFacteurs->envoyer($utilisateur, 'partenaire');

        return redirect()->route('loueur.code')
            ->with('status', 'Un code vous a été envoyé par email.');
    }
    public function afficherCode(Request $request)
    {
        if ($request->user()->est_partenaire) {
            return redirect()->route('partenaire.tableau');
        }

        return view('devenir-loueur.code');
    }

    public function valider(Request $request, DeuxFacteursService $deuxFacteurs)
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $utilisateur = $request->user();

        if (! $deuxFacteurs->verifier($utilisateur, $request->input('code'), 'partenaire')) {
            return back()->withErrors(['code' => 'Code incorrect ou expiré.']);
        }

        $utilisateur->est_partenaire = true;
        $utilisateur->save();

        return redirect()->route('loueur.succes')
            ->with('status', 'Votre espace partenaire est activé.');
    }

    public function succes(Request $request)
    {
        if (! $request->user()->est_partenaire) {
            return redirect()->route('loueur.devenir');
        }

        return view('devenir-loueur.succes');
    }
}