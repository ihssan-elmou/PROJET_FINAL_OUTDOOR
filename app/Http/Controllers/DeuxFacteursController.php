<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Utilisateur;
use App\Services\AppareilConfianceService;
use App\Services\DeuxFacteursService;
use Illuminate\Support\Facades\Auth;

class DeuxFacteursController extends Controller
{
    public function show(Request $request)
    {
        if (! $request->session()->has('2fa_utilisateur_id')) {
            return redirect()->route('connexion');
        }

        return view('auth.code2fa');
    }

    public function verify(Request $request, DeuxFacteursService $deuxFacteurs, AppareilConfianceService $appareils)
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $id = $request->session()->get('2fa_utilisateur_id');
        $utilisateur = $id ? Utilisateur::find($id) : null;

        if (! $utilisateur) {
        if ($utilisateur->statut === 'suspendu') {
        return redirect()->route('connexion')
        ->withErrors(['email' => 'Votre compte est suspendu. Contactez l’administrateur.']);
        }
            return redirect()->route('connexion');
        }

        $type = $request->session()->get('2fa_type', 'connexion');

        if (! $deuxFacteurs->verifier($utilisateur, $request->input('code'), $type)) {
            return back()->withErrors(['code' => 'Code incorrect ou expiré.']);
        }
        if ($request->session()->get('2fa_type') === 'inscription' && ! $utilisateur->email_verifie_le) {
            $utilisateur->email_verifie_le = now();
            $utilisateur->save();
        }

        Auth::login($utilisateur, (bool) $request->session()->get('2fa_remember', false));

    if ($request->boolean('appareil_confiance')) {
            $jeton = $appareils->creer($utilisateur);

            cookie()->queue(
                AppareilConfianceService::NOM_COOKIE,
                $jeton,
                AppareilConfianceService::DUREE_JOURS * 24 * 60
            );
        }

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

    public function resend(Request $request, DeuxFacteursService $deuxFacteurs)
    {
        $id = $request->session()->get('2fa_utilisateur_id');
        $utilisateur = $id ? Utilisateur::find($id) : null;

        if (! $utilisateur) {
            return redirect()->route('connexion');
        }

        $type = $request->session()->get('2fa_type', 'connexion');

        $deuxFacteurs->envoyer($utilisateur, $type);
        return back()->with('status', 'Un nouveau code vous a été envoyé par email.');
    }
}