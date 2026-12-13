@extends($espace === 'partenaire' ? 'layouts.partenaire' : 'layouts.app')

@section('titre', 'Réclamations | OutDoor')

@section($espace === 'partenaire' ? 'partenaire' : 'contenu')
<div class="conteneur">
    <h1>Réclamations</h1>

    @if ($errors->any())
        <div class="alerte alerte-ko">
            @foreach ($errors->all() as $erreur)
                <p>{{ $erreur }}</p>
            @endforeach
        </div>
    @endif

    <h2>Reçues</h2>
    @forelse ($recues as $reclamation)
        @include('reclamations._carte', ['reclamation' => $reclamation, 'recue' => true])
    @empty
        <p class="aucun-resultat">Aucune réclamation contre vous.</p>
    @endforelse

    <h2>Déposées</h2>
    @forelse ($reclamations as $reclamation)
        @include('reclamations._carte', ['reclamation' => $reclamation, 'recue' => false])
    @empty
        <p class="aucun-resultat">Vous n'avez déposé aucune réclamation.</p>
    @endforelse
</div>
@endsection
