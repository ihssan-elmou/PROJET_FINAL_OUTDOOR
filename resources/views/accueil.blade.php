@extends('layouts.app')

@section('titre', 'Accueil | OutDoor')

@section('contenu')
@php
    // Catégories dans l'ordre de la maquette : nom en base => [libellé affiché, description]
    $infosCategories = [
    'Tentes'               => ['Tentes', 'Abri fiable pour toutes vos aventures', 'tentes.jpg'],
    'Couchage'             => ['Couchage', 'Sacs, matelas et confort nomade', 'couchage.jpg'],
    'Cuisine'              => ['Cuisine', 'Réchauds et cuisine de camp', 'cuisine.jpg'],
    'Éclairage et énergie' => ['Éclairage', 'Lampes et solutions autonomes', 'eclairage-et-energie.jpg'],
    'Mobilier'             => ['Mobilier', 'Tables et chaises pliantes', 'mobilier.jpg'],
    'Caravaning'           => ['Caravaning', 'La liberté sur quatre roues', 'caravaning.jpg'],
    'Randonnée et bivouac' => ['Randonnée', 'Sacs, bâtons et accessoires', 'randonnee-et-bivouac.jpg'],
];
    $categoriesTriees = collect(array_keys($infosCategories))
        ->map(fn ($nom) => $categories->firstWhere('nom', $nom))
        ->filter();

    // Lien du bandeau « Devenir loueur » selon l'état de l'utilisateur
    $estPartenaire = auth()->check() && auth()->user()->est_partenaire;
    $lienLoueur = match (true) {
        ! auth()->check()            => route('inscription', ['type' => 'partenaire']),
        $estPartenaire               => route('partenaire.tableau'),
        Route::has('loueur.devenir') => route('loueur.devenir'),
        default                      => null,
    };
@endphp

{{-- HERO --}}
<section class="hero" style="background-image: linear-gradient(rgba(0,0,0,.35), rgba(0,0,0,.6)), url('{{ asset('images/montagne.jpg') }}');">
    <div class="conteneur hero-contenu">
        <h1>Louez le matériel de camping <em>près de chez vous</em></h1>
        <p>Tout ce qu'il faut pour partir, sans avoir besoin de tout acheter.</p>

        <form method="GET" action="{{ route('annonces.index') }}" class="hero-recherche">
            <div class="hero-champ">
                <label for="h-ville">OÙ ?</label>
                <input type="text" id="h-ville" name="ville" placeholder="Ville...">
            </div>

            <div class="hero-champ">
                <label for="h-debut">QUAND ?</label>
                <div class="hero-dates">
                    <input type="date" id="h-debut" name="date_debut" aria-label="Date de début">
                    <input type="date" name="date_fin" aria-label="Date de fin">
                </div>
            </div>

            <div class="hero-champ">
                <label for="h-categorie">QUOI ?</label>
                <select id="h-categorie" name="categorie">
                    <option value="">Tout le matériel</option>
                    @foreach ($categories as $categorie)
                        <option value="{{ $categorie->id }}">{{ $categorie->nom }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn">Rechercher</button>
        </form>

        <ul class="hero-badges">
            <li>✓ Matériel vérifié</li>
            <li>✓ Réservation sécurisée</li>
            <li>✓ Avis vérifiés</li>
        </ul>
    </div>
</section>

{{-- SÉLECTION PREMIUM --}}
<section class="conteneur section-accueil">
    <div class="section-entete">
        <div>
            <small class="surtitre">SÉLECTION PREMIUM</small>
            <h2>Préparez votre prochaine aventure</h2>
            <p class="texte-gris">Du matériel apprécié par la communauté, disponible près de chez vous.</p>
        </div>

        @if ($premium->isNotEmpty())
            <div class="bascule" role="group" aria-label="Mode d'affichage" data-bascule>
                <button type="button" class="actif" data-vue="mosaique">Mosaïque</button>
                <button type="button" data-vue="carte">Carte</button>
                <button type="button" data-vue="liste">Liste</button>
            </div>
        @endif
    </div>

    @if ($premium->isEmpty())
        <p class="aucun-resultat">
            Aucune annonce premium pour le moment.
            <a href="{{ route('annonces.index') }}" class="texte-vert">Voir toutes les annonces</a>
        </p>
    @else
        <div id="vue-grille" class="grille-cartes">
            @foreach ($premium as $annonce)
                @include('partials.carte-annonce', ['annonce' => $annonce])
            @endforeach
        </div>

        <div id="vue-carte" class="carte-resultats" hidden
             data-annonces="{{ $premium->filter(fn ($a) => $a->latitude !== null && $a->longitude !== null)->map(fn ($a) => [
                 'titre' => $a->titre,
                 'ville' => $a->ville,
                 'lat'   => (float) $a->latitude,
                 'lng'   => (float) $a->longitude,
                 'url'   => route('annonces.show', $a),
                 'prix'  => number_format($a->prix_jour, 0, '.', ''),
             ])->values()->toJson() }}"></div>
    @endif
