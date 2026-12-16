<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePremiumRequest;
use App\Models\Annonce;
use App\Models\Paiement;
use App\Services\Paiement\YouCanPayPasserelle;
use App\Services\PaiementService;
use App\Services\PremiumService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PremiumController extends Controller
{
    public function __construct(private PremiumService $premium)
    {
    }

    /** Page « Mettre en avant mes annonces » (espace partenaire). */
    public function index()
    {
        $id = auth()->id();
        $deMoi = fn ($q) => $q->where('proprietaire_id', $id);

        $annonces = Annonce::actives()
            ->whereHas('objet', $deMoi)
            ->with('photos')
            ->orderBy('titre')
            ->get();

        $historique = Paiement::where('type', 'premium')
            ->whereHas('annonce.objet', $deMoi)
            ->with('annonce')
            ->latest('id')
            ->limit(10)
            ->get();

        $tarifsParAnnonce = $annonces->mapWithKeys(
            fn ($a) => [$a->id => $this->premium->formules($a->categorie_id)]
        );

        return view('premium.index', [
            'annonces'      => $annonces,
            'historique'    => $historique,
            'formules'      => $this->premium->formules(),   // [7 => 90, 15 => 150, 30 => 200]
            'nbPremiums'    => $this->premium->nbPremiumsDuPartenaire(auth()->user()),
            'maxPremiums'   => PremiumService::MAX_PAR_PARTENAIRE,
            'tarifsParAnnonce' => $tarifsParAnnonce,   // [annonce_id => [7 => prix, 15 => prix, 30 => prix]]
        ]);
    }

    public function store(StorePremiumRequest $request): RedirectResponse
    {
        $v = $request->validated();

        $annonce = Annonce::findOrFail($v['annonce_id']);
        Gate::authorize('update', $annonce); // l'annonce doit appartenir au partenaire

        try {
            $paiement = $this->premium->demarrer($annonce, (int) $v['formule']);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['annonce_id' => $e->getMessage()]);
        }

        // Vraie passerelle : le partenaire doit encore payer en ligne.
        if ($paiement->statut === 'en_attente') {
            return redirect()->route('premium.payer', $paiement);
        }

        if ($paiement->statut !== 'paye') {
            return back()->withInput()->withErrors([
                'annonce_id' => 'Le premium n\'a pas pu être activé : l\'annonce n\'est plus éligible.',
            ]);
        }

        return redirect()->route('premium.index')->with(
            'succes',
            'Paiement de ' . number_format((float) $paiement->montant, 0, ',', ' ')
            . ' MAD reçu. Votre annonce est premium jusqu\'au ' . $annonce->fresh()->premium_fin->format('d/m/Y') . '.'
        );
    }

    /** Page de paiement en ligne (YouCan Pay) d'un premium en attente. */
    public function payer(Request $request, Paiement $paiement, YouCanPayPasserelle $passerelle)
    {
        $this->verifierProprietaire($paiement, $request);

        if ($paiement->statut === 'paye') {
            return redirect()->route('premium.index')->with('succes', 'Ce premium est déjà payé.');
        }

        if ($paiement->statut !== 'en_attente') {
            return redirect()->route('premium.index')
                ->with('erreur', 'Ce paiement n\'est plus valable. Recommencez depuis la page Premium.');
        }

        $user = $request->user();
        $jeton = $passerelle->creerJeton(
            $paiement,
            $request->ip(),
            route('premium.retour', $paiement),
            route('premium.retour', $paiement) . '?echec=1',
            [
                'name'         => $user->name,
                'email'        => $user->email,
                'address'      => 'Tétouan',
                'zip_code'     => '93000',
                'city'         => 'Tétouan',
                'state'        => 'Tanger-Tétouan-Al Hoceima',
                'country_code' => 'MA',
                'phone'        => $user->telephone ?? '0600000000',
            ]
        );

        // On réutilise la page de paiement des réservations.
        return view('paiements.payer', [
            'paiement'  => $paiement,
            'jeton'     => $jeton,
            'urlRetour' => route('premium.retour', $paiement),
            'sousTitre' => 'Quelques étapes pour mettre votre annonce en avant.',
        ]);
    }

    /** Retour de YouCan Pay : on vérifie la transaction puis on active le premium. */
    public function retour(Request $request, Paiement $paiement, YouCanPayPasserelle $passerelle, PaiementService $service)
    {
        $this->verifierProprietaire($paiement, $request);

        $transactionId = $request->query('transaction_id');

        if ($request->boolean('echec') || ! $transactionId || ! $passerelle->verifier($transactionId, $paiement)) {
            return redirect()->route('premium.index')->with('erreur', 'Le paiement a échoué. Vous pouvez réessayer.');
        }

        try {
            $resultat = $service->enregistrerPaiementRecu($paiement, $transactionId);
        } catch (\RuntimeException $e) {
            report($e);

            return redirect()->route('premium.index')
                ->with('erreur', 'Le paiement a été reçu mais n\'a pas pu être finalisé. Contactez le support.');
        }

        if ($resultat === 'rembourse') {
            return redirect()->route('premium.index')->with(
                'erreur',
                'Le premium n\'a pas pu être activé (annonce déjà premium, archivée ou limite atteinte) : le paiement est remboursé.'
            );
        }

        $annonce = $paiement->annonce()->first();

        return redirect()->route('premium.index')->with(
            'succes',
            'Paiement reçu. Votre annonce est premium jusqu\'au ' . $annonce->premium_fin->format('d/m/Y') . '.'
        );
    }

    /** Seul le propriétaire de l'annonce peut payer son premium. */
    private function verifierProprietaire(Paiement $paiement, Request $request): void
    {
        $proprietaire = $paiement->annonce?->objet?->proprietaire_id;

        abort_unless(
            $paiement->type === 'premium' && $proprietaire !== null && (int) $proprietaire === (int) $request->user()->id,
            403
        );
    }
}