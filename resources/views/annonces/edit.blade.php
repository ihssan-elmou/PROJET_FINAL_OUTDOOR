
@extends('layouts.app')

@section('titre', 'Modifier une annonce | OutDoor')

@section('contenu')
<div class="conteneur conteneur-etroit formulaire-annonce">
    <h1>Modifier l'annonce</h1>
    <p class="texte-gris">Mettez à jour les informations de votre équipement.</p>

    <form method="POST" action="{{ route('annonces.update', $annonce) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        @include('annonces._formulaire', ['annonce' => $annonce])

        <button type="submit" class="btn btn-large">
            Enregistrer les modifications
        </button>

        <a href="{{ route('partenaire.tableau') }}" class="btn btn-contour">
            Annuler
        </a>
    </form>
</div>
@endsection
