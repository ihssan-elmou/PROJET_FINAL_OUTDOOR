
@extends('layouts.app')

@section('titre', 'Ajouter une annonce | OutDoor')

@section('contenu')
<div class="conteneur conteneur-etroit formulaire-annonce">
    <h1>Ajouter une annonce</h1>
    <p class="texte-gris">Présentez votre matériel aux aventuriers.</p>

    <form method="POST" action="{{ route('annonces.store') }}" enctype="multipart/form-data">
        @csrf

        @include('annonces._formulaire')

        <button type="submit" class="btn btn-large">
            Publier l'annonce
        </button>
    </form>
</div>
@endsection
