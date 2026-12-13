<?php

namespace App\Http\Controllers;

use App\Models\ContestationAvis;
use App\Models\Evaluation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContestationAvisController extends Controller
{
    public function store(Request $request, Evaluation $evaluation)
    {
        $user = $request->user();
        $reservation = $evaluation->reservation()->with('annonce')->firstOrFail();

        // Seule la personne concernée par l'avis peut le contester
        $concerne = $evaluation->cible === 'client'
            ? $reservation->client_id === $user->id
            : $reservation->annonce->partenaire_id === $user->id;
        abort_unless($concerne, 403);

            $donnees = $request->validate([
            'motif'   => ['required', Rule::in(array_keys(ContestationAvis::MOTIFS))],
            'details' => ['nullable', 'string', 'max:300', Rule::requiredIf($request->input('motif') === 'autre')],
        ]);

        if (! $evaluation->visible) {
            return back()->withErrors(['contestation' => "Cet avis n'est pas publié : il ne peut pas être contesté."]);
        }

        if ($evaluation->created_at->lt(now()->subDays(ContestationAvis::DELAI_JOURS))) {
            return back()->withErrors(['contestation' => 'Le délai pour contester cet avis est dépassé.']);
        }

        if (ContestationAvis::where('evaluation_id', $evaluation->id)->exists()) {
            return back()->withErrors(['contestation' => 'Cet avis a déjà été contesté.']);
        }

        ContestationAvis::create([
            'evaluation_id' => $evaluation->id,
            'auteur_id'     => $user->id,
            'motif'         => $donnees['motif'],
            'details'       => $donnees['details'] ?? null,
        ]);

        return back()->with('succes', "Votre contestation a été transmise à l'administrateur.");
    }
}