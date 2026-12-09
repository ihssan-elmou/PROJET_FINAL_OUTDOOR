<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Hash;
use App\Services\DeuxFacteursService;
use App\Services\AppareilConfianceService;
use Illuminate\Support\Facades\Auth;

class ConnexionController extends Controller{
    public function create()
    {
        return view('auth.connexion');
    }
    
    public function store(Request $request, DeuxFacteursService $deuxFacteurs, AppareilConfianceService $appareils)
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

        if ($utilisateur->statut === 'suspendu') {
        return back()
        ->withErrors(['email' => 'Votre compte est suspendu. Contactez l’administrateur.'])
        ->onlyInput('email');
        }
        $jeton = $request->cookie(AppareilConfianceService::NOM_COOKIE);

        if ($appareils->reconnu($utilisateur, $jeton)) {
            Auth::login($utilisateur, $request->boolean('remember'));

            $request->session()->forget(['2fa_utilisateur_id', '2fa_remember', '2fa_type']);
            $request->session()->regenerate();
            $request->session()->put('2fa_verifie', true);

            if ($utilisateur->est_admin) {
            return redirect()->intended(route('admin.tableau'));
            }

            if ($utilisateur->est_partenaire) {
                return redirect()->intended(route('partenaire.tableau'));
            }

            return redirect()->intended('/');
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
