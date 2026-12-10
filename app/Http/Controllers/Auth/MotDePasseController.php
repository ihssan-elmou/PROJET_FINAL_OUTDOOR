<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Utilisateur;
use App\Notifications\ReinitialisationMotDePasse;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MotDePasseController extends Controller
{
    public function demande(): View
    {
        return view('auth.mot-de-passe');
    }

    public function envoyer(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink(
            $request->only('email'),
            function ($utilisateur, $token) {
                $utilisateur->notify(new ReinitialisationMotDePasse($token));
            }
        );

        // Même réponse que l'email existe ou non (pas de fuite d'information)
        return back()->with('status', 'Si cette adresse correspond à un compte, un lien de réinitialisation vient d’être envoyé.');
    }

    public function formulaire(Request $request, string $token): View
    {
        return view('auth.reinitialiser', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function reinitialiser(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $statut = Password::reset(
            $donnees,
            function (Utilisateur $utilisateur, string $motDePasse) {
                $utilisateur->forceFill([
                    'password' => $motDePasse,
                    'remember_token' => Str::random(60),
                ])->save();

                $utilisateur->appareilsConfiance()->delete();

                event(new PasswordReset($utilisateur));
            }
        );

        if ($statut !== Password::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Ce lien est invalide ou a expiré. Refaites une demande.']);
        }

        return redirect()->route('connexion')
            ->with('status', 'Mot de passe modifié. Vous pouvez vous connecter.');
    }
}