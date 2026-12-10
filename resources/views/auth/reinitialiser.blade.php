@extends('layouts.app')

@section('titre', 'Nouveau mot de passe | OutDoor')

@section('plein-ecran')
<div class="auth">
    <div class="auth-visuel"
         style="background-image: linear-gradient(rgba(0,0,0,.25), rgba(0,0,0,.65)), url('{{ asset('images/montagne.jpg') }}');">
        <a href="{{ route('accueil') }}" class="auth-logo">OutDoor</a>
    </div>

    <div class="auth-formulaire">
        <div class="auth-carte">
            <small class="surtitre">NOUVEAU MOT DE PASSE</small>
            <h1>Choisissez un mot de passe</h1>
            <p class="texte-gris">Au moins 8 caractères.</p>

            @include('partials.messages-flash')

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="champ">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $email) }}"
                           autocomplete="email" required>
                    @error('email')
                        <p class="erreur-champ">{{ $message }}</p>
                    @enderror
                </div>

                @include('partials.champ-mot-de-passe', [
                    'id' => 'password',
                    'name' => 'password',
                    'label' => 'Nouveau mot de passe',
                    'autocomplete' => 'new-password',
                ])

                @include('partials.champ-mot-de-passe', [
                    'id' => 'password_confirmation',
                    'name' => 'password_confirmation',
                    'label' => 'Confirmer le mot de passe',
                    'autocomplete' => 'new-password',
                ])

                <button type="submit" class="btn btn-large">Enregistrer →</button>
            </form>
        </div>
    </div>
</div>
@endsection