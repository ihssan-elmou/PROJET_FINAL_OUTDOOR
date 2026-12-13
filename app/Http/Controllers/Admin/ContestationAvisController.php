<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContestationAvis;
use App\Models\EtatDesLieux;
use App\Models\Evaluation;
use App\Models\Reclamation;
use App\Notifications\AvisMasque;
use App\Notifications\ContestationAvisTraitee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ContestationAvisController extends Controller
{
    public function index(): View
    {
        $contestations = ContestationAvis::with([
                'auteur',
                'evaluation.auteur',
                'evaluation.reservation.annonce',
                'evaluation.reservation.client',
            ])
            ->where('statut', 'ouverte')
            ->oldest()
            ->paginate(10);

        $reservationIds = $contestations->pluck('evaluation.reservation_id')->unique()->all();

        $autresAvis = Evaluation::with('auteur')->whereIn('reservation_id', $reservationIds)->get()->groupBy('reservation_id');
        $etats = EtatDesLieux::whereIn('reservation_id', $reservationIds)->get()->groupBy('reservation_id');
        $reclamations = Reclamation::whereIn('reservation_id', $reservationIds)->get()->groupBy('reservation_id');

        return view('admin.avis-contestes', compact('contestations', 'autresAvis', 'etats', 'reclamations'));
    }

    public function decider(Request $request, ContestationAvis $contestation): RedirectResponse
    {
        $sac = 'contestation_'.$contestation->id;

        $donnees = $request->validateWithBag($sac, [
            'decision' => ['required', 'in:masquer,conserver'],
            'reponse_admin' => ['required', 'string', 'max:255'],
        ], [
            'reponse_admin.required' => 'Écrivez le motif de votre décision.',
            'reponse_admin.max' => 'Le motif ne doit pas dépasser 255 caractères.',
        ]);

        if ($contestation->statut !== 'ouverte') {
            return back()->withErrors(
                ['decision' => 'Cette contestation a déjà été traitée : la décision est définitive.'],
                $sac
            );
        }

        $masquer = $donnees['decision'] === 'masquer';
        $evaluation = $contestation->evaluation;

        DB::transaction(function () use ($contestation, $evaluation, $donnees, $masquer) {
            if ($masquer) {
                $evaluation->update([
                    'masque' => true,
                    'visible' => false,
                    'motif_masquage' => $donnees['reponse_admin'],
                    'masque_le' => now(),
                ]);
            }

            $contestation->update([
                'statut' => $masquer ? 'acceptee' : 'refusee',
                'reponse_admin' => $donnees['reponse_admin'],
                'traitee_le' => now(),
            ]);
        });

        $contestation->auteur->notify(new ContestationAvisTraitee($contestation));

        if ($masquer) {
            $evaluation->auteur->notify(new AvisMasque($evaluation));
        }

        return redirect()->route('admin.avis-contestes.index')
            ->with('succes', $masquer ? 'Avis masqué.' : 'Avis conservé.');
    }
}