<?php
namespace App\Http\Controllers;

use App\Http\Requests\StoreReservationRequest;
use App\Models\Annonce;
use App\Models\Reservation;
use App\Notifications\DemandeReservation;
use App\Notifications\ReservationConfirmee;
use App\Services\ReservationService;
use Illuminate\Support\Facades\Gate;
use App\Notifications\ReservationRefusee;
use App\Notifications\InfosClientPartenaire;
use App\Models\Paiement;
use App\Notifications\PaiementRecu;
use App\Notifications\ReservationAnnuleeParPartenaire;

class ReservationController extends Controller
{
    public function __construct(private ReservationService $service) {}

    public function index()
    {
        $reservations = Reservation::with('annonce')
            ->where('client_id', auth()->id())
            ->latest()->get();

        return view('reservations.index', compact('reservations'));
    }

public function create(Annonce $annonce)
{
    if ((int) $annonce->partenaire_id === (int) auth()->id()) {
        return redirect()->route('annonces.show', $annonce)
            ->withErrors(['reservation' => 'Vous ne pouvez pas réserver votre propre annonce.']);
    }

    return view('reservations.create', compact('annonce'));
}

    public function store(StoreReservationRequest $request, Annonce $annonce)
    {
        try {
            $reservation = $this->service->creerDemande(auth()->user(), $annonce, $request->validated());
        } catch (\DomainException $e) { // couvre aussi ChevauchementException
            return back()->withInput()->withErrors(['date_debut' => $e->getMessage()]);
        }

try {
    $annonce->partenaire->notify(new DemandeReservation($reservation));
} catch (\Throwable $e) {
    report($e);
}

        return redirect()->route('reservations.index')
            ->with('succes', 'Demande envoyée au partenaire.');
    }

    public function confirmer(Reservation $reservation)
    {
        Gate::authorize('decider', $reservation);
        try {
            $reservation = $this->service->confirmer($reservation);
        } catch (\DomainException $e) {
            return back()->withErrors(['reservation' => $e->getMessage()]);
        }

        try {
    $reservation->client->notify(new ReservationConfirmee($reservation));
            } catch (\Throwable $e) {
    report($e);
}

try {
    $reservation->annonce->partenaire->notify(new InfosClientPartenaire($reservation));
} catch (\Throwable $e) {
    report($e);
}

try {
    $paiement = Paiement::where('reservation_id', $reservation->id)->where('type', 'location')->first();
    if ($paiement) {
        $reservation->client->notify(new PaiementRecu($paiement));
    }
} catch (\Throwable $e) {
    report($e);
}
        return back()->with('succes', 'Réservation confirmée.');

    }

    public function refuser(Reservation $reservation)
{
    Gate::authorize('decider', $reservation);
    try {
        $reservation = $this->service->refuser($reservation);
    } catch (\DomainException $e) {
        return back()->withErrors(['reservation' => $e->getMessage()]);
    }

    try {
        $reservation->client->notify(new ReservationRefusee($reservation));
    } catch (\Throwable $e) {
        report($e);
    }

    return back()->with('succes', 'Demande refusée.');
}

    public function annuler(Reservation $reservation)
{
    try {
        $this->service->annuler($reservation, auth()->user());
    } catch (\DomainException $e) {
        return back()->withErrors(['reservation' => $e->getMessage()]);
    }

    return back()->with('succes', 'Réservation annulée.');
}
public function annulerParPartenaire(Reservation $reservation)
{
    Gate::authorize('decider', $reservation);
    try {
        $reservation = $this->service->annulerParPartenaire($reservation, auth()->user());
    } catch (\DomainException $e) {
        return back()->withErrors(['reservation' => $e->getMessage()]);
    }

    try {
        $reservation->client->notify(new ReservationAnnuleeParPartenaire($reservation));
    } catch (\Throwable $e) {
        report($e);
    }

    return back()->with('succes', 'Réservation annulée, le client est remboursé à 100 %.');
}
}