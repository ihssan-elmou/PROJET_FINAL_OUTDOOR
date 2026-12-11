<?php

namespace App\Http\Controllers;

use App\Enums\StatutReservation;
use App\Http\Requests\StoreReclamationRequest;
use App\Models\Reclamation;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReclamationController extends Controller
{
    public function index(): View
    {
        $espace = request('espace', 'client');

        abort_unless(in_array($espace, ['client', 'partenaire'], true), 404);

        $reclamations = Reclamation::with('reservation.annonce')
            ->where('auteur_id', auth()->id())
            ->where('espace_auteur', $espace)
            ->latest('date_creation')
            ->get();

        return view('reclamations.index', compact('reclamations'));
    }

    public function create(Reservation $reservation): View|RedirectResponse
    {
        $espace = request('espace', 'client');

        if (! in_array($espace, ['client', 'partenaire'], true)) {
            abort(404);
        }

        if ($erreur = $this->refus($reservation, $espace)) {
            return redirect()
                ->route('reclamations.index', ['espace' => $espace])
                ->withErrors(['reclamation' => $erreur]);
        }

        return view('reclamations.create', compact('reservation', 'espace'));
    }

    public function store(StoreReclamationRequest $request, Reservation $reservation): RedirectResponse
    {
        $espace = $request->query('espace', 'client');

        if (! in_array($espace, ['client', 'partenaire'], true)) {
            abort(404);
        }

        if ($erreur = $this->refus($reservation, $espace)) {
            return redirect()
                ->route('reclamations.index', ['espace' => $espace])
                ->withErrors(['reclamation' => $erreur]);
        }

        Reclamation::create([
            'reservation_id' => $reservation->id,
            'auteur_id' => auth()->id(),
            'espace_auteur' => $espace,
            'motif' => $request->motif,
            'description' => $request->description,
            'statut' => 'ouverte',
            'date_creation' => now(),
        ]);

        return redirect()
            ->route('reclamations.index', ['espace' => $espace])
            ->with('succes', 'Réclamation enregistrée.');
    }

    private function refus(Reservation $reservation, string $espace): ?string
    {
        $reservation->loadMissing('annonce.objet');

        $userId = auth()->id();

        $estClient = $reservation->client_id === $userId;
        $estPartenaire = $reservation->annonce->objet->proprietaire_id === $userId;

        if ($espace === 'client') {
            abort_unless($estClient, 403);
        } else {
            abort_unless($estPartenaire, 403);
        }

        $statutOk = in_array(
            $reservation->statut,
            [StatutReservation::Confirmee, StatutReservation::Terminee],
            true
        );

        if (! $statutOk || $reservation->date_debut->isFuture()) {
            return 'Cette réservation ne peut pas faire l’objet d’une réclamation.';
        }

        if (now()->greaterThan($reservation->date_fin->copy()->endOfDay()->addHours(48))) {
            return 'Le délai de 48 heures après la fin de la location est dépassé.';
        }

        if (
            Reclamation::where('reservation_id', $reservation->id)
                ->where('auteur_id', $userId)
                ->where('espace_auteur', $espace)
                ->exists()
        ) {
            return 'Vous avez déjà déposé une réclamation pour cette réservation.';
        }

        return null;
    }
}