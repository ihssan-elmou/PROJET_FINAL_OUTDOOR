<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    /**
     * Afficher le formulaire de modification du profil.
     */
    public function edit()
    {
        $utilisateur = auth()->user();

        return view('profil.edit', compact('utilisateur'));
    }

    /**
     * Enregistrer les modifications du profil.
     */
    public function update(Request $request)
    {
        $utilisateur = auth()->user();

        $donnees = $request->validate([
            'prenom' => ['required', 'string', 'max:50'],
            'nom' => ['required', 'string', 'max:50'],
            'surnom' => [
                'required',
                'string',
                'max:50',
                Rule::unique('utilisateurs', 'surnom')->ignore($utilisateur->id),
            ],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('utilisateurs', 'email')->ignore($utilisateur->id),
            ],
            'telephone' => ['nullable', 'string', 'max:20'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'ville' => ['nullable', 'string', 'max:60'],
        ]);

        $utilisateur->update($donnees);

        return redirect()
            ->route('profil.edit')
            ->with('succes', 'Votre profil a été mis à jour avec succès.');
    }
}
