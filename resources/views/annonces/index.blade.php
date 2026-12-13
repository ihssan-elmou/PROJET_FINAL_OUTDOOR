@extends('layouts.app')

@section('titre', 'Annonces | OutDoor')

@section('contenu')
<div class="conteneur">

    <header class="entete-resultats">
        <h1>
            Votre prochaine aventure
            @if (request('ville'))
                à <span class="texte-vert">{{ request('ville') }}</span>
            @endif
        </h1>
        <p>
            {{ $annonces->total() }} équipement(s) disponible(s)
            @if (request('date_debut') && request('date_fin'))
                du {{ \Carbon\Carbon::parse(request('date_debut'))->format('d/m/Y') }}
                au {{ \Carbon\Carbon::parse(request('date_fin'))->format('d/m/Y') }}
            @endif
        </p>
    </header>

    <div class="page-annonces">

        <aside class="filtres">
            <div class="filtres-titre">
                <h2>Filtres</h2>
                <a href="{{ route('annonces.index') }}" class="lien-reinit">Réinitialiser</a>
            </div>

            <form id="form-filtres" method="GET" action="{{ route('annonces.index') }}">

                <div class="champ">
                    <label for="ville">Ville</label>
                    <input type="text" id="ville" name="ville" value="{{ request('ville') }}" placeholder="Tétouan">
                </div>

                <div class="champ">
                    <label for="categorie">Catégorie</label>
                    <select id="categorie" name="categorie">
                        <option value="">Toutes les catégories</option>
                        @foreach ($categories as $categorie)
                            <option value="{{ $categorie->id }}" @selected(request('categorie') == $categorie->id)>
                                {{ $categorie->nom }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Filtre par note de l'objet --}}
                <div class="champ">
                    <label for="note_objet">Note de l'objet</label>
                    <select id="note_objet" name="note_objet">
                        <option value="">Toutes les notes</option>
                        @for ($note = 5; $note >= 1; $note--)
                            <option value="{{ $note }}" @selected(request('note_objet') == $note)>
                                {{ $note }} étoiles et plus
                            </option>
                        @endfor
                    </select>
                </div>

                {{-- Filtre par note du partenaire --}}
                <div class="champ">
                    <label for="note_partenaire">Note du partenaire</label>
                    <select id="note_partenaire" name="note_partenaire">
                        <option value="">Toutes les notes</option>
                        @for ($note = 5; $note >= 1; $note--)
                            <option value="{{ $note }}" @selected(request('note_partenaire') == $note)>
                                {{ $note }} étoiles et plus
                            </option>
                        @endfor
                    </select>
                </div>

                <div class="champ">
                    <label for="prix_max">
                        Prix par jour : jusqu'à <output id="valeur-prix">{{ request('prix_max', 5000) }}</output> MAD
                    </label>
                    <input type="range" id="prix_max" name="prix_max" min="50" max="5000" step="50"
                           value="{{ request('prix_max', 5000) }}"
                           oninput="document.getElementById('valeur-prix').textContent = this.value">
                </div>

                <div class="champ">
                    <label for="date_debut">Du</label>
                    <input type="date" id="date_debut" name="date_debut" value="{{ request('date_debut') }}">
                </div>

                <div class="champ">
                    <label for="date_fin">Au</label>
                    <input type="date" id="date_fin" name="date_fin" value="{{ request('date_fin') }}">
                </div>

                <label class="interrupteur">
                    <span>Livraison possible</span>
                    <input type="checkbox" name="livraison" value="1" @checked(request()->boolean('livraison'))>
                </label>

                <button type="submit" class="btn">Afficher {{ $annonces->total() }} résultats</button>
            </form>
        </aside>

        <section class="resultats">
            <div class="barre-resultats">
                <strong>{{ $annonces->total() }} résultats</strong>

                <label class="tri">
                    Trier par
                    <select name="tri" form="form-filtres" onchange="this.form.submit()">
                        <option value="recommandees" @selected(request('tri', 'recommandees') === 'recommandees')>Recommandées</option>
                        <option value="prix_asc" @selected(request('tri') === 'prix_asc')>Prix croissant</option>
                        <option value="prix_desc" @selected(request('tri') === 'prix_desc')>Prix décroissant</option>
                        <option value="recentes" @selected(request('tri') === 'recentes')>Plus récentes</option>
                    </select>
                </label>
            </div>

            @if ($annonces->isNotEmpty())
                <div
                    id="carte-resultats"
                    class="carte-resultats"
                    data-annonces="{{ $annonces->getCollection()->filter(fn ($a) => $a->latitude !== null && $a->longitude !== null)->map(fn ($a) => [
                        'titre' => $a->titre,
                        'ville' => $a->ville,
                        'lat'   => (float) $a->latitude,
                        'lng'   => (float) $a->longitude,
                        'url'   => route('annonces.show', $a),
                        'prix'  => number_format($a->prix_jour, 0, '.', ''),
                    ])->values()->toJson() }}"
                ></div>
            @endif

            @if ($annonces->isEmpty())
                <p class="aucun-resultat">Aucune annonce ne correspond à votre recherche.</p>
            @else
                <div class="grille-cartes">
                    @foreach ($annonces as $annonce)
                        @include('partials.carte-annonce', ['annonce' => $annonce])
                    @endforeach
                </div>
            @endif

            <div class="pagination-zone">
                {{ $annonces->links('partials.pagination') }}
            </div>
        </section>

    </div>
</div>
@endsection