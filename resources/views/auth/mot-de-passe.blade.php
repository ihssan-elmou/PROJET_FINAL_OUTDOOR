@extends('layouts.app')

@section('titre', 'Mot de passe oublié | OutDoor')

@section('plein-ecran')
<div class="auth">
    <div class="auth-visuel"
         style="background-image: linear-gradient(rgba(0,0,0,.25), rgba(0,0,0,.65)), url('{{ asset('images/montagne.jpg') }}');">
        <a href="{{ route('accueil') }}" class="auth-logo">OutDoor</a>
    </div>

    <div class="auth-formulaire">
        <div class="auth-carte">
            <a href="{{ route('connexion') }}" class="auth-retour">← Retour à la connexion</a>
            <small class="surtitre">MOT DE PASSE OUBLIÉ</small>
            <h1>Réinitialiser le mot de passe</h1>
            <p class="texte-gris">Entrez votre email : nous vous enverrons un lien pour en choisir un nouveau.</p>

            @include('partials.messages-flash')

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="champ">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           autocomplete="email" required autofocus>
                    @error('email')
                        <p class="erreur-champ">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="btn btn-large">Envoyer le lien →</button>
            </form>
        </div>
    </div>
</div>
@endsection