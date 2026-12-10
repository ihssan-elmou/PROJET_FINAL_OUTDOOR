<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Utilisateur;
use App\Notifications\ReinitialisationMotDePasse;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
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
        $request->validate(
            ['email' => ['required', 'email', 'exists:utilisateurs,email']],
            [
                'email.required' => 'Écrivez d’abord votre email.',
                'email.email' => 'Cet email n’est pas valide.',
                'email.exists' => 'Aucun compte n’existe avec cet email.',
            ]
        );

        $email = $request->input('email');
        $utilisateur = Utilisateur::where('email', $email)->firstOrFail();
        $code = (string) random_int(100000, 999999);

        Cache::put($this->cle($email), [
            'code' => Hash::make($code),
            'essais' => 0,
            'expire' => now()->addMinutes(10)->timestamp,
        ], 600);

        $utilisateur->notify(new ReinitialisationMotDePasse($code));
        $request->session()->put('mdp_email', $email);

        return redirect()->route('password.reset')
            ->with('status', 'Un code de vérification a été envoyé à ' . $email . '.');
    }

    public function formulaire(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('mdp_email')) {
            return redirect()->route('connexion');
        }

        return view('auth.reinitialiser', [
            'email' => $request->session()->get('mdp_email'),
        ]);
    }

    public function reinitialiser(Request $request): RedirectResponse
    {
        $donnees = $request->validate(
            [
                'email' => ['required', 'email'],
                'code' => ['required', 'digits:6'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ],
            [
                'code.required' => 'Saisissez le code reçu par email.',
                'code.digits' => 'Le code doit contenir 6 chiffres.',
                'password.required' => 'Saisissez un nouveau mot de passe.',
                'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
                'password.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
            ]
        );
        $cle = $this->cle($donnees['email']);
        $infos = Cache::get($cle);
        $utilisateur = Utilisateur::where('email', $donnees['email'])->first();

        if (! $infos || ! $utilisateur || ! Hash::check($donnees['code'], $infos['code'])) {
            if ($infos) {
                $infos['essais']++;

                // 5 essais maximum
                if ($infos['essais'] >= 5) {
                    Cache::forget($cle);
                } else {
                    Cache::put($cle, $infos, max(1, $infos['expire'] - now()->timestamp));
                }
            }

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['code' => 'Code incorrect ou expiré.']);
        }

        Cache::forget($cle);

        $utilisateur->forceFill([
            'password' => $donnees['password'],
            'remember_token' => Str::random(60),
        ])->save();

        $utilisateur->appareilsConfiance()->delete();
        event(new PasswordReset($utilisateur));
        $request->session()->forget('mdp_email');

        return redirect()->route('connexion')
            ->with('status', 'Mot de passe modifié. Vous pouvez vous connecter.');
    }

    private function cle(string $email): string
    {
        return 'mdp_code:' . Str::lower($email);
    }
}