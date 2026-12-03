@php
    $photo = $annonce->photo_principale;
@endphp

<article class="carte">
    <a href="{{ route('annonces.show', $annonce) }}" class="carte-image">
        @if ($photo)
            <img src="{{ $photo->url }}" alt="{{ $annonce->titre }}" loading="lazy">
        @else
            <div class="carte-sans-photo">Pas de photo</div>
        @endif

        @if ($annonce->est_premium)
            <span class="badge-premium">Premium</span>
        @endif
    </a>

    <div class="carte-corps">
        <p class="carte-lieu">{{ $annonce->categorie->nom }} · {{ $annonce->ville }}</p>
        <h3 class="carte-titre">{{ $annonce->titre }}</h3>

        <div class="carte-note">
            @include('partials.etoiles', ['note' => null])
            <span>Pas encore d'avis</span>
        </div>

        <p class="carte-proprio">Proposé par {{ $annonce->partenaire->surnom }}</p>

        <div class="carte-pied">
            <strong>{{ number_format($annonce->prix_jour, 0, ',', ' ') }} MAD / jour</strong>
            <a href="{{ route('annonces.show', $annonce) }}" class="btn btn-contour">Voir l'annonce</a>
        </div>
    </div>
</article>