@extends('layouts.partenaire')

@section('partenaire')

@php
    $onglets = [
        'en_attente' => ['label' => 'En attente', 'nombre' => $nbEnAttente],
        'confirmee'  => ['label' => 'Confirmées', 'nombre' => $nbConfirmees],
        'en_cours'   => ['label' => 'En cours', 'nombre' => $nbEnCours],
        'terminee'   => ['label' => 'Terminées', 'nombre' => $nbTerminees],
    ];
@endphp

<div class="pr-page">

    <div class="pr-entete">
        <div>
            <p class="pr-surtitre">LOCATIONS</p>
            <h1>Réservations reçues</h1>
            <p class="pr-description">
                 Répondez aux demandes dans les {{ \App\Models\Parametre::valeur('expiration_demande_heures') }} heures.
            </p>
        </div>
    </div>

    <nav class="pr-onglets" aria-label="Filtrer les réservations">
        @foreach ($onglets as $cle => $onglet)
            <a href="{{ route('partenaire.reservations', ['statut' => $cle]) }}"
               class="pr-onglet {{ $filtre === $cle ? 'actif' : '' }}">
                {{ $onglet['label'] }}
                <span>{{ $onglet['nombre'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="pr-table-conteneur">
        <div class="pr-table-scroll">
            <table class="pr-table">
                <thead>
                    <tr>
                        <th>OBJET & CLIENT</th>
                        <th>DATES</th>
                        <th>RÉCUPÉRATION</th>
                        <th>MONTANT</th>
                        <th>DÉLAI</th>
                        <th>ACTIONS</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($reservations as $reservation)

                        @php
                            $client = $reservation->client;
                            $objet = $reservation->annonce?->objet;

                            $nomClient = trim(($client->prenom ?? '') . ' ' . ($client->nom ?? ''));
                            $initiale = mb_strtoupper(mb_substr($client->prenom ?? $client->nom ?? '?', 0, 1));

                            $evaluationClient = $reservation->evaluations
                                ->where('cible', 'client')
                                ->first();

                            $mode = $reservation->mode_recuperation?->value;

                            $jours = $reservation->date_debut->diffInDays($reservation->date_fin) + 1;
                        @endphp

                        <tr>
                            <td>
                                <div class="pr-objet-client">
                                    <div class="pr-avatar">
                                        {{ $initiale }}
                                    </div>

                                    <div class="pr-informations">
                                        <strong>{{ $objet->libelle ?? $reservation->annonce->titre ?? 'Objet' }}</strong>

                                        <span>{{ $nomClient }}</span>

                                        @if ($evaluationClient)
                                            <small class="pr-note">
                                                ★ {{ $evaluationClient->note }}/5
                                            </small>
                                        @else
                                            <small class="pr-sans-note">Pas encore évalué</small>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td>
                                <div class="pr-dates">
                                    <strong>{{ $reservation->date_debut->format('d/m/Y') }}</strong>
                                    <span>au</span>
                                    <strong>{{ $reservation->date_fin->format('d/m/Y') }}</strong>
                                    <small>{{ $jours }} jour(s)</small>
                                </div>
                            </td>

                            <td>
                                @if ($mode === 'livraison')
                                    <span class="pr-mode">Livraison</span>
                                @else
                                    <span class="pr-mode">Retrait sur place</span>
                                @endif
                            </td>

                            <td>
                                <strong class="pr-montant">
                                    {{ number_format((float) $reservation->prix_total, 2, ',', ' ') }} DH
                                </strong>
                            </td>

                            <td>
                                @if ($reservation->statut === \App\Enums\StatutReservation::EnAttente)
                                    @if ($reservation->date_expiration)
                                        <span class="pr-delai">
                                            {{ $reservation->date_expiration->isPast()
                                                ? 'Expirée'
                                                : $reservation->date_expiration->diffForHumans() }}
                                        </span>
                                    @else
                                        <span class="pr-delai">En attente</span>
                                    @endif
                                @else
                                    <span class="pr-delai pr-delai-neutre">—</span>
                                @endif
                            </td>

                            <td>
                                <div class="pr-actions">

                                    @if (in_array($reservation->statut->value, ['confirmee', 'terminee']) && ! $reservation->date_debut->isFuture())
                        <a href="{{ route('etats.show', $reservation) }}" class="btn btn-contour">État des lieux</a>
                    @endif

                    {{-- Signaler un problème --}}
                                    @if (
                                        in_array($reservation->statut->value, ['confirmee', 'terminee'])
                                        && today()->greaterThan($reservation->date_fin)
                                        && now()->lessThanOrEqualTo(
                                            $reservation->date_fin->copy()->endOfDay()->addHours(48)
                                        )
                                        && $reservation->reclamations->isEmpty()
                                    )
                                        <a href="{{ route('reclamations.create', ['reservation' => $reservation, 'espace' => 'partenaire']) }}"
                                           title="Signaler un problème">
                                            Signaler un problème
                                        </a>
                                    @endif

                                    {{-- Confirmer et refuser --}}
                                    @if ($reservation->statut === \App\Enums\StatutReservation::EnAttente)

                                        <form method="POST"
                                              action="{{ route('partenaire.reservations.confirmer', $reservation) }}"
                                              onsubmit="return confirm('Confirmer cette réservation ?')">
                                            @csrf

                                            <button type="submit"
                                                    class="pr-action pr-confirmer"
                                                    title="Confirmer"
                                                    aria-label="Confirmer la réservation">
                                                ✓
                                            </button>
                                        </form>

                                        <form method="POST"
                                              action="{{ route('partenaire.reservations.refuser', $reservation) }}"
                                              onsubmit="return confirm('Refuser cette demande ?')">
                                            @csrf

                                            <button type="submit"
                                                    class="pr-action pr-refuser"
                                                    title="Refuser"
                                                    aria-label="Refuser la réservation">
                                                ×
                                            </button>
                                        </form>

                                    @endif

                                    {{-- Annuler une réservation confirmée --}}
                                    @if (
                                        $reservation->statut === \App\Enums\StatutReservation::Confirmee
                                        && $reservation->date_debut->isFuture()
                                    )
                                        <form method="POST"
                                              action="{{ route('partenaire.reservations.annuler', $reservation) }}"
                                              onsubmit="return confirm('Voulez-vous vraiment annuler cette réservation ? Le client sera remboursé intégralement.')">
                                            @csrf

                                            <button type="submit"
                                                    class="pr-action pr-refuser"
                                                    title="Annuler la réservation"
                                                    aria-label="Annuler la réservation">
                                                Annuler
                                            </button>
                                        </form>
                                    @endif

                                    {{-- Messagerie --}}
                                    <a href="{{ route('partenaire.messages') }}"
                                       class="pr-action pr-message"
                                       title="Messagerie"
                                       aria-label="Ouvrir la messagerie">
                                        ✉
                                    </a>

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="pr-vide">
                                    <span>○</span>
                                    <strong>Aucune réservation</strong>
                                    <p>
                                        Aucune réservation dans cette catégorie pour le moment.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($reservations->hasPages())
            <div class="pr-pagination">
                {{ $reservations->links() }}
            </div>
        @endif
    </div>

</div>

@endsection