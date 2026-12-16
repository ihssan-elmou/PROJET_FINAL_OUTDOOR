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

    {{-- Réclamations reçues --}}
    <section>
        <h2>Réclamations reçues</h2>

        @forelse ($recues as $reclamation)
            @include('reclamations._carte', [
                'reclamation' => $reclamation,
                'recue' => true
            ])
        @empty
            <p class="aucun-resultat">
                Aucune réclamation contre vous.
            </p>
        @endforelse
    </section>

    {{-- Réclamations déposées --}}
    <section>
        <h2>Réclamations déposées</h2>

        @forelse ($reclamations as $reclamation)
            @include('reclamations._carte', [
                'reclamation' => $reclamation,
                'recue' => false
            ])
        @empty
            <p class="aucun-resultat">
                Vous n'avez déposé aucune réclamation.
            </p>
        @endforelse
    </section>

</div>

@endsection