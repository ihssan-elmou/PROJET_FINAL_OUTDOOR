<?php

namespace App\Http\Controllers;

use App\Enums\StatutAnnonce;
use App\Http\Requests\StoreAnnonceRequest;
use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Photo;
use App\Services\NotificationAnnonceService;
use App\Services\UploadPhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AnnonceController extends Controller
{
    private const CHAMPS_ANNONCE = [
        'titre', 'description', 'prix_jour', 'duree_min','ville', 'latitude', 'longitude',
        'date_dispo', 'date_fin_dispo', 'caution', 'livraison_possible', 'frais_livraison',
    ];

    private const CHAMPS_OBJET = ['categorie_id', 'capacite', 'saison', 'poids_kg', 'marque', 'modele', 'etat'];

    public function __construct(
        private UploadPhotoService $photos,
        private NotificationAnnonceService $suivis,
    ) {
    }

    public function create()
    {
        Gate::authorize('create', Annonce::class);

        return view('annonces.create', [
            'categories' => Categorie::orderBy('nom')->get(),
            'objets'     => Objet::where('proprietaire_id', auth()->id())
                                ->where('archive', false)->orderBy('libelle')->get(),
        ]);
    }

    public function store(StoreAnnonceRequest $request): RedirectResponse
    {
        $v = $request->validated();

        $annonce = DB::transaction(function () use ($v, $request) {
            // Objet existant du partenaire, ou création d'un nouvel objet depuis le formulaire
            $objet = ! empty($v['objet_id'])
                ? Objet::findOrFail($v['objet_id'])
                : Objet::create([
                    'proprietaire_id' => $request->user()->id,
                    'libelle'         => $v['titre'],
                    'description'     => $v['description'] ?? null,
                    'categorie_id'    => $v['categorie_id'],
                    'capacite'        => $v['capacite'] ?? null,
                    'saison'          => $v['saison'] ?? 'toutes_saisons',
                    'poids_kg'        => $v['poids_kg'] ?? null,
                    'marque'          => $v['marque'] ?? null,
                    'modele'          => $v['modele'] ?? null,
                    'etat'            => $v['etat'] ?? 'bon',
                ]);

            $annonce = Annonce::create(Arr::only($v, self::CHAMPS_ANNONCE) + [
                'objet_id' => $objet->id,
                'statut'   => StatutAnnonce::Disponible->value,
            ]);

            $this->enregistrerJours($annonce, $v['jours'] ?? []);

            $this->photos->store($objet, $request->file('photos', []));

            return $annonce;
        });

        // Prévient les clients qui suivent ce partenaire
        $this->suivis->nouvelleAnnonce($annonce);

        return redirect()->route('partenaire.tableau')->with('succes', 'Annonce publiée.');
    }

    public function edit(Annonce $annonce)
    {
        Gate::authorize('update', $annonce);

        return view('annonces.edit', [
            'annonce' => $annonce->load('photos', 'disponibilites'),
            'categories' => Categorie::orderBy('nom')->get(),
        ]);
    }

    public function update(StoreAnnonceRequest $request, Annonce $annonce): RedirectResponse
    {
        Gate::authorize('update', $annonce);
        $v = $request->validated();

        // État des champs importants avant la modification (pour savoir s'il faut prévenir les abonnés)
        $avant = $this->suivis->etatImportant($annonce);

        DB::transaction(function () use ($v, $request, $annonce) {
            $annonce->update(Arr::only($v, self::CHAMPS_ANNONCE));
            $annonce->objet->update(Arr::only($v, self::CHAMPS_OBJET));

            if ($request->hasFile('photos')) {
                $this->photos->store($annonce->objet, $request->file('photos'));
            }
            if ($request->has('jours')) {
                $this->enregistrerJours($annonce, $v['jours'] ?? []);
            }
        });

        // Prévient les clients qui suivent ce partenaire, seulement si un champ important a changé
        $this->suivis->annonceModifiee($annonce->refresh(), $avant);

        return redirect()->route('partenaire.tableau')->with('succes', 'Annonce modifiée.');
    }

    /** Archive : l'annonce devient indisponible (elle disparaît de la recherche). */
    public function destroy(Annonce $annonce): RedirectResponse
    {
        Gate::authorize('delete', $annonce);

        $annonce->update(['statut' => StatutAnnonce::Indisponible->value]);

        return redirect()->route('partenaire.tableau')->with('succes', 'Annonce archivée.');
    }

    public function destroyPhoto(Annonce $annonce, Photo $photo): RedirectResponse
    {
        Gate::authorize('update', $annonce);
        abort_unless((int) $photo->objet_id === (int) $annonce->objet_id, 404);

        $this->photos->delete($photo);

        return back()->with('succes', 'Photo supprimée.');
    }

    private function enregistrerJours(Annonce $annonce, array $jours): void
    {
        $annonce->disponibilites()->delete();
        $annonce->disponibilites()->createMany(
            array_map(fn ($j) => ['jour_semaine' => (int) $j], $jours)
        );
    }
}