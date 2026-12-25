@extends('layouts.app')

@section('titre', 'Nouveau mot de passe | OutDoor')

@section('plein-ecran')
<div class="auth">
    <div class="auth-visuel"
         style="background-image: linear-gradient(rgba(0,0,0,.25), rgba(0,0,0,.65)), url('{{ asset('images/montagne.jpg') }}');">
        <a href="{{ route('accueil') }}" class="auth-logo"><img src="{{ asset('images/logo-navbar.png') }}" alt="OutDoor" style="height:70px; width:auto; display:block; filter:brightness(0) invert(1);"></a>
    </div>

    <div class="auth-formulaire">
        <div class="auth-carte">
            <a href="{{ route('connexion') }}" class="auth-retour">&larr; Retour à la connexion</a>
            <small class="surtitre">NOUVEAU MOT DE PASSE</small>
            <h1>Choisissez un mot de passe</h1>
            <p class="texte-gris">Saisissez le code reçu par email, puis votre nouveau mot de passe.</p>

            @include('partials.messages-flash')

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="email" value="{{ old('email', $email) }}">

                <div class="champ">
                    <label for="code">Code de vérification</label>
                    <input type="text" id="code" name="code" inputmode="numeric" maxlength="6"
                           autocomplete="one-time-code" required autofocus>
                    @error('code')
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

                <button type="submit" class="btn btn-large">Enregistrer &rarr;</button>
            </form>
        </div>
    </div>
</div>
@endsection