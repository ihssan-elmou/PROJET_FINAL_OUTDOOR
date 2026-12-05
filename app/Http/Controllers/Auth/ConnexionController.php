<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Hash;
use App\Services\DeuxFacteursService;
use Illuminate\Support\Facades\Auth;

class ConnexionController extends Controller{
    public function create()
    {
        return view('auth.connexion');
    }
    
    public function store(Request $request, DeuxFacteursService $deuxFacteurs)
    {
        $identifiants = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $utilisateur = Utilisateur::where('email', $identifiants['email'])->first();

        if (! $utilisateur || ! Hash::check($identifiants['password'], $utilisateur->password)) {
            return back()
                ->withErrors(['email' => 'Email ou mot de passe incorrect.'])
                ->onlyInput('email');
        }
                $deuxFacteurs->envoyer($utilisateur, 'connexion');

        $request->session()->put('2fa_utilisateur_id', $utilisateur->id);
        $request->session()->put('2fa_remember', $request->boolean('remember'));
        $request->session()->put('2fa_type', 'connexion');

        return redirect()->route('2fa.afficher')
        ->with('status', 'Un code de vérification vous a été envoyé par email.');
    }
    
    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('connexion');
    }
}
