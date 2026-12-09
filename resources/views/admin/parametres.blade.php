@extends('layouts.admin')

@section('titre', 'Paramètres')

@section('contenu')
    <h1>Paramètres</h1>
    <p>Ces valeurs s’appliquent uniquement aux nouvelles réservations.</p>

    <form method="POST" action="{{ route('admin.parametres.update') }}">
        @csrf
        @method('PUT')

        @foreach ($definitions as $cle => $def)
            <div class="champ">
                <label for="{{ $cle }}">{{ $def['libelle'] }}</label>
                <input type="number" id="{{ $cle }}" name="{{ $cle }}"
                       value="{{ old($cle, $valeurs[$cle]) }}"
                       min="{{ $def['min'] }}" max="{{ $def['max'] }}" required>
                <small>Entre {{ $def['min'] }} et {{ $def['max'] }} (défaut : {{ $def['defaut'] }})</small>
                @error($cle)
                    <div class="alerte alerte-erreur">{{ $message }}</div>
                @enderror
            </div>
        @endforeach

        <button type="submit" class="btn btn-primaire">Enregistrer</button>
    </form>
@endsection