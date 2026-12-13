@extends('layouts.partenaire')

@section('partenaire')

@php
    $onglets = [
        'toutes' => 'Toutes',
        'terminee' => 'Terminées',
        'refusee' => 'Refusées',
        'annulee' => 'Annulées',
        'expiree' => 'Expirées',
    ];

    $libellesStatuts = [
        'terminee' => 'Terminée',
        'refusee' => 'Refusée',
        'annulee' => 'Annulée',
        'expiree' => 'Expirée',
    ];
@endphp

<div class="pr-page">

    {{-- En-tête --}}
    <div class="pr-entete">
        <div>
            <p class="pr-surtitre">LOCATIONS</p>
            <h1>Historique des réservations</h1>
            <p class="pr-description">
                Retrouvez toutes les réservations passées de vos annonces.
            </p>
        </div>
    </div>

    {{-- Revenu total --}}
    <div class="fc-statistiques">
        <div class="fc-stat">
            <strong>{{ number_format((float) $revenuTotal, 2, ',', ' ') }} DH</strong>
            <span>Revenu total des locations terminées</span>
        </div>
    </div>

    {{-- Filtres --}}
    <nav class="pr-onglets" aria-label="Filtrer l'historique">
        @foreach ($onglets as $cle => $libelle)
            <a href="{{ route('partenaire.historique', ['statut' => $cle]) }}"
               class="pr-onglet {{ $filtre === $cle ? 'actif' : '' }}">
                {{ $libelle }}
            </a>
        @endforeach
    </nav>

    {{-- Tableau --}}
    <div class="pr-table-conteneur">
        <div class="pr-table-scroll">
            <table class="pr-table">
                <thead>
                    <tr>
                        <th>OBJET & CLIENT</th>
                        <th>DATES</th>
                        <th>MONTANT</th>
                        <th>STATUT</th>
                        <th>ACTIONS</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($reservations as $reservation)

                        @php
                            $client = $reservation->client;
                            $annonce = $reservation->annonce;

                            $nomClient = trim(
                                ($client->prenom ?? '') . ' ' . ($client->nom ?? '')
                            );

                            $initiale = mb_strtoupper(
                                mb_substr($client->prenom ?? $client->nom ?? '?', 0, 1)
                            );

                            $statut = $reservation->statut->value;

                            $jours = $reservation->date_debut->diffInDays(
                                $reservation->date_fin
                            ) + 1;
                        @endphp

                        <tr>
                            <td>
                                <div class="pr-objet-client">
                                    <div class="pr-avatar">
                                        {{ $initiale }}
                                    </div>

                                    <div class="pr-informations">
                                        <strong>
                                            {{ $annonce->titre ?? 'Annonce indisponible' }}
                                        </strong>

                                        <span>{{ $nomClient ?: 'Client inconnu' }}</span>
                                    </div>
                                </div>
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

                                    <small>{{ $jours }} jour(s)</small>
                                </div>
                            </td>

                            <td>
                                <strong class="pr-montant">
                                    {{ number_format((float) $reservation->prix_total, 2, ',', ' ') }} DH
                                </strong>
                            </td>

                            <td>
                                <span class="pr-delai pr-delai-neutre">
                                    {{ $libellesStatuts[$statut] ?? $statut }}
                                </span>
                            </td>

                            <td>
                    @if (in_array($reservation->statut->value, ['confirmee', 'terminee']) && ! $reservation->date_debut->isFuture())
                        <a href="{{ route('etats.show', $reservation) }}" class="btn btn-contour">État des lieux</a>
                    @endif

                    @if (
                                    in_array($statut, ['confirmee', 'terminee'])
                                    && ! $reservation->date_debut->isFuture()
                                    && today()->greaterThan($reservation->date_fin)
                                    && now()->lessThanOrEqualTo(
                                        $reservation->date_fin->copy()->endOfDay()->addHours(48)
                                    )
                                    && $reservation->reclamations->isEmpty()
                                )
                                    <a href="{{ route('reclamations.create', ['reservation' => $reservation, 'espace' => 'partenaire']) }}"
                                       class="pr-action"
                                       title="Signaler un problème">
                                        Signaler un problème
                                    </a>
                                @else
                                    <span class="pr-delai pr-delai-neutre">—</span>
                                @endif
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="pr-vide">
                                    <span>○</span>
                                    <strong>Aucune réservation dans l'historique</strong>
                                    <p>
                                        Les réservations passées apparaîtront ici.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($reservations->hasPages())
            <div class="pr-pagination">
                {{ $reservations->links() }}
            </div>
        @endif
    </div>

</div>

@endsection