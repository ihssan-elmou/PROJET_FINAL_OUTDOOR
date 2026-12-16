@extends('layouts.partenaire')

@section('titre', 'Ajouter une annonce | OutDoor')

@section('partenaire')
<div class="conteneur-etroit formulaire-annonce">
    <h2>Ajouter une annonce</h2>
    <p class="texte-gris">Présentez votre matériel aux aventuriers.</p>

    <form method="POST" action="{{ route('annonces.store') }}" enctype="multipart/form-data">
        @csrf
        @include('annonces._formulaire')
        <button type="submit" class="btn btn-large">Publier l'annonce</button>
    </form>
</div>
@endsection