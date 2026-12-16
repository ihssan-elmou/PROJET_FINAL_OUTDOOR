@extends('layouts.app')

@section('titre', 'Mes favoris | OutDoor')

@section('contenu')
<div class="conteneur">
    <header class="page-entete">
        <small class="surtitre">ESPACE CLIENT</small>
        <h1>Mes favoris</h1>
        <p class="texte-gris">Retrouvez les annonces que vous avez gardées de côté.</p>
    </header>

    @if ($annonces->isEmpty())
        <div class="carte-panneau vide-centre">
            <p>Vous n'avez pas encore de favori.</p>
            <a href="{{ route('annonces.index') }}" class="btn">Explorer les annonces</a>
        </div>
    @else
        <div class="grille-cartes">
            @foreach ($annonces as $annonce)
                @include('partials.carte-annonce', ['annonce' => $annonce])
            @endforeach
        </div>

        <div class="pagination-zone">{{ $annonces->links('partials.pagination') }}</div>
    @endif
</div>
@endsection