<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Evaluation;
use App\Models\SuiviPartenaire;
use Illuminate\Http\Request;


class CatalogueController extends Controller
{
        public function index(Request $request)
    {
        $requete = Annonce::actives()->sansDemandeEnAttente()
            ->dansVille($request->input('ville'))
            ->deCategorie($request->input('categorie'))
            ->parPrix($request->input('prix_min'), $request->input('prix_max'))
            ->disponible($request->input('date_debut'), $request->input('date_fin'))
            ->avecLivraison($request->boolean('livraison'))
            ->with(['photos', 'categorie', 'partenaire']);
                    // Filtrer par partenaire
        if ($request->filled('partenaire')) {
            $requete->whereHas('objet', function ($q) use ($request) {
                $q->where('proprietaire_id', $request->input('partenaire'));
            });
        }
                    $requete->addSelect([
            'note_moyenne' => Evaluation::query()
                ->selectRaw('AVG(evaluations.note)')
                ->join('reservations', 'reservations.id', '=', 'evaluations.reservation_id')
                ->whereColumn('reservations.annonce_id', 'annonces.id')
                ->where('evaluations.cible', 'objet')
                ->where('evaluations.visible', true),

            'nb_avis' => Evaluation::query()
                ->selectRaw('COUNT(*)')
                ->join('reservations', 'reservations.id', '=', 'evaluations.reservation_id')
                ->whereColumn('reservations.annonce_id', 'annonces.id')
                ->where('evaluations.cible', 'objet')
                ->where('evaluations.visible', true),
        ]);

                // Filtrer par note moyenne de l'objet
        if ($request->filled('note_objet')) {
            $requete->whereRaw(
                '(SELECT AVG(evaluations.note)
                  FROM evaluations
                  INNER JOIN reservations
                    ON reservations.id = evaluations.reservation_id
                  WHERE reservations.annonce_id = annonces.id
                    AND evaluations.cible = ?
                    AND evaluations.visible = ?) >= ?',
                ['objet', true, (int) $request->input('note_objet')]
            );
        }

        // Filtrer par note moyenne du partenaire
        if ($request->filled('note_partenaire')) {
            $requete->whereRaw(
                '(SELECT AVG(evaluations.note)
                  FROM evaluations
                  INNER JOIN reservations
                    ON reservations.id = evaluations.reservation_id
                  INNER JOIN annonces AS annonces_evaluees
                    ON annonces_evaluees.id = reservations.annonce_id
                  INNER JOIN objets AS objets_evalues
                    ON objets_evalues.id = annonces_evaluees.objet_id
                  WHERE objets_evalues.proprietaire_id = (
                      SELECT objets_proprietaire.proprietaire_id
                      FROM objets AS objets_proprietaire
                      WHERE objets_proprietaire.id = annonces.objet_id
                  )
                  AND evaluations.cible = ?
                  AND evaluations.visible = ?) >= ?',
                ['partenaire', true, (int) $request->input('note_partenaire')]
            );
        }
        match ($request->input('tri')) {
            'prix_asc'  => $requete->orderBy('prix_jour'),
            'prix_desc' => $requete->orderByDesc('prix_jour'),
            'recentes'  => $requete->latest('id'),
            default     => $requete
                ->orderByRaw('COALESCE(premium_debut <= ? AND premium_fin >= ?, 0) DESC', [today()->toDateString(), today()->toDateString()])
                ->latest('id'),
        };

        $annonces = $requete->paginate(8)->withQueryString();

        $categories = Categorie::whereNotNull('parent_id')->orderBy('nom')->get();

        return view('annonces.index', compact('annonces', 'categories'));
    }

    public function show(Annonce $annonce)
    {
        abort_if($annonce->archivee, 404);

        $annonce->load(['photos', 'categorie', 'partenaire']);

       $offresPremium = Annonce::actives()
    ->sansDemandeEnAttente()
    ->premium()
    ->where('id', '!=', $annonce->id)
    ->whereHas('objet', fn ($q) => $q->where('categorie_id', $annonce->categorie_id))
    ->with([
        'objet',
        'photos',
        'categorie',
        'partenaire',
    ])
    ->addSelect([
        'note_moyenne' => Evaluation::query()
            ->selectRaw('AVG(evaluations.note)')
            ->join('reservations', 'reservations.id', '=', 'evaluations.reservation_id')
            ->whereColumn('reservations.annonce_id', 'annonces.id')
            ->where('evaluations.cible', 'objet')
            ->where('evaluations.visible', true),

        'nb_avis' => Evaluation::query()
            ->selectRaw('COUNT(*)')
            ->join('reservations', 'reservations.id', '=', 'evaluations.reservation_id')
            ->whereColumn('reservations.annonce_id', 'annonces.id')
            ->where('evaluations.cible', 'objet')
            ->where('evaluations.visible', true),
    ])
    ->limit(4)
    ->get();

        // Avis publiés sur cet objet (cahier des charges : visibles quand les deux ont répondu, ou après 7 jours)
        $avisObjet = Evaluation::with('auteur')
            ->where('cible', 'objet')
            ->where('visible', true)
            ->whereHas('reservation', fn ($q) => $q->where('annonce_id', $annonce->id))
            ->latest('date_reponse')
            ->get();
        $noteObjet = $avisObjet->avg('note');

        // Réputation du partenaire (avis publiés sur lui, toutes annonces confondues)
        $avisPartenaire = Evaluation::where('cible', 'partenaire')
            ->where('visible', true)
            ->whereHas('reservation.annonce.objet', fn ($q) => $q->where('proprietaire_id', $annonce->partenaire_id));
        $notePartenaire = $avisPartenaire->avg('note');
        $nbAvisPartenaire = $avisPartenaire->count();

        $estSuivi = auth()->check()
    && auth()->id() !== $annonce->partenaire->id
    && SuiviPartenaire::where('client_id', auth()->id())
        ->where('partenaire_id', $annonce->partenaire->id)
        ->exists();

        return view('annonces.show', compact(
            'annonce', 'offresPremium', 'avisObjet', 'noteObjet', 'notePartenaire', 'nbAvisPartenaire' ,'estSuivi'
        ));
    }

}