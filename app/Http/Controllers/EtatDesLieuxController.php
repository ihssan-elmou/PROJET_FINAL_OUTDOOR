<?php

namespace App\Http\Controllers;

use App\Enums\StatutReservation;
use App\Models\EtatDesLieux;
use App\Models\Notification;
use App\Models\Reservation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EtatDesLieuxController extends Controller
{
    public function show(Reservation $reservation): View
    {
        $espace = $this->espace($reservation);
        $etats = $reservation->etatsDesLieux()->get()->keyBy('moment');
        $ouverts = [
            'depart' => $this->ouvert($reservation, 'depart'),
            'retour' => $this->ouvert($reservation, 'retour'),
        ];

        return view('etats.show', compact('reservation', 'espace', 'etats', 'ouverts'));
    }

    public function store(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->espace($reservation);

        $d = $request->validate([
            'moment'      => ['required', 'in:depart,retour'],
            'commentaire' => ['nullable', 'string', 'max:2000'],
            'photos'      => ['required', 'array', 'min:1', 'max:4'],
            'photos.*'    => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if (! $this->ouvert($reservation, $d['moment'])) {
            return back()->withErrors(['etat' => "Cet état des lieux n'est pas ouvert à cette date."]);
        }

        if ($reservation->etatsDesLieux()->where('moment', $d['moment'])->exists()) {
            return back()->withErrors(['etat' => 'Cet état des lieux existe déjà.']);
        }

        try {
            EtatDesLieux::create([
                'reservation_id' => $reservation->id,
                'moment'         => $d['moment'],
                'auteur_id'      => auth()->id(),
                'endommage'      => $request->boolean('endommage'),
                'manquant'       => $request->boolean('manquant'),
                'non_conforme'   => $request->boolean('non_conforme'),
                'commentaire'    => $d['commentaire'] ?? null,
                'photos'         => array_map(
                    fn ($f) => 'storage/' . $f->store('etats', 'public'),
                    array_values($request->file('photos'))
                ),
            ]);
        } catch (UniqueConstraintViolationException $e) {
            return back()->withErrors(['etat' => 'Cet état des lieux existe déjà.']);
        }

        $this->prevenirAutre($reservation, 'Un état des lieux attend votre validation.');

        return back()->with('succes', 'État des lieux enregistré. L\'autre partie doit le valider.');
    }

    public function repondre(Request $request, Reservation $reservation, EtatDesLieux $etat): RedirectResponse
    {
        $this->espace($reservation);
        abort_unless((int) $etat->reservation_id === (int) $reservation->id, 404);
        abort_if((int) $etat->auteur_id === (int) auth()->id(), 403);

        $d = $request->validate(['reponse' => ['required', 'in:valide,desaccord']]);

        // Une seule réponse possible, et seulement dans le délai
        $modifies = now()->lte($reservation->finDeLocation()->addHours(48))
            ? EtatDesLieux::whereKey($etat->id)->whereNull('reponse')
                ->update(['reponse' => $d['reponse'], 'repondu_le' => now()])
            : 0;

        if (! $modifies) {
            return back()->withErrors(['etat' => 'Vous ne pouvez plus répondre.']);
        }

        $this->prevenirAutre($reservation, $d['reponse'] === 'valide'
            ? 'Votre état des lieux a été validé.'
            : "L'autre partie n'est pas d'accord avec votre état des lieux.");

        return back()->with('succes', 'Réponse enregistrée.');
    }

    private function espace(Reservation $reservation): string
    {
        $id = (int) auth()->id();
        $client = $id === (int) $reservation->client_id;
        abort_unless($client || $id === (int) $reservation->annonce->partenaire_id, 403);

        return $client ? 'client' : 'partenaire';
    }

    /** Départ : pendant la location. Retour : du dernier jour jusqu'à 48 h après. */
    private function ouvert(Reservation $reservation, string $moment): bool
    {
        if (! in_array($reservation->statut, [StatutReservation::Confirmee, StatutReservation::Terminee], true)) {
            return false;
        }

        return $moment === 'depart'
            ? now()->between($reservation->date_debut->copy()->startOfDay(), $reservation->finDeLocation())
            : now()->between($reservation->date_fin->copy()->startOfDay(), $reservation->finDeLocation()->addHours(48));
    }

    private function prevenirAutre(Reservation $reservation, string $message): void
    {
        $autre = (int) auth()->id() === (int) $reservation->client_id
            ? $reservation->annonce->partenaire_id
            : $reservation->client_id;

        Notification::envoyer((int) $autre, "{$message} (« {$reservation->annonce->titre} »)");
    }
}
