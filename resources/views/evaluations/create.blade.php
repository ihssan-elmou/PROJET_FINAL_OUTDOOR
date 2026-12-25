@extends('layouts.app')

@section('titre', 'Donner mon avis | OutDoor')

@section('contenu')

@php
    $annonce = $reservation->annonce;
    $photo = $annonce->photoPrincipale;
    $partenaire = $annonce->partenaire;

    $commentaireInitial = old(
        'commentaire_objet',
        old('commentaire_partenaire', old('commentaire_client', ''))
    );
@endphp

<section class="evaluation-page">

    <div class="evaluation-entete">
        <p class="evaluation-surtitre">CONFIANCE PARTAGÉE</p>

        <h1>Mes évaluations</h1>

        <p class="evaluation-description">
            Vos retours aident toute la communauté.
        </p>
    </div>

    <div class="evaluation-onglets">

        <a href="{{ route('evaluations.index') }}"
           class="evaluation-onglet actif">
            À rédiger
        </a>

        <a href="{{ route('evaluations.index', ['onglet' => 'recues']) }}"
           class="evaluation-onglet">
            Reçues
        </a>

        <a href="{{ route('evaluations.index', ['onglet' => 'historique']) }}"
           class="evaluation-onglet">
            Historique
        </a>

    </div>

    <div class="evaluation-carte">

        <div class="evaluation-resume">

            @if ($photo)
                <img
                    src="{{ $photo->url }}"
                    alt="{{ $annonce->titre }}"
                    class="evaluation-photo"
                >
            @else
                <div class="evaluation-photo evaluation-photo-vide">
                    OutDoor
                </div>
            @endif

            <div class="evaluation-resume-infos">

                <p class="evaluation-date">
                    Location terminée le
                    {{ $reservation->date_fin->translatedFormat('j F') }}
                </p>

                <h2>{{ $annonce->titre }}</h2>

                <p class="evaluation-proprietaire">

                    {{ $estClient ? 'Proposée par' : 'Location effectuée par' }}

                    @if ($estClient)
                        {{ $partenaire?->prenom }}
                        {{ $partenaire?->nom }}
                    @else
                        {{ $reservation->client?->prenom }}
                        {{ $reservation->client?->nom }}
                    @endif

                </p>

            </div>

        </div>

        @if ($errors->any())
            <div class="alerte-erreur evaluation-erreur">
                {{ $errors->first() }}
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('evaluations.store', $reservation) }}"
            id="form-evaluation"
        >
            @csrf

            <h3 class="evaluation-question">
                Comment s'est passée votre location ?
            </h3>

            @if ($estClient)

                {{-- Note globale de l'objet --}}

                <div class="evaluation-critere">

                    <span>Évaluation globale de l'objet</span>

                    <div class="evaluation-etoiles">

                        @for ($i = 5; $i >= 1; $i--)

                            <input
                                type="radio"
                                id="objet-{{ $i }}"
                                name="note_objet"
                                value="{{ $i }}"
                                {{ old('note_objet') == $i ? 'checked' : '' }}
                                required
                            >

                            <label
                                for="objet-{{ $i }}"
                                aria-label="{{ $i }} sur 5"
                            >
                                ★
                            </label>

                        @endfor

                    </div>

                </div>

                {{-- Questions dynamiques sur l'objet --}}

                @foreach (config('questionnaires.objet') as $question)

                    <div class="evaluation-critere">

                        <span>{{ $question['libelle'] }}</span>

                        <div class="evaluation-etoiles">

                            @for ($i = 5; $i >= 1; $i--)

                                <input
                                    type="radio"
                                    id="objet-{{ $reservation->id }}-{{ $question['code'] }}-{{ $i }}"
                                    name="reponses_objet[{{ $question['code'] }}]"
                                    value="{{ $i }}"
                                    @checked(old('reponses_objet.' . $question['code']) == $i)
                                    required
                                >

                                <label for="objet-{{ $reservation->id }}-{{ $question['code'] }}-{{ $i }}">
                                    ★
                                </label>

                            @endfor

                        </div>

                    </div>

                @endforeach

                {{-- Note globale du partenaire --}}

                <div class="evaluation-critere">

                    <span>Évaluation globale du partenaire</span>

                    <div class="evaluation-etoiles">

                        @for ($i = 5; $i >= 1; $i--)

                            <input
                                type="radio"
                                id="partenaire-{{ $i }}"
                                name="note_partenaire"
                                value="{{ $i }}"
                                {{ old('note_partenaire') == $i ? 'checked' : '' }}
                                required
                            >

                            <label
                                for="partenaire-{{ $i }}"
                                aria-label="{{ $i }} sur 5"
                            >
                                ★
                            </label>

                        @endfor

                    </div>

                </div>

                {{-- Questions dynamiques sur le partenaire --}}

                @foreach (config('questionnaires.partenaire') as $question)

                    <div class="evaluation-critere">

                        <span>{{ $question['libelle'] }}</span>

                        <div class="evaluation-etoiles">

                            @for ($i = 5; $i >= 1; $i--)

                                <input
                                    type="radio"
                                    id="partenaire-{{ $reservation->id }}-{{ $question['code'] }}-{{ $i }}"
                                    name="reponses_partenaire[{{ $question['code'] }}]"
                                    value="{{ $i }}"
                                    @checked(old('reponses_partenaire.' . $question['code']) == $i)
                                    required
                                >

                                <label for="partenaire-{{ $reservation->id }}-{{ $question['code'] }}-{{ $i }}">
                                    ★
                                </label>

                            @endfor

                        </div>

                    </div>

                @endforeach

                <input
                    type="hidden"
                    name="commentaire_objet"
                    id="commentaire-objet"
                >

                <input
                    type="hidden"
                    name="commentaire_partenaire"
                    id="commentaire-partenaire"
                >

            @else

                {{-- Note globale du client --}}

                <div class="evaluation-critere">

                    <span>Évaluation globale du client</span>

                    <div class="evaluation-etoiles">

                        @for ($i = 5; $i >= 1; $i--)

                            <input
                                type="radio"
                                id="client-{{ $i }}"
                                name="note_client"
                                value="{{ $i }}"
                                {{ old('note_client') == $i ? 'checked' : '' }}
                                required
                            >

                            <label
                                for="client-{{ $i }}"
                                aria-label="{{ $i }} sur 5"
                            >
                                ★
                            </label>

                        @endfor

                    </div>

                </div>

                {{-- Questions dynamiques sur le client --}}

                @foreach (config('questionnaires.client') as $question)

                    <div class="evaluation-critere">

                        <span>{{ $question['libelle'] }}</span>

                        <div class="evaluation-etoiles">

                            @for ($i = 5; $i >= 1; $i--)

                                <input
                                    type="radio"
                                    id="client-{{ $reservation->id }}-{{ $question['code'] }}-{{ $i }}"
                                    name="reponses_client[{{ $question['code'] }}]"
                                    value="{{ $i }}"
                                    @checked(old('reponses_client.' . $question['code']) == $i)
                                    required
                                >

                                <label for="client-{{ $reservation->id }}-{{ $question['code'] }}-{{ $i }}">
                                    ★
                                </label>

                            @endfor

                        </div>

                    </div>

                @endforeach

                <input
                    type="hidden"
                    name="commentaire_client"
                    id="commentaire-client"
                >

            @endif

            <div class="evaluation-commentaire">

                <label for="commentaire-commun">
                    VOTRE COMMENTAIRE
                </label>

                <textarea
                    id="commentaire-commun"
                    maxlength="1000"
                    placeholder="Partagez votre expérience avec la communauté..."
                >{{ $commentaireInitial }}</textarea>

            </div>

            <button type="submit" class="evaluation-bouton">
                Envoyer mon évaluation
            </button>

        </form>

    </div>

</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formulaire = document.getElementById('form-evaluation');

    formulaire.addEventListener('submit', function () {
        const commentaire = document.getElementById('commentaire-commun').value;

        const commentaireObjet = document.getElementById('commentaire-objet');
        const commentairePartenaire = document.getElementById('commentaire-partenaire');
        const commentaireClient = document.getElementById('commentaire-client');

        if (commentaireObjet) {
            commentaireObjet.value = commentaire;
        }

        if (commentairePartenaire) {
            commentairePartenaire.value = commentaire;
        }

        if (commentaireClient) {
            commentaireClient.value = commentaire;
        }
    });
});
</script>

@endsection