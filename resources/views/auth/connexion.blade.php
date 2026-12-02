@extends('layouts.app')

@section('titre', 'Connexion | OutDoor')

@section('plein-ecran')
<div class="auth">

    <div class="auth-visuel"
         style="background-image: linear-gradient(rgba(0,0,0,.30), rgba(0,0,0,.60)), url('{{ asset('images/montagne.jpg') }}');">
        <a href="{{ route('accueil') }}" class="auth-logo">OutDoor</a>
        <div class="auth-slogan">
            <small>DES ÉCHAPPÉES PLUS SIMPLES</small>
            <h2>La montagne n'attend que vous.</h2>
            <p>Rejoignez une communauté qui partage plus que du matériel.</p>
        </div>
    </div>

    <div class="auth-formulaire">
        <div class="auth-carte">
            <a href="{{ route('accueil') }}" class="auth-retour">← Retour à l'accueil</a>
            <small class="texte-vert">HEUREUX DE VOUS REVOIR</small>
            <h1>Connexion</h1>
            <p class="texte-gris">Continuez votre prochaine aventure.</p>

            @include('partials.messages-flash')

            <form method="POST" action="{{ route('connexion') }}">
                @csrf

                <div class="champ">
                    <label for="email">Adresse email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           placeholder="vous@exemple.fr" autocomplete="email" required autofocus>
                    @error('email')
                        <p class="erreur-champ">{{ $message }}</p>
                    @enderror
                </div>

                <div class="champ">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password"
                           autocomplete="current-password" required>
                    @error('password')
                        <p class="erreur-champ">{{ $message }}</p>
                    @enderror
                </div>

                <label class="case">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    Se souvenir de moi
                </label>

                <button type="submit" class="btn btn-large">Se connecter →</button>
            </form>

            <p class="auth-bas">Pas encore de compte ? <a href="{{ route('inscription') }}">Créer un compte</a></p>
        </div>
    </div>

</div>
@endsection