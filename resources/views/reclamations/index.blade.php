@extends(
    request('espace') === 'partenaire'
        ? 'layouts.partenaire'
        : 'layouts.app'
)

@section('titre', 'Mes réclamations | OutDoor')

@section(
    request('espace') === 'partenaire'
        ? 'partenaire'
        : 'contenu'
)

<div class="conteneur">
    <h1>Mes réclamations</h1>

    @if ($errors->has('reclamation'))
        <div class="alerte alerte-ko">
            {{ $errors->first('reclamation') }}
        </div>
    @endif

    @forelse ($reclamations as $reclamation)
        <article class="ligne">
            <div class="ligne-corps">
                <strong>{{ $reclamation->reservation->annonce->titre }}</strong>

                <small class="texte-gris">
                    Motif :

                    @switch($reclamation->motif)
                        @case('materiel_endommage')
                            Matériel endommagé
                            @break

                        @case('materiel_manquant')
                            Matériel manquant
                            @break

                        @case('non_conforme')
                            Non conforme à l’annonce
                            @break

                        @case('autre')
                            Autre
                            @break

                        @default
                            {{ $reclamation->motif }}
                    @endswitch

                    · Déposée le {{ $reclamation->date_creation->format('d/m/Y') }}
                </small>

                <p>{{ $reclamation->description }}</p>
            </div>

            <span class="badge-statut badge-neutre">
                {{ ucfirst(str_replace('_', ' ', $reclamation->statut)) }}
            </span>
        </article>
    @empty
        <p class="aucun-resultat">
            Vous n’avez déposé aucune réclamation.
        </p>
    @endforelse
</div>

@endsection