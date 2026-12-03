@extends('layouts.app')

@section('titre', 'Ajouter une annonce | OutDoor')

@section('plein-ecran')
<div class="espace-partenaire">
    <aside class="partenaire-sidebar">
        <a href="{{ route('partenaire.tableau') }}" class="partenaire-marque">
            <strong>OutDoor</strong>
            <span>ESPACE PARTENAIRE</span>
        </a>

        <nav class="partenaire-navigation" aria-label="Navigation partenaire">
            <a href="{{ route('partenaire.tableau', ['section' => 'tableau']) }}">Tableau de bord</a>
            <a href="{{ route('partenaire.tableau', ['section' => 'annonces']) }}">Mes annonces</a>
            <a href="{{ route('annonces.create') }}" class="actif">Ajouter une annonce</a>
        </nav>

        <div class="partenaire-sidebar-bas">
            <p>Besoin d'aide ?</p>
            <span>Contactez notre équipe pour obtenir de l'aide.</span>
            <form method="POST" action="{{ route('deconnexion') }}">
                @csrf
                <button type="submit" class="partenaire-deconnexion">Se déconnecter</button>
            </form>
        </div>
    </aside>

    <div class="partenaire-contenu">
        @include('partials.messages-flash')

        <div class="conteneur-etroit formulaire-annonce">
            <h1>Ajouter une annonce</h1>
            <p class="texte-gris">Présentez votre matériel aux aventuriers.</p>

            <form method="POST" action="{{ route('annonces.store') }}" enctype="multipart/form-data">
                @csrf

                @include('annonces._formulaire')

                <button type="submit" class="btn btn-large">Publier l'annonce</button>
            </form>
        </div>
    </div>
</div>
@endsection