@extends('layouts.admin')

@section('titre', 'Tableau de bord')

@section('contenu')
    <h1>Tableau de bord</h1>

    <div class="admin-stats">
        <div class="admin-stat">
            <span>Utilisateurs</span>
            <strong>{{ $nbUtilisateurs }}</strong>
        </div>
        <div class="admin-stat">
            <span>Annonces</span>
            <strong>{{ $nbAnnonces }}</strong>
        </div>
        <div class="admin-stat">
            <span>Réservations</span>
            <strong>{{ $nbReservations }}</strong>
        </div>
    </div>
@endsection