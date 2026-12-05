@extends('layouts.app')

@section('titre', 'Devenir loueur | OutDoor')

@section('contenu')
<div class="conteneur conteneur-etroit">
    @include('devenir-loueur._etapes', ['actuelle' => 1])

    <section class="panneau">
        <small class="texte-vert">DEVENIR LOUEUR</small>
        <h1>Proposez votre matériel</h1>
        <p class="texte-gris">
            Vérifiez vos informations. Un code à 6 chiffres sera envoyé à votre adresse email
            pour activer votre espace partenaire.
        </p>

        @include('partials.messages-flash')

        <dl class="recap-profil">
            <div><dt>Nom</dt><dd>{{ $utilisateur->prenom }} {{ $utilisateur->nom }}</dd></div>
            <div><dt>Surnom</dt><dd>{{ $utilisateur->surnom }}</dd></div>
            <div><dt>Email</dt><dd>{{ $utilisateur->email }}</dd></div>
            <div><dt>Téléphone</dt><dd>{{ $utilisateur->telephone ?: 'Non renseigné' }}</dd></div>
            <div><dt>Adresse</dt><dd>{{ $utilisateur->adresse ?: 'Non renseignée' }}</dd></div>
            <div><dt>Ville</dt><dd>{{ $utilisateur->ville ?: 'Non renseignée' }}</dd></div>
        </dl>

        <form method="POST" action="{{ route('loueur.envoyer') }}">
            @csrf
            <button type="submit" class="btn btn-large">Recevoir le code</button>
        </form>
    </section>
</div>
@endsection