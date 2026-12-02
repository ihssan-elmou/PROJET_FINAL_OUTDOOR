@extends('layouts.app')

@section('titre', 'Accueil | OutDoor')

@section('contenu')
    <div class="conteneur">
        <div class="grille-cartes">
            @foreach ($recentes as $annonce)
                @include('partials.carte-annonce', ['annonce' => $annonce])
            @endforeach
        </div>
    </div>
@endsection