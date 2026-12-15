@extends('layouts.partenaire')

@section('partenaire')

@php
    $nomClient = trim(($utilisateur->prenom ?? '') . ' ' . ($utilisateur->nom ?? ''));

    $initiale = mb_strtoupper(mb_substr(
        $utilisateur->prenom ?: $utilisateur->nom ?: '?',
        0,
        1
    ));
@endphp

<div class="fc-page">

    {{-- En-tête --}}
    <div class="fc-entete">
        <div>
            <p class="fc-surtitre">ESPACE PARTENAIRE</p>
            <h1>Fiche client</h1>
            <p class="fc-description">
                Consultez les informations et l'historique de vos locations avec ce client.
            </p>
        </div>

        <a href="{{ route('partenaire.fiches-clients') }}"
   class="fc-bouton fc-bouton-secondaire fc-retour">
            ← Retour aux fiches clients
        </a>
    </div>

    {{-- Informations personnelles --}}
    <article class="fc-carte">

        <div class="fc-carte-haut">
            <div class="fc-identite">
                <div class="fc-avatar">{{ $initiale }}</div>

                <div class="fc-nom">
                    <h2>{{ $utilisateur->surnom ?: ($nomClient ?: 'Client') }}</h2>
                    <span class="fc-sans-note">Client</span>
                </div>
            </div>

            <span class="fc-badge">Client</span>
        </div>

        <div class="fc-statistiques">

            <div class="fc-stat">
                <strong>{{ $nbReservations }}</strong>
                <span>Location(s)</span>
            </div>

            <div class="fc-stat">
                <strong>
                    {{ number_format((float) $totalDepense, 2, ',', ' ') }} DH
                </strong>
                <span>Total dépensé chez vous</span>
            </div>

            <div class="fc-stat">
                <strong>
                    {{ $utilisateur->date_inscription
                        ? $utilisateur->date_inscription->format('m/Y')
                        : '—' }}
                </strong>
                <span>Membre depuis</span>
            </div>

            {{-- Note moyenne reçue --}}
<div class="fc-stat">
    <strong>
        {{ $noteMoyenne !== null ? number_format($noteMoyenne, 1) . '/5' : '—' }}
    </strong>
    <span>Note moyenne</span>
</div>

{{-- Nombre d'avis reçus --}}
<div class="fc-stat">
    <strong>{{ $nbAvis }}</strong>
    <span>Avis reçus</span>
</div>

{{-- Nombre d'objets différents loués --}}
<div class="fc-stat">
    <strong>{{ $nbObjetsLoues }}</strong>
    <span>Objets loués</span>
</div>

        </div>

        <div class="fc-commentaire">
            <span class="fc-commentaire-titre">COORDONNÉES</span>

            <p>
                <strong>Email :</strong>
                {{ $utilisateur->email ?: 'Non renseigné' }}
            </p>

            <p>
                <strong>Téléphone :</strong>
                {{ $utilisateur->telephone ?: 'Non renseigné' }}
            </p>

            <p>
                <strong>Ville :</strong>
                {{ $utilisateur->ville ?: 'Non renseignée' }}
            </p>
        </div>

    </article>

    {{-- Dernière évaluation --}}
    <article class="fc-carte" style="margin-top: 24px;">

        <h2>Dernier avis reçu</h2>

        @if ($evaluation)

            <div class="fc-note" style="margin-top: 15px;">
                <span>★</span> {{ $evaluation->note }}/5
            </div>

            @if ($evaluation->commentaire)
                <p style="margin-top: 12px;">
                    « {{ $evaluation->commentaire }} »
                </p>
            @else
                <p class="fc-commentaire-vide" style="margin-top: 12px;">
                    Aucun commentaire laissé.
                </p>
            @endif

        @else

            <p class="fc-commentaire-vide" style="margin-top: 15px;">
               Aucun avis publié pour ce client.
            </p>

        @endif

    </article>

    {{-- Historique des réservations --}}
    <div class="fc-entete" style="margin-top: 35px;">
        <div>
            <p class="fc-surtitre">HISTORIQUE</p>
            <h2>Locations effectuées</h2>
            <p class="fc-description">
                Retrouvez les réservations confirmées et terminées de ce client.
            </p>
        </div>
    </div>

    <div class="pr-table-conteneur">
        <div class="pr-table-scroll">

            <table class="pr-table">
                <thead>
                    <tr>
                        <th>OBJET</th>
                        <th>DATES</th>
                        <th>RÉCUPÉRATION</th>
                        <th>MONTANT</th>
                        <th>STATUT</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($reservations as $reservation)

                        @php
                            $objet = $reservation->annonce?->objet;
                            $statut = $reservation->statut?->value;
                        @endphp

                        <tr>
                            <td>
                                <strong>
                                    {{ $objet->libelle ?? $reservation->annonce?->titre ?? 'Objet' }}
                                </strong>
                            </td>

                            <td>
                                <div class="pr-dates">
                                    <strong>
                                        {{ $reservation->date_debut->format('d/m/Y') }}
                                    </strong>

                                    <span>au</span>

                                    <strong>
                                        {{ $reservation->date_fin->format('d/m/Y') }}
                                    </strong>
                                </div>
                            </td>

                            <td>
                                {{ $reservation->mode_recuperation?->value === 'livraison'
                                    ? 'Livraison'
                                    : 'Retrait sur place' }}
                            </td>

                            <td>
                                <strong class="pr-montant">
                                    {{ number_format((float) $reservation->prix_total, 2, ',', ' ') }} DH
                                </strong>
                            </td>

                            <td>
                                @if ($statut === 'terminee')
                                    <span class="fc-badge">Terminée</span>
                                @else
                                    <span class="fc-badge">Confirmée</span>
                                @endif
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="5">
                                Aucune location à afficher.
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>

        </div>
    </div>

</div>

@endsection