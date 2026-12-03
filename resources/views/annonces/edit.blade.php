@extends('layouts.app')

@section('titre', 'Modifier une annonce | OutDoor')

@section('plein-ecran')
<div class="espace-partenaire">
    <aside class="partenaire-sidebar">
        <a href="{{ route('partenaire.tableau') }}" class="partenaire-marque">
            <strong>OutDoor</strong>
            <span>ESPACE PARTENAIRE</span>
        </a>

        <nav class="partenaire-navigation" aria-label="Navigation partenaire">
            <a href="{{ route('partenaire.tableau', ['section' => 'tableau']) }}">Tableau de bord</a>
            <a href="{{ route('partenaire.tableau', ['section' => 'annonces']) }}" class="actif">Mes annonces</a>
            <a href="{{ route('annonces.create') }}">Ajouter une annonce</a>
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
            <h1>Modifier l'annonce</h1>
            <p class="texte-gris">Mettez à jour les informations de votre équipement.</p>

            <form method="POST" action="{{ route('annonces.update', $annonce) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @include('annonces._formulaire', ['annonce' => $annonce])

                <button type="submit" class="btn btn-large">Enregistrer les modifications</button>
                <a href="{{ route('partenaire.tableau', ['section' => 'annonces']) }}" class="btn btn-contour">Annuler</a>
            </form>
        </div>
    </div>
</div>
@endsection