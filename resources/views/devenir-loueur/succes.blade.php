@extends('layouts.app')

@section('titre', 'Espace partenaire activé | OutDoor')

@section('contenu')
<div class="conteneur conteneur-etroit">
    @include('devenir-loueur._etapes', ['actuelle' => 3])

    <section class="panneau panneau-centre">
        <div class="icone-verif">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
        </div>
        <h1>Votre espace partenaire est prêt</h1>

        @include('partials.messages-flash')

        <p class="texte-gris">Vous pouvez maintenant proposer votre matériel à la location.</p>

        <div class="actions-succes">
            <a href="{{ route('partenaire.tableau') }}" class="btn">Mon espace partenaire</a>
            <a href="{{ route('annonces.create') }}" class="btn btn-contour">Déposer ma première annonce</a>
        </div>
    </section>
</div>
@endsection