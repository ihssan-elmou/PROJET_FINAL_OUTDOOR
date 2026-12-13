@extends('layouts.app')

@section('titre', 'Mes réservations | OutDoor')

@section('contenu')
@php
    $libelles = [
        'en_attente' => ['En attente', 'badge-attente'],
        'confirmee'  => ['Confirmée', 'badge-ok'],
        'refusee'    => ['Refusée', 'badge-ko'],
        'expiree'    => ['Expirée', 'badge-ko'],
        'annulee'    => ['Annulée', 'badge-ko'],
        'terminee'   => ['Terminée', 'badge-neutre'],
    ];
@endphp

<div class="conteneur">
    <h1>Mes réservations</h1>

    @if ($errors->has('reservation'))
        <div class="alerte alerte-ko">
            {{ $errors->first('reservation') }}
        </div>
    @endif

    @if ($reservations->isEmpty())
        <p class="aucun-resultat">
            Vous n'avez pas encore de réservation.
            <a href="{{ route('annonces.index') }}" class="texte-vert">
                Explorer les annonces
            </a>
        </p>
    @else
        <div class="liste-lignes">
            @foreach ($reservations as $r)
                @php
                    [$texte, $classe] = $libelles[$r->statut->value]
                        ?? [$r->statut->value, 'badge-neutre'];
                @endphp

                <article class="ligne">
                    <div class="ligne-dates">
                        <strong>{{ $r->date_debut->format('d/m') }}</strong>
                        <span>→ {{ $r->date_fin->format('d/m/Y') }}</span>
                    </div>


                    <div class="ligne-corps">
                        <a href="{{ route('annonces.show', $r->annonce) }}">
                            <strong>{{ $r->annonce->titre }}</strong>
                        </a>

                        <small class="texte-gris">
                            {{ $r->annonce->ville }}
                            · Total {{ number_format($r->prix_total, 2, ',', ' ') }} MAD
                        </small>
                    </div>

                    <span class="badge-statut {{ $classe }}">
                        {{ $texte }}
                    </span>
                    {{-- Bouton Évaluer --}}
@if (
    $r->statut->value === 'terminee'
    && $r->evaluations->isEmpty()
)
    <a href="{{ route('evaluations.create', $r) }}"
       class="btn btn-primaire">
        Évaluer
    </a>
@endif

                                        {{-- Paiement en ligne --}}
                    @if ($r->statut->value === 'confirmee' && in_array($r->id, $aPayer))
                        <span class="badge-statut badge-attente">À payer</span>
                        <a href="{{ route('paiement.payer', $r) }}" class="btn btn-primaire">
                            Payer maintenant
                        </a>
                    @endif

                    {{-- Bouton Annuler --}}
                    @if (
                        in_array($r->statut->value, ['en_attente', 'confirmee'])
                        && $r->date_debut->gt(today())
                    )
                        <form method="POST" action="{{ route('reservations.annuler', $r) }}">
                            @csrf

                            <button
                                type="submit"
                                class="btn btn-contour"
                                onclick="return confirm('Annuler cette réservation ?')"
                            >
                                Annuler
                            </button>
                        </form>
                    @endif

                    @if (in_array($r->statut->value, ['confirmee', 'terminee']) && ! $r->date_debut->isFuture())
                        <a href="{{ route('etats.show', $r) }}" class="btn btn-contour">État des lieux</a>
                    @endif

                    {{-- Bouton Signaler un problème --}}
                    @if (
                        in_array($r->statut->value, ['confirmee', 'terminee'])
                        && ! $r->date_debut->isFuture()
                        && now()->lessThanOrEqualTo(
                            $r->date_fin->copy()->endOfDay()->addHours(48)
                        )
                        && $r->reclamations->isEmpty()
                    )
                        <a
                           href="{{ route('reclamations.create', ['reservation' => $r, 'espace' => 'client']) }}"
                            class="btn btn-contour"
                        >
                            Signaler un problème
                        </a>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection