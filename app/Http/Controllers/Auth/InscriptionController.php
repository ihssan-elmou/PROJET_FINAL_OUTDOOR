<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use App\Services\DeuxFacteursService;

class InscriptionController extends Controller
{
    public function create()
    {
        return view('auth.inscription');
    }
    
    public function store(Request $request, DeuxFacteursService $deuxFacteurs)
    {
        $donnees = $request->validate([
            'nom'          => ['required', 'string', 'max:50'],
            'prenom'       => ['required', 'string', 'max:50'],
            'surnom'       => ['required', 'string', 'max:50', 'unique:utilisateurs,surnom'],
            'email'        => ['required', 'email', 'max:150', 'unique:utilisateurs,email'],
            'password'     => ['required', 'string', 'min:8', 'confirmed'],
            'telephone'    => ['nullable', 'string', 'max:20'],
            'adresse'      => ['nullable', 'string', 'max:255'],
            'ville'        => ['nullable', 'string', 'max:60'],
            'type_compte'  => ['required', 'in:client,partenaire'],
            'conditions'   => ['accepted'],
        ]);

        $utilisateur = Utilisateur::create([
            'nom'            => $donnees['nom'],
            'prenom'         => $donnees['prenom'],
            'surnom'         => $donnees['surnom'],
            'email'          => $donnees['email'],
            'password'       => $donnees['password'],
            'telephone'      => $donnees['telephone'] ?? null,
            'adresse'        => $donnees['adresse'] ?? null,
            'ville'          => $donnees['ville'] ?? null,
            'est_partenaire' => $donnees['type_compte'] === 'partenaire',
        ]);
            $deuxFacteurs->envoyer($utilisateur, 'inscription');
            $request->session()->put('2fa_utilisateur_id', $utilisateur->id);
            $request->session()->put('2fa_type', 'inscription');

            return redirect()->route('2fa.afficher')
            ->with('status', 'Un code de vérification vous a été envoyé par email.');
    }
}
