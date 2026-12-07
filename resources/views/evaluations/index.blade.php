@extends('layouts.app')

@section('content')
<div class="container">
    <h1>Évaluations</h1>

    @if (session('succes')) <p class="alerte-succes">{{ session('succes') }}</p> @endif
    @if ($errors->any()) <p class="alerte-erreur">{{ $errors->first() }}</p> @endif

    <h2>À évaluer</h2>
    @forelse ($aEvaluer as $r)
        <p>
            {{ $r->annonce->titre }} ({{ $r->date_debut->format('d/m/Y') }} – {{ $r->date_fin->format('d/m/Y') }})
            <a href="{{ route('evaluations.create', $r) }}">Donner mon avis</a>
        </p>
    @empty
        <p>Aucune réservation à évaluer.</p>
    @endforelse

    <h2>Avis reçus</h2>
    @forelse ($recues as $e)
        <div class="carte">
            <strong>{{ $e->note }}/5</strong> – {{ $e->auteur->prenom ?? $e->auteur->name }}
            <p>{{ $e->commentaire }}</p>
        </div>
    @empty
        <p>Aucun avis visible pour le moment.</p>
    @endforelse

    <h2>Avis donnés</h2>
    @forelse ($donnees as $e)
        <p>{{ $e->reservation->annonce->titre }} : {{ $e->note }}/5 ({{ $e->cible }})
           {{ $e->visible ? '' : '— en attente de publication' }}</p>
    @empty
        <p>Vous n'avez donné aucun avis.</p>
    @endforelse
</div>
@endsection