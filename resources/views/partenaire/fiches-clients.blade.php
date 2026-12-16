@extends('layouts.partenaire')

@section('partenaire')

<div class="fc-page">

    {{-- En-tête --}}
    <div class="fc-entete">
        <div>
            <p class="fc-surtitre">ESPACE PARTENAIRE</p>
            <h1>Fiches clients</h1>
            <p class="fc-description">
                Retrouvez les clients avec lesquels vous avez effectué des locations.
            </p>
        </div>

        <div class="fc-total">
            {{ $fiches->total() }} client(s)
        </div>
    </div>

    {{-- Liste des clients --}}
    <div class="fc-grille">

        @forelse ($fiches as $fiche)

            @php
                $client = $fiche->client;

                $nom = trim(($client->prenom ?? '') . ' ' . ($client->nom ?? ''));

                $initiale = mb_strtoupper(mb_substr(
                    $client->surnom ?: $client->prenom ?: $client->nom ?: '?',
                    0,
                    1
                ));

                $evaluation = $fiche->evaluation;
            @endphp

            <article class="fc-carte">

                {{-- Identité du client --}}
                <div class="fc-carte-haut">

                    <div class="fc-identite">

                        <div class="fc-avatar">
                            {{ $initiale }}
                        </div>

                        <div class="fc-nom">
                           <h2>{{ $client->surnom ?: ($nom ?: 'Client') }}</h2>

                            @if ($evaluation)
                                <div class="fc-note">
                                    <span>★</span>
                                    {{ $evaluation->note }}/5
                                </div>
                            @else
                                <div class="fc-sans-note">
                                    Pas encore évalué
                                </div>
                            @endif
                        </div>

                    </div>

                    <span class="fc-badge">Client</span>

                </div>

                {{-- Statistiques --}}
                <div class="fc-statistiques">

                    <div class="fc-stat">
                        <strong>{{ $fiche->nb_reservations }}</strong>
                        <span>Location(s)</span>
                    </div>

                    <div class="fc-stat">
                        <strong>
                            {{ $client->date_inscription
                                ? $client->date_inscription->format('m/Y')
                                : '—' }}
                        </strong>
                        <span>Membre depuis</span>
                    </div>

                </div>

                {{-- Évaluation --}}
                <div class="fc-commentaire">

                    <span class="fc-commentaire-titre">
                        AVIS DU PARTENAIRE
                    </span>

                    @if ($evaluation && $evaluation->commentaire)

                        <p>
                            « {{ $evaluation->commentaire }} »
                        </p>

                    @elseif ($evaluation)

                        <p class="fc-commentaire-vide">
                            Aucun commentaire laissé.
                        </p>

                    @else

                        <p class="fc-commentaire-vide">
                            Aucune évaluation publiée pour le moment.
                        </p>

                    @endif

                </div>

                {{-- Actions --}}
                <div class="fc-actions">

                    {{-- Ouvrir la fiche détaillée --}}
                    <a href="{{ route('partenaire.fiches-clients.show', $fiche->client_id) }}"
                       class="fc-bouton fc-bouton-principal">
                        Voir la fiche
                    </a>

                    {{-- Accéder à la messagerie --}}
                    <a href="{{ route('partenaire.messages') }}"
                       class="fc-bouton fc-bouton-secondaire"
                       title="Envoyer un message"
                       aria-label="Envoyer un message">
                        ✉
                    </a>

                </div>

            </article>

        @empty

            {{-- Aucun client --}}
            <div class="fc-vide">

                <span>○</span>

                <h2>Aucun client pour le moment</h2>

                <p>
                    Les fiches clients apparaîtront après vos premières locations confirmées.
                </p>

            </div>

        @endforelse

    </div>

    {{-- Pagination --}}
    @if ($fiches->hasPages())

        <div class="fc-pagination">
            {{ $fiches->links() }}
        </div>

    @endif

</div>

@endsection