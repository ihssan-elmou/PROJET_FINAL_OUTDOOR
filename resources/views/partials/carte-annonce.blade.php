@php
    // Une seule requête par page pour connaître les favoris de l'utilisateur
    $favorisIds = request()->attributes->get('favoris_ids');
    if ($favorisIds === null) {
        $favorisIds = auth()->check()
            ? \App\Models\Favori::where('utilisateur_id', auth()->id())->pluck('annonce_id')->all()
            : [];
        request()->attributes->set('favoris_ids', $favorisIds);
    }
    $estFavori = in_array($annonce->id, $favorisIds);
@endphp

@php
    $photo = $annonce->photo_principale;
@endphp

<article class="carte">
    @auth
    <form method="POST"
      action="{{ route('favoris.basculer', $annonce) }}"
      class="favori-form"
      data-favori-form>
    @csrf

    <button type="submit"
            class="favori-bouton {{ $estFavori ? 'actif' : '' }}"
            aria-label="{{ $estFavori ? 'Retirer des favoris' : 'Ajouter aux favoris' }}">
        <svg viewBox="0 0 24 24">
            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78a5.5 5.5 0 0 0 0-7.78z"/>
        </svg>
    </button>
    </form>
@else
    <a href="{{ route('connexion') }}" class="favori-bouton" aria-label="Connectez-vous pour ajouter aux favoris">
        <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
    </a>
@endauth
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
    @if ($annonce->nb_avis > 0)
        @include('partials.etoiles', ['note' => $annonce->note_moyenne])

        <span>
            <strong>{{ number_format($annonce->note_moyenne, 1, ',', ' ') }}/5</strong>
            ({{ $annonce->nb_avis }} avis)
        </span>
    @else
        @include('partials.etoiles', ['note' => null])
        <span>Pas encore d'avis</span>
    @endif
</div>

        <p class="carte-proprio">Proposé par {{ $annonce->partenaire->surnom }}</p>

        <div class="carte-pied">
            <strong>{{ number_format($annonce->prix_jour, 0, ',', ' ') }} MAD / jour</strong>
            <a href="{{ route('annonces.show', $annonce) }}" class="btn btn-contour">Voir l'annonce</a>
        </div>
    </div>
</article>