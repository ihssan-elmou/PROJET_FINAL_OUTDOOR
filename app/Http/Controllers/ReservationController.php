<?php
namespace App\Http\Controllers;

use App\Http\Requests\StoreReservationRequest;
use App\Models\Annonce;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Support\Facades\Gate;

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
        return view('reservations.create', compact('annonce'));
    }

    public function store(StoreReservationRequest $request, Annonce $annonce)
    {
        try {
            $this->service->creerDemande(auth()->user(), $annonce, $request->validated());
        } catch (\DomainException $e) { // couvre aussi ChevauchementException
            return back()->withInput()->withErrors(['date_debut' => $e->getMessage()]);
        }

        return redirect()->route('reservations.index')
            ->with('succes', 'Demande envoyée au partenaire.');
    }

    public function confirmer(Reservation $reservation)
    {
        Gate::authorize('decider', $reservation);
        try {
            $this->service->confirmer($reservation);
        } catch (\DomainException $e) {
            return back()->withErrors(['reservation' => $e->getMessage()]);
        }
        return back()->with('succes', 'Réservation confirmée.');
    }

    public function refuser(Reservation $reservation)
    {
        Gate::authorize('decider', $reservation);
        try {
            $this->service->refuser($reservation);
        } catch (\DomainException $e) {
            return back()->withErrors(['reservation' => $e->getMessage()]);
        }
        return back()->with('succes', 'Demande refusée.');
    }
}