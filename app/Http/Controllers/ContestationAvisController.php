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

        // Charger les informations nécessaires
        $evaluation->load('reservation.annonce.objet');

        $reservation = $evaluation->reservation;

        // Vérifier que l'avis est visible et non masqué
        abort_unless($evaluation->visible && !$evaluation->masque, 404);

        // Vérifier que l'utilisateur est bien la personne évaluée
        $estConcerne = false;

        if ($evaluation->cible === 'partenaire') {
            $estConcerne = $reservation->annonce->objet->proprietaire_id == $user->id;
        } elseif ($evaluation->cible === 'client') {
            $estConcerne = $reservation->client_id == $user->id;
        }

        abort_unless($estConcerne, 403);

        // Vérifier que cet avis n'a pas déjà été contesté par cet utilisateur
        $dejaConteste = ContestationAvis::where('evaluation_id', $evaluation->id)
            ->where('auteur_id', $user->id)
            ->exists();

        if ($dejaConteste) {
            return back()->withErrors([
                'contestation' => 'Vous avez déjà contesté cet avis.'
            ]);
        }

        // Valider les données du formulaire
        $donnees = $request->validate([
            'motif' => [
                'required',
                Rule::in(array_keys(ContestationAvis::MOTIFS)),
            ],
            'details' => [
                'required_if:motif,autre',
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        // Enregistrer la contestation
        ContestationAvis::create([
            'evaluation_id' => $evaluation->id,
            'auteur_id' => $user->id,
            'motif' => $donnees['motif'],
            'details' => $donnees['details'] ?? null,
            'statut' => 'ouverte',
        ]);

        return back()->with(
            'succes',
            'Votre contestation a été envoyée avec succès.'
        );
    }
}