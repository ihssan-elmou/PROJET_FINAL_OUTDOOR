@extends('layouts.admin')

@section('titre', 'Tableau de bord')

@section('contenu')
    <div class="ep-titre">
        <div>
            <p class="ep-date">Administration</p>
            <h1>Pilotez la communauté</h1>
            <p class="ep-sous-titre">Les indicateurs clés de la plateforme.</p>
        </div>
    </div>

    <div class="stats">
        <div>
            <span>Utilisateurs</span>
            <strong>{{ $nbUtilisateurs }}</strong>
        </div>
        <div>
            <span>Annonces</span>
            <strong>{{ $nbAnnonces }}</strong>
        </div>
        <div>
            <span>Réservations</span>
            <strong>{{ $nbReservations }}</strong>
        </div>
    </div>
@endsection