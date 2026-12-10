@extends('layouts.app')

@section('titre', 'Mes réclamations | OutDoor')

@section('contenu')
<div class="conteneur">
    <h1>Mes réclamations</h1>

    @if (session('succes'))
        <div class="alerte alerte-ok">{{ session('succes') }}</div>
    @endif
    @if ($errors->has('reclamation'))
        <div class="alerte alerte-ko">{{ $errors->first('reclamation') }}</div>
    @endif

    @forelse ($reclamations as $reclamation)
        <article class="ligne">
            <div class="ligne-corps">
                <strong>{{ $reclamation->reservation->annonce->titre }}</strong>
                <small class="texte-gris">
                    Motif : {{ str_replace('_', ' ', $reclamation->motif) }}
                    · Déposée le {{ $reclamation->date_creation->format('d/m/Y') }}
                </small>
                <p>{{ $reclamation->description }}</p>
            </div>
            <span class="badge-statut badge-neutre">{{ ucfirst(str_replace('_', ' ', $reclamation->statut)) }}</span>
        </article>
    @empty
        <p class="aucun-resultat">Vous n’avez déposé aucune réclamation.</p>
    @endforelse
</div>
@endsection