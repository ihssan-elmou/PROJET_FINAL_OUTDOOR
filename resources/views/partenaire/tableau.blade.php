@extends('layouts.app')

@section('titre', 'Espace partenaire | OutDoor')

@section('contenu')
<div class="conteneur">

    <div class="fiche-entete">
        <div>
            <h1>Bonjour {{ auth()->user()->prenom }} !</h1>
            <p class="fiche-lieu">Voici ce qui se passe avec vos équipements.</p>
        </div>
        <a href="{{ route('annonces.create') }}" class="btn">+ Ajouter une annonce</a>
    </div>

    <div class="stats">
        <div><strong>{{ $nbAnnoncesActives }}</strong><span>Annonces actives</span></div>
        <div><strong>{{ $demandes->count() }}</strong><span>Demandes en attente</span></div>
        <div><strong>{{ $nbConfirmees }}</strong><span>Réservations confirmées</span></div>
    </div>

    <section class="fiche-bloc">
        <h2>Demandes à traiter</h2>
        @forelse ($demandes as $r)
            <article class="ligne">
                <div class="ligne-dates">
                    <strong>{{ $r->date_debut->format('d/m') }}</strong>
                    <span>→ {{ $r->date_fin->format('d/m') }}</span>
                </div>
                <div class="ligne-corps">
                    <strong>{{ $r->annonce->titre }}</strong>
                    <small class="texte-gris">
    {{ $r->client->surnom }} · Total {{ number_format($r->prix_total, 2, ',', ' ') }} DH
</small>
                </div>
                <div class="ligne-actions">
                    <form method="POST" action="{{ route('reservations.confirmer', $r) }}">
                        @csrf @method('PATCH')
                        <button class="btn" type="submit">Confirmer</button>
                    </form>
                    <form method="POST" action="{{ route('reservations.refuser', $r) }}">
                        @csrf @method('PATCH')
                        <button class="btn btn-danger" type="submit">Refuser</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="texte-gris">Aucune demande en attente.</p>
        @endforelse
    </section>

    <section class="fiche-bloc">
        <h2>Mes annonces</h2>
        @if ($annonces->isEmpty())
            <p class="aucun-resultat">Vous n'avez pas encore d'annonce.</p>
        @else
            <div class="grille-cartes">
                @foreach ($annonces as $annonce)
                    <div class="carte">
                        <a class="carte-image" href="{{ route('annonces.show', $annonce) }}">
                            @if ($annonce->photo_principale)
                                <img src="{{ $annonce->photo_principale->url }}" alt="{{ $annonce->titre }}">
                            @else
                                <div class="carte-sans-photo">Pas de photo</div>
                            @endif
                            @if ($annonce->est_premium) <span class="badge-premium">Premium</span> @endif
                        </a>
                        <div class="carte-corps">
                            <p class="carte-lieu">{{ $annonce->ville }} · {{ $annonce->categorie->nom }}</p>
                            <h3 class="carte-titre">{{ $annonce->titre }}</h3>
                            @if ($annonce->archivee) <small class="texte-gris">Archivée</small> @endif
                            <div class="carte-pied">
                                <strong>{{ number_format($annonce->prix_jour, 0, ',', ' ') }} DH / jour</strong>
                                <span class="ligne-actions">
                                    <a class="btn btn-contour" href="{{ route('annonces.edit', $annonce) }}">Modifier</a>
                                    @unless ($annonce->archivee)
                                    <form method="POST" action="{{ route('annonces.destroy', $annonce) }}"
                                          onsubmit="return confirm('Archiver cette annonce ?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-contour" type="submit">Archiver</button>
                                    </form>
                                    @endunless
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="pagination-zone">{{ $annonces->links('partials.pagination') }}</div>
        @endif
    </section>
</div>
@endsection