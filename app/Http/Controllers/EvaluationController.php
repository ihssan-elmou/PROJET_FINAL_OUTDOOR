<?php

namespace App\Http\Controllers;

use App\Enums\StatutReservation;
use App\Http\Requests\StoreEvaluationRequest;
use App\Models\Evaluation;
use App\Models\Reservation;
use App\Services\EvaluationService;
use DomainException;
use Illuminate\Http\Request;

class EvaluationController extends Controller
{
    public function __construct(private EvaluationService $service) {}

    public function index(Request $request)
    {
        $user = $request->user();

        // Avis visibles qui me concernent
        $recues = Evaluation::with(['auteur', 'reservation.annonce'])
            ->where('visible', true)
            ->where(function ($q) use ($user) {
                $q->where(fn ($q) => $q->where('cible', 'partenaire')
                        ->whereHas('reservation.annonce.objet', fn ($o) => $o->where('proprietaire_id', $user->id)))
                  ->orWhere(fn ($q) => $q->where('cible', 'client')
                        ->whereHas('reservation', fn ($r) => $r->where('client_id', $user->id)));
            })
            ->latest()
            ->get();

        // Avis que j'ai donnés
        $donnees = Evaluation::with('reservation.annonce')
            ->where('auteur_id', $user->id)
            ->latest()
            ->get();

        // Réservations terminées à évaluer selon l'espace actif
        $aEvaluer = Reservation::with('annonce')
            ->where('statut', StatutReservation::Terminee)
            ->when(
                $request->query('espace') === 'partenaire',
                fn ($q) => $q->whereHas(
                    'annonce.objet',
                    fn ($o) => $o->where('proprietaire_id', $user->id)
                ),
                fn ($q) => $q->where('client_id', $user->id)
            )
            ->whereDoesntHave(
                'evaluations',
                fn ($e) => $e->where('auteur_id', $user->id)
            )
            ->latest('date_fin')
            ->get();

        return view('evaluations.index', compact('recues', 'donnees', 'aEvaluer'));
    }

    public function create(Request $request, Reservation $reservation)
    {
        $user = $request->user();
        $estClient = $user->id === (int) $reservation->client_id;
        $estPartenaire = $user->id === (int) $reservation->annonce->partenaire_id;

        abort_unless($estClient || $estPartenaire, 403);

        if ($reservation->statut !== StatutReservation::Terminee) {
            return redirect()->route('evaluations.index')
                ->withErrors(['evaluation' => "Cette réservation n'est pas terminée."]);
        }

        $dejaFait = Evaluation::where('reservation_id', $reservation->id)
            ->where('auteur_id', $user->id)
            ->exists();

        if ($dejaFait) {
            return redirect()->route('evaluations.index')
                ->withErrors(['evaluation' => 'Vous avez déjà évalué cette réservation.']);
        }

        return view('evaluations.create', compact('reservation', 'estClient'));
    }

    public function store(StoreEvaluationRequest $request, Reservation $reservation)
    {
        $user = $request->user();
        $estClient = $user->id === (int) $reservation->client_id;
        $d = $request->validated();

        try {
            if ($estClient) {
                $this->service->creer(
                    $reservation,
                    $user,
                    'objet',
                    (int) $d['note_objet'],
                    $d['commentaire_objet'] ?? null
                );

                $this->service->creer(
                    $reservation,
                    $user,
                    'partenaire',
                    (int) $d['note_partenaire'],
                    $d['commentaire_partenaire'] ?? null
                );
            } else {
                $this->service->creer(
                    $reservation,
                    $user,
                    'client',
                    (int) $d['note_client'],
                    $d['commentaire_client'] ?? null
                );
            }
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['evaluation' => $e->getMessage()]);
        }

        return redirect()->route('evaluations.index')
            ->with('succes', 'Merci, votre avis est enregistré. Il sera visible quand l\'autre partie aura évalué (ou une semaine après la fin de la location).');
    }
}
