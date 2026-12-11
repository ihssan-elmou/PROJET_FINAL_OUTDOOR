<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Utilisateur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Notifications\CompteSuspendu;

class UtilisateurController extends Controller
{
    public function index(Request $request): View
    {
        $recherche = $request->string('q')->trim()->toString();
        $statut = $request->query('statut');

        $utilisateurs = Utilisateur::query()
            ->withCount(['reservations', 'annonces'])
            ->when($recherche !== '', function ($requete) use ($recherche) {
                $requete->where(function ($q) use ($recherche) {
                    $q->where('nom', 'like', "%{$recherche}%")
                        ->orWhere('prenom', 'like', "%{$recherche}%")
                        ->orWhere('email', 'like', "%{$recherche}%");
                });
            })
->when(in_array($statut, ['actif', 'suspendu'], true), function ($requete) use ($statut) {
$requete->where('statut', $statut);
})
->when($statut === 'bloque', function ($requete) {
    $requete->where('reservations_bloquees_jusqua', '>', now());
})
            ->orderBy('nom')
            ->paginate(10)
            ->withQueryString();

        return view('admin.utilisateurs', compact('utilisateurs', 'recherche', 'statut'));
    }

        public function suspendre(Utilisateur $utilisateur): RedirectResponse
    {
        abort_if($utilisateur->est_admin, 403);

        if ($utilisateur->statut !== 'suspendu') {
            $utilisateur->statut = 'suspendu';
            $utilisateur->save();
            $utilisateur->notify(new CompteSuspendu());
        }

        return back()->with('succes', 'Compte suspendu.');
    }
    public function reactiver(Utilisateur $utilisateur): RedirectResponse
    {
        $utilisateur->statut = 'actif';
        $utilisateur->save();

        return back()->with('succes', 'Compte réactivé.');
    }
    public function debloquer(Utilisateur $utilisateur): RedirectResponse
 {
    $utilisateur->reservations_bloquees_jusqua = null;
    $utilisateur->save();

    return back()->with('succes', 'Réservations débloquées.');
}
}