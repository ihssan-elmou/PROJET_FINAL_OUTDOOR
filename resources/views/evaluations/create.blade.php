@extends('layouts.app')

@section('content')
<div class="container">
    <h1>Donner mon avis</h1>
    <p>{{ $reservation->annonce->titre }}</p>

    @if ($errors->any()) <p class="alerte-erreur">{{ $errors->first() }}</p> @endif

    <form method="POST" action="{{ route('evaluations.store', $reservation) }}">
        @csrf

        @if ($estClient)
            <h3>L'objet</h3>
            <select name="note_objet" required>
                @for ($i = 5; $i >= 1; $i--) <option value="{{ $i }}">{{ $i }}/5</option> @endfor
            </select>
            <textarea name="commentaire_objet" maxlength="1000">{{ old('commentaire_objet') }}</textarea>

            <h3>Le loueur</h3>
            <select name="note_partenaire" required>
                @for ($i = 5; $i >= 1; $i--) <option value="{{ $i }}">{{ $i }}/5</option> @endfor
            </select>
            <textarea name="commentaire_partenaire" maxlength="1000">{{ old('commentaire_partenaire') }}</textarea>
        @else
            <h3>Le client</h3>
            <select name="note_client" required>
                @for ($i = 5; $i >= 1; $i--) <option value="{{ $i }}">{{ $i }}/5</option> @endfor
            </select>
            <textarea name="commentaire_client" maxlength="1000">{{ old('commentaire_client') }}</textarea>
        @endif

        <button type="submit">Envoyer</button>
    </form>
</div>
@endsection