<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\SuiviPartenaire;
use App\Models\Utilisateur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SuiviController extends Controller
{
    /** « Partenaires suivis » : la liste du client connecté. */
    public function index()
    {
        $partenaires = Utilisateur::whereIn(
            'id',
            SuiviPartenaire::where('client_id', auth()->id())->select('partenaire_id')
        )->orderBy('surnom')->get();

        // Nombre d'annonces actives de chaque partenaire suivi : [id partenaire => nombre]
        $nbAnnonces = Annonce::actives()
            ->whereHas('objet', fn ($q) => $q->whereIn('proprietaire_id', $partenaires->pluck('id')))
            ->with('objet:id,proprietaire_id')
            ->get()
            ->groupBy(fn ($a) => $a->objet->proprietaire_id)
            ->map->count();

        return view('suivis.index', compact('partenaires', 'nbAnnonces'));
    }

    /** Bouton « Suivre » / « Ne plus suivre ». */
    public function basculer(Request $request, Utilisateur $partenaire): RedirectResponse
    {
        abort_unless($partenaire->est_partenaire, 404);

        if ((int) $partenaire->id === (int) $request->user()->id) {
            return back()->with('erreur', 'Vous ne pouvez pas vous suivre vous-même.');
        }

        $suivi = SuiviPartenaire::firstOrCreate([
            'client_id'     => $request->user()->id,
            'partenaire_id' => $partenaire->id,
        ]);

        if (! $suivi->wasRecentlyCreated) {
            $suivi->delete();

            return back()->with('succes', "Vous ne suivez plus {$partenaire->surnom}.");
        }

        return back()->with('succes', "Vous suivez {$partenaire->surnom} : vous serez prévenu de ses nouvelles annonces et de leurs modifications.");
    }
}