@extends('layouts.partenaire')

@section('titre', 'Modifier une annonce | OutDoor')

@section('partenaire')
<div class="conteneur-etroit formulaire-annonce">
    <h2>Modifier l'annonce</h2>
    <p class="texte-gris">Mettez à jour les informations de votre équipement.</p>

    <form method="POST" action="{{ route('annonces.update', $annonce) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('annonces._formulaire', ['annonce' => $annonce])
        <button type="submit" class="btn btn-large">Enregistrer les modifications</button>
        <a href="{{ route('partenaire.tableau', ['section' => 'annonces']) }}" class="btn btn-contour">Annuler</a>
    </form>
</div>
@endsection