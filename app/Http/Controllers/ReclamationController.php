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
        $reclamations = Reclamation::with('reservation.annonce')
            ->where('auteur_id', auth()->id())
            ->latest('date_creation')
            ->get();

        return view('reclamations.index', compact('reclamations'));
    }

    public function create(Reservation $reservation): View|RedirectResponse
    {
        if ($erreur = $this->refus($reservation)) {
            return redirect()->route('reclamations.index')->withErrors(['reclamation' => $erreur]);
        }

        return view('reclamations.create', compact('reservation'));
    }

    public function store(StoreReclamationRequest $request, Reservation $reservation): RedirectResponse
    {
        if ($erreur = $this->refus($reservation)) {
            return redirect()->route('reclamations.index')->withErrors(['reclamation' => $erreur]);
        }

        Reclamation::create([
            'reservation_id' => $reservation->id,
            'auteur_id' => auth()->id(),
            'motif' => $request->motif,
            'description' => $request->description,
            'statut' => 'ouverte',
            'date_creation' => now(),
        ]);

        return redirect()->route('reclamations.index')->with('succes', 'Réclamation enregistrée.');
    }

    private function refus(Reservation $reservation): ?string
    {
        $reservation->loadMissing('annonce.objet');
        $userId = auth()->id();

        $estClient = $reservation->client_id === $userId;
        $estPartenaire = $reservation->annonce->objet->proprietaire_id === $userId;
        abort_unless($estClient || $estPartenaire, 403);

        $statutOk = in_array($reservation->statut, [StatutReservation::Confirmee, StatutReservation::Terminee], true);
        if (! $statutOk || $reservation->date_debut->isFuture()) {
            return 'Cette réservation ne peut pas faire l’objet d’une réclamation.';
        }

        if (now()->greaterThan($reservation->date_fin->copy()->endOfDay()->addHours(48))) {
            return 'Le délai de 48 heures après la fin de la location est dépassé.';
        }
        if (Reclamation::where('reservation_id', $reservation->id)->where('auteur_id', $userId)->exists()) {
            return 'Vous avez déjà déposé une réclamation pour cette réservation.';
        }

        return null;
    }
}