
@extends('layouts.app')

@section('titre', 'Accueil | OutDoor')

@section('contenu')

<section class="hero" style="background-image: linear-gradient(rgba(0,0,0,.35), rgba(0,0,0,.55)), url('{{ asset('images/montagne.jpg') }}');">
    <div class="conteneur hero-contenu">
        <span class="hero-pastille">L'AVENTURE COMMENCE ICI</span>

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
                    <option value="">Catégorie</option>

                    @foreach ($categories as $categorie)
                        <option value="{{ $categorie->id }}">
                            {{ $categorie->nom }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn">Rechercher</button>

        </form>
    </div>
</section>


{{-- ANNONCES PREMIUM UNIQUEMENT --}}

@if ($premium->isNotEmpty())

<section class="conteneur section-accueil">
    <div class="section-entete">
        <div>
            <small class="texte-vert">LES PÉPITES DU MOMENT</small>
            <h2>Annonces Premium</h2>
            <p class="texte-gris">Des équipements plébiscités par la communauté.</p>
        </div>
        <a href="{{ route('annonces.index') }}" class="lien-section">Voir toutes les annonces →</a>
    </div>

    <div class="grille-cartes">
        @foreach ($premium as $annonce)
            @include('partials.carte-annonce', ['annonce' => $annonce])
        @endforeach
    </div>
</section>

@elseif ($recentes->isNotEmpty())

<section class="conteneur section-accueil">
    <div class="section-entete">
        <div>
            <small class="texte-vert">PRÈS DE CHEZ VOUS</small>
            <h2>Partez à l'aventure <span class="texte-vert">dès demain</span></h2>
            <p class="texte-gris">Du matériel vérifié, des propriétaires passionnés.</p>
        </div>
        <a href="{{ route('annonces.index') }}" class="lien-section">Voir toutes les annonces →</a>
    </div>

    <div class="grille-cartes">
        @foreach ($recentes as $annonce)
            @include('partials.carte-annonce', ['annonce' => $annonce])
        @endforeach
    </div>
</section>

@endif


{{-- IMAGES DES CATÉGORIES --}}

@php
    $images = [
        'Tentes' => 'tentes.jpg',
        'Couchage' => 'couchage.jpg',
        'Cuisine' => 'cuisine.jpg',
        'Éclairage et énergie'  => 'eclairage-et-energie.jpg',
        'Mobilier' => 'mobilier.jpg',
        'Caravaning' => 'caravaning.jpg',
        'Randonnée et bivouac' => 'randonnee-et-bivouac.jpg',
    ];
@endphp


{{-- CATÉGORIES --}}

<section class="conteneur section-accueil">

    <div class="section-entete">
        <div>
            <small class="texte-vert">TROUVEZ VOTRE ÉQUIPEMENT</small>
            <h2>Une catégorie pour chaque aventure</h2>
        </div>
    </div>

    <div class="grille-categories">

        @foreach ($categories->whereIn('nom', array_keys($images)) as $categorie)

            <a href="{{ route('annonces.index', ['categorie' => $categorie->id]) }}"
               class="categorie-tuile"
               style="background-image: linear-gradient(rgba(0,0,0,.15), rgba(0,0,0,.65)), url('{{ asset('images/categories/' . $images[$categorie->nom]) }}');">

                <strong>{{ $categorie->nom }}</strong>

                <span>Découvrir →</span>

            </a>

        @endforeach

    </div>

</section>

@endsection
