@extends('layouts.app')

@section('titre', 'Connexion | OutDoor')

@section('plein-ecran')
<div class="auth">

    <div class="auth-visuel"
         style="background-image: linear-gradient(rgba(0,0,0,.25), rgba(0,0,0,.65)), url('{{ asset('images/montagne.jpg') }}');">
        <a href="{{ route('accueil') }}" class="auth-logo">OutDoor</a>
        <div class="auth-slogan">
            <small>VOTRE PROCHAINE AVENTURE</small>
            <h2>La montagne n'attend que vous.</h2>
            <p>Rejoignez la communauté marocaine qui préfère partager plutôt qu'acheter.</p>
        </div>
    </div>

    <div class="auth-formulaire">
        <div class="auth-carte">
            <a href="{{ route('accueil') }}" class="auth-retour">← Retour à l'accueil</a>
            <small class="surtitre">HEUREUX DE VOUS REVOIR</small>
            <h1>Connectez-vous</h1>
            <p class="texte-gris">Accédez à vos réservations et à vos échanges.</p>

            @include('partials.messages-flash')

            <form method="POST" action="{{ route('connexion') }}">
                @csrf

                <div class="champ">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           placeholder="sarah@email.ma" autocomplete="email" required autofocus>
                    @error('email')
                        <p class="erreur-champ">{{ $message }}</p>
                    @enderror
                </div>

                @include('partials.champ-mot-de-passe', [
                    'id' => 'password',
                    'name' => 'password',
                    'label' => 'Mot de passe',
                    'autocomplete' => 'current-password',
                ])

                <div class="auth-ligne">
                    <label class="case">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        Se souvenir de moi
                    </label>

                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}">Mot de passe oublié ?</a>
                    @endif
                </div>

                <button type="submit" class="btn btn-large">Se connecter →</button>
            </form>

            <p class="auth-bas">Pas encore de compte ? <a href="{{ route('inscription') }}">Créer un compte</a></p>
        </div>
    </div>

</div>
@endsection