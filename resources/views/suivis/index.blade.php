@extends('layouts.app')

@section('titre', 'Mes partenaires suivis | OutDoor')

@section('contenu')
<div class="conteneur">

    <header class="page-entete">
        <small class="surtitre">ESPACE CLIENT</small>
        <h1>Mes partenaires suivis</h1>
        <p class="texte-gris">
            Retrouvez les partenaires que vous suivez et découvrez leurs nouvelles annonces.
        </p>
    </header>

    @if ($partenaires->isEmpty())

        <div class="carte-panneau vide-centre">
            <p>Vous ne suivez encore aucun partenaire.</p>
            <a href="{{ route('annonces.index') }}" class="btn">
                Explorer les annonces
            </a>
        </div>

    @else

        <div class="grille-cartes">

            @foreach ($partenaires as $partenaire)

                <article class="carte-panneau">

                    <div class="avatar">
                        {{ \Illuminate\Support\Str::upper(
                            \Illuminate\Support\Str::substr($partenaire->surnom, 0, 2)
                        ) }}
                    </div>

                    <h2>{{ $partenaire->surnom }}</h2>

                    <p class="texte-gris">
                        {{ $partenaire->ville ?? 'Ville non renseignée' }}
                    </p>

                    <p>
                        <strong>
                            {{ $nbAnnonces->get($partenaire->id, 0) }}
                        </strong>
                        annonce(s) active(s)
                    </p>

                    <a href="{{ route('annonces.index', ['partenaire' => $partenaire->id]) }}"
                       class="btn">
                        Voir ses annonces
                    </a>

                </article>

            @endforeach

        </div>

    @endif

</div>
@endsection