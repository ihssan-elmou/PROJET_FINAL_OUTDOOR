<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnnonceRequest;
use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Photo;
use App\Services\UploadPhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AnnonceController extends Controller
{
    public function __construct(private UploadPhotoService $photos)
    {
    }

    public function create()
    {
        Gate::authorize('create', Annonce::class);

        return view('annonces.create', [
            'categories' => Categorie::orderBy('nom')->get(),
        ]);
    }

    public function store(StoreAnnonceRequest $request): RedirectResponse
    {
        $donnees = $request->safe()->except('photos');
        $donnees['partenaire_id'] = $request->user()->id;

        DB::transaction(function () use ($donnees, $request) {
            $annonce = Annonce::create($donnees);
            $this->photos->store($annonce, $request->file('photos', []));
        });

        return redirect()->route('partenaire.tableau')
            ->with('succes', 'Annonce publiée.');
    }

    public function edit(Annonce $annonce)
    {
        Gate::authorize('update', $annonce);

        return view('annonces.edit', [
            'annonce'    => $annonce->load('photos'),
            'categories' => Categorie::orderBy('nom')->get(),
        ]);
    }

    public function update(StoreAnnonceRequest $request, Annonce $annonce): RedirectResponse
    {
        Gate::authorize('update', $annonce);

        DB::transaction(function () use ($request, $annonce) {
            $annonce->update($request->safe()->except('photos'));

            if ($request->hasFile('photos')) {
                $this->photos->store($annonce, $request->file('photos'));
            }
        });

        return redirect()->route('partenaire.tableau')
            ->with('succes', 'Annonce modifiée.');
    }

    /** Archive l'annonce (elle disparaît de la recherche mais reste en base). */
    public function destroy(Annonce $annonce): RedirectResponse
    {
        Gate::authorize('delete', $annonce);

        $annonce->update(['archivee' => true]);

        return redirect()->route('partenaire.tableau')
            ->with('succes', 'Annonce archivée.');
    }

    public function destroyPhoto(Annonce $annonce, Photo $photo): RedirectResponse
    {
        Gate::authorize('update', $annonce);
        abort_unless($photo->annonce_id === $annonce->id, 404);

        $this->photos->delete($photo);

        return back()->with('succes', 'Photo supprimée.');
    }
}