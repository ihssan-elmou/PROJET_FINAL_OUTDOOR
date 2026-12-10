<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePremiumRequest;
use App\Models\Annonce;
use App\Models\Paiement;
use App\Services\PremiumService;
use DomainException;
use Illuminate\Http\RedirectResponse;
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
            ->latest('date_paiement')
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
            $paiement = $this->premium->activer($annonce, (int) $v['formule']);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['annonce_id' => $e->getMessage()]);
        }

        return redirect()->route('premium.index')->with(
            'succes',
            'Paiement de ' . number_format((float) $paiement->montant, 0, ',', ' ')
            . ' MAD reçu. Votre annonce est premium jusqu\'au ' . $annonce->fresh()->premium_fin->format('d/m/Y') . '.'
        );
    }
}