</section>

{{-- EXPLOREZ PAR CATÉGORIE --}}
<section class="conteneur section-accueil">
    <div class="section-entete">
        <div>
            <small class="surtitre">TOUT POUR PARTIR</small>
            <h2>Explorez par catégorie</h2>
            <p class="texte-gris">Trouvez l'équipement adapté à chaque sortie.</p>
        </div>
    </div>

    <div class="grille-categories">
    @foreach ($categoriesTriees as $categorie)
        @php [$libelle, $description, $image] = $infosCategories[$categorie->nom]; @endphp
        <a href="{{ route('annonces.index', ['categorie' => $categorie->id]) }}" class="categorie-carte"
           style="background-image: linear-gradient(to top, rgba(0,0,0,.72), rgba(0,0,0,.12)), url('{{ asset('images/categories/' . $image) }}'); background-size: cover; background-position: center;">
            <span class="categorie-numero">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="categorie-fleche">→</span>
            <strong>{{ $libelle }}</strong>
            <small>{{ $description }}</small>
        </a>
    @endforeach
</div>
</section>

{{-- POURQUOI LOUER SUR OUTDOOR --}}
<section class="bandeau-vert">
    <div class="conteneur">
        <div class="bandeau-vert-entete">
            <div>
                <small class="surtitre">L'AVENTURE AUTREMENT</small>
                <h2>Pourquoi louer sur OutDoor ?</h2>
            </div>
            <p>Profitez de la nature avec moins de contraintes, moins de dépenses et plus de rencontres locales.</p>
        </div>

        <div class="avantages">
            <div class="avantage">
                <span>01</span>
                <h3>Économisez intelligemment</h3>
                <p>Accédez à du matériel fiable sans investir dans un équipement utilisé quelques jours par an.</p>
            </div>
            <div class="avantage">
                <span>02</span>
                <h3>Louez près de chez vous</h3>
                <p>Retrouvez des passionnés et du matériel disponibles dans votre ville.</p>
            </div>
            <div class="avantage">
                <span>03</span>
                <h3>Partez en confiance</h3>
                <p>Profils évalués, avis vérifiés et paiement débité seulement après confirmation.</p>
            </div>
        </div>
    </div>
</section>

{{-- VOTRE AVENTURE EN TROIS ÉTAPES --}}
<section class="conteneur section-accueil centre">
    <small class="surtitre">SIMPLE ET LOCAL</small>
    <h2>Votre aventure en trois étapes</h2>
    <p class="texte-gris">De la recherche au départ, nous vous accompagnons.</p>

    <div class="grille-etapes">
        <div class="etape-carte">
            <span class="etape-numero">1</span>
            <h3>Trouvez</h3>
            <p>Recherchez par ville, dates et catégorie.</p>
        </div>
        <div class="etape-carte">
            <span class="etape-numero">2</span>
            <h3>Réservez</h3>
            <p>Envoyez votre demande au propriétaire.</p>
        </div>
        <div class="etape-carte">
            <span class="etape-numero">3</span>
            <h3>Partez</h3>
            <p>Récupérez le matériel et profitez.</p>
        </div>
    </div>
</section>

{{-- BANDEAU DEVENIR LOUEUR --}}
@if ($lienLoueur)
    <section class="conteneur section-accueil">
        <div class="bandeau-loueur">
            <div>
                <small class="surtitre">POUR LES PROPRIÉTAIRES</small>
                <h2>Votre matériel dort ? Faites-le voyager.</h2>
                <p>Activez l'espace partenaire sur votre compte et gagnez un revenu complémentaire.</p>
            </div>
            <a href="{{ $lienLoueur }}" class="btn">{{ $estPartenaire ? 'Mon espace partenaire' : 'Devenir loueur' }}</a>
        </div>
    </section>
@endif

@endsection