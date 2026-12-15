<?php

namespace App\Http\Controllers;

use App\Enums\StatutReservation;
use App\Http\Requests\StoreReclamationRequest;
use App\Models\Reclamation;
use App\Models\Reservation;
use App\Models\Notification;
use App\Services\AgentReclamationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Services\CautionService;

class ReclamationController extends Controller
{
    public function __construct(private AgentReclamationService $agent)
    {
    }

    public function index(): View
    {
        $espace = request('espace', 'client');

        abort_unless(in_array($espace, ['client', 'partenaire'], true), 404);

        $reclamations = Reclamation::with(['reservation.annonce', 'photos'])
            ->where('auteur_id', auth()->id())
            ->where('espace_auteur', $espace)
            ->latest('date_creation')
            ->get();

        // Réclamations déposées contre moi, dans cet espace
        $recues = Reclamation::with(['reservation.annonce', 'photos'])
            ->where('espace_auteur', $espace === 'client' ? 'partenaire' : 'client')
            ->whereHas('reservation', fn ($q) => $espace === 'client'
                ? $q->where('client_id', auth()->id())
                : $q->whereHas('annonce.objet', fn ($o) => $o->where('proprietaire_id', auth()->id())))
            ->latest('date_creation')
            ->get();

        return view('reclamations.index', compact('reclamations', 'recues', 'espace'));
    }

    public function repondre(Request $request, Reclamation $reclamation): RedirectResponse
    {
        abort_unless($reclamation->destinataireId() === (int) auth()->id(), 403);

        $d = $request->validate([
            'reponse'       => ['required', 'in:acceptee,contestee'],
            'reponse_texte' => ['required_if:reponse,contestee', 'nullable', 'string', 'max:2000'],
            'photos'        => ['nullable', 'array', 'max:3'],
            'photos.*'      => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $enregistree = DB::transaction(function () use ($request, $reclamation, $d) {
            $r = Reclamation::whereKey($reclamation->id)->lockForUpdate()->firstOrFail();

            if ($r->statut === 'cloturee' || $r->reponse !== null
                || $r->date_limite_reponse === null || $r->date_limite_reponse->isPast()) {
                return false;
            }

            $r->update(['reponse' => $d['reponse'], 'reponse_texte' => $d['reponse_texte'] ?? null]);
            $this->enregistrerPhotos($r, $request->file('photos', []));

            return true;
        });

        if (! $enregistree) {
            return back()->withErrors(['reclamation' => 'Vous ne pouvez plus répondre à cette réclamation.']);
        }

        return back()->with('succes', 'Réponse enregistrée. L\'agent vous informera de sa décision.');
    }

    private function enregistrerPhotos(Reclamation $reclamation, array $fichiers): void
    {
        foreach ($fichiers as $fichier) {
            $reclamation->photos()->create([
                'auteur_id' => auth()->id(),
                'chemin'    => 'storage/' . $fichier->store('reclamations', 'public'),
            ]);
        }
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

        $plafond = $this->agent->plafond($reservation, $espace, $request->motif);

        if ((float) $request->montant_demande > $plafond) {
            return back()->withInput()->withErrors([
                'montant_demande' => "Le montant maximum pour ce motif est de {$plafond} MAD.",
            ]);
        }

        $reclamation = DB::transaction(function () use ($request, $reservation, $espace) {
            // Réclamation du partenaire : 
            if ($espace === 'partenaire' && ! app(CautionService::class)->bloquerPourLitige($reservation)) {
                return null;
            }

            $reclamation = Reclamation::create([
                'reservation_id'      => $reservation->id,
                'auteur_id'           => auth()->id(),
                'espace_auteur'       => $espace,
                'motif'               => $request->motif,
                'description'         => $request->description,
                'montant_demande'     => $request->montant_demande,
                'statut'              => 'ouverte',
                'date_creation'       => now(),
                'date_limite_reponse' => now()->addHours(AgentReclamationService::DELAI_REPONSE_HEURES),
            ]);
            $this->enregistrerPhotos($reclamation, $request->file('photos'));

            return $reclamation;
        });


        if (! $reclamation) {
            return redirect()
                ->route('reclamations.index', ['espace' => $espace])
                ->withErrors(['reclamation' => 'La caution vient d’être traitée : la réclamation n’est plus possible.']);
        }
        
        Notification::envoyer(
            $reclamation->destinataireId(),
            'Une réclamation a été déposée contre vous. Répondez dans les 48 h depuis « Réclamations ».'
        );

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

                if (now()->greaterThan($reservation->limiteReclamation())) {
            return 'Le délai pour réclamer (jusqu’au ' . $reservation->limiteReclamation()->format('d/m/Y H:i') . ') est dépassé.';
        }

        if ($espace === 'partenaire'
            && ((float) $reservation->caution_montant <= 0
                || $reservation->caution_statut !== \App\Enums\StatutCaution::NonDebitee)) {
            return 'Aucune caution disponible pour cette réservation.';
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