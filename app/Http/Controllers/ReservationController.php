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
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(private ReservationService $service) {}

        public function index()
    {
       $reservations = Reservation::with([
    'annonce',
    'evaluations' => function ($query) {
        $query->where('auteur_id', auth()->id());
    },
    'reclamations' => function ($query) {
        $query->where('auteur_id', auth()->id())
              ->where('espace_auteur', 'client');
    },
])
            ->where('client_id', auth()->id())
            ->latest()->get();

        // Réservations confirmées dont le paiement est encore à faire
        $aPayer = Paiement::where('type', 'location')
            ->where('statut', 'en_attente')
            ->whereIn('reservation_id', $reservations->pluck('id'))
            ->pluck('reservation_id')
            ->all();

        return view('reservations.index', compact('reservations', 'aPayer'));
    }

public function create(Annonce $annonce)
{
    if ((int) $annonce->partenaire_id === (int) auth()->id()) {
        return redirect()->route('annonces.show', $annonce)
            ->withErrors(['reservation' => 'Vous ne pouvez pas réserver votre propre annonce.']);
    }

    return view('reservations.create', compact('annonce'));
}

    /** Vérification en direct (appelée en JavaScript quand le client choisit ses dates). */
    public function disponibilite(Request $request, Annonce $annonce)
    {
        $d = $request->validate([
            'date_debut' => ['required', 'date'],
            'date_fin'   => ['required', 'date', 'after_or_equal:date_debut'],
        ]);

        $libre = $this->service->estDisponible(
            $annonce,
            Carbon::parse($d['date_debut'])->startOfDay(),
            Carbon::parse($d['date_fin'])->startOfDay()
        );

        return response()->json([
            'disponible' => $libre,
            'message'    => $libre ? null : 'Cette période est déjà réservée pour cet objet.',
        ]);
    }

    public function store(StoreReservationRequest $request, Annonce $annonce)
    {
        try {
            $reservation = $this->service->creerDemande(auth()->user(), $annonce, $request->validated());
        } catch (\DomainException $e) { // couvre aussi ChevauchementException
            return back()->withInput()->withErrors(['date_debut' => $e->getMessage()]);
        } catch (\RuntimeException $e) {
        report($e);
        return back()->withErrors(['reservation' => "Le remboursement a été refusé par la passerelle de paiement. La réservation n'a pas été annulée : réessayez plus tard ou contactez le support."]);
    }

try {
    $annonce->partenaire->notify(new DemandeReservation($reservation));
} catch (\Throwable $e) {
    report($e);
}

Notification::envoyer($annonce->partenaire_id, "Nouvelle demande de réservation pour « {$annonce->titre} ».");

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

      $paiement = Paiement::where('reservation_id', $reservation->id)->where('type', 'location')->first();
$paye = $paiement && $paiement->statut === 'paye';

if ($paye) {
    try {
        $reservation->client->notify(new PaiementRecu($paiement));
    } catch (\Throwable $e) {
        report($e);
    }
}

Notification::envoyer($reservation->client_id, "Votre réservation « {$reservation->annonce->titre} » a été confirmée.");

if ($paye) {
    Notification::envoyer($reservation->client_id, "Paiement de {$reservation->prix_total} DH enregistré pour « {$reservation->annonce->titre} ».");
} else {
    $heures = \App\Models\Parametre::valeur('paiement_delai_heures');
    Notification::envoyer($reservation->client_id, "Payez votre réservation « {$reservation->annonce->titre} » dans les {$heures} h depuis « Mes réservations », sinon elle sera annulée.");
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

    Notification::envoyer($reservation->client_id, "Votre demande pour « {$reservation->annonce->titre} » a été refusée.");

    return back()->with('succes', 'Demande refusée.');
}

    public function annuler(Reservation $reservation)
{
    try {
        $reservation = $this->service->annuler($reservation, auth()->user());
    } catch (\DomainException $e) {
        return back()->withErrors(['reservation' => $e->getMessage()]);
    }

    Notification::envoyer($reservation->annonce->partenaire_id, "Le client a annulé sa réservation pour « {$reservation->annonce->titre} ».");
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

Notification::envoyer($reservation->client_id, "Le partenaire a annulé votre réservation pour « {$reservation->annonce->titre} ». Vous êtes remboursé à 100 %.");

    return back()->with('succes', 'Réservation annulée, le client est remboursé à 100 %.');
}
}