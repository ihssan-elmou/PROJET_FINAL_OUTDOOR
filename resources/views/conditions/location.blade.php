@extends('layouts.app')

@section('titre', 'Conditions de location | OutDoor')

@section('contenu')

<div class="conteneur">

    <button type="button"
            class="btn btn-contour"
            onclick="window.close()"
            style="margin-bottom: 20px;">
        ← Fermer les conditions
    </button>

    <h1>Conditions de location</h1>

    @foreach (config('conditions_location.articles') as $titre => $texte)

        <section class="carte-panneau" style="margin-bottom: 20px;">
            <h2>{{ $titre }}</h2>
            <p>{{ $texte }}</p>
        </section>

    @endforeach

</div>

@endsection