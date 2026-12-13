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

    <h2>Finances du mois ({{ now()->locale('fr')->translatedFormat('F Y') }})</h2>
    <div class="stats">
        <div>
            <span>Commissions du mois</span>
            <strong>{{ number_format($commissionsMois, 0, ',', ' ') }} MAD</strong>
        </div>
        <div>
            <span>Chiffre d'affaires des locations payées</span>
            <strong>{{ number_format($chiffreAffairesMois, 0, ',', ' ') }} MAD</strong>
        </div>
        <div>
            <span>Remboursements du mois</span>
            <strong>{{ number_format($remboursementsMois, 0, ',', ' ') }} MAD</strong>
        </div>
    </div>

    <h2>Réservations à suivre</h2>
    <div class="stats">
        <div>
            <span>En attente de confirmation</span>
            <strong>{{ $nbEnAttente }}</strong>
        </div>
        <div>
            <span>Confirmées, à payer</span>
            <strong>{{ $nbAPayer }}</strong>
        </div>
        <div>
            <span>Terminées</span>
            <strong>{{ $nbTerminees }}</strong>
        </div>
    </div>
@endsection