@extends('layouts.app')

@section('titre', 'Inscription | OutDoor')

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
        <div class="auth-carte auth-carte-large">
            <a href="{{ route('accueil') }}" class="auth-retour">← Retour à l'accueil</a>
            <small class="texte-vert">REJOIGNEZ L'AVENTURE</small>
            <h1>Créer votre compte</h1>
            <p class="texte-gris">Quelques informations et vous êtes prêt à partir.</p>

            @include('partials.messages-flash')

            <form method="POST" action="{{ route('inscription') }}">
                @csrf

                <div class="choix-compte">
                    <label class="choix">
                        <input type="radio" name="type_compte" value="client"
                               @checked(old('type_compte', 'client') === 'client')>
                        <strong>Je loue du matériel</strong>
                        <span>Compte client</span>
                    </label>
                    <label class="choix">
                        <input type="radio" name="type_compte" value="partenaire"
                               @checked(old('type_compte') === 'partenaire')>
                        <strong>Je propose du matériel</strong>
                        <span>Compte partenaire</span>
                    </label>
                </div>
                @error('type_compte')<p class="erreur-champ">{{ $message }}</p>@enderror

                <div class="champs-2">
                    <div class="champ">
                        <label for="prenom">Prénom</label>
                        <input type="text" id="prenom" name="prenom" value="{{ old('prenom') }}" required>
                        @error('prenom')<p class="erreur-champ">{{ $message }}</p>@enderror
                    </div>
                    <div class="champ">
                        <label for="nom">Nom</label>
                        <input type="text" id="nom" name="nom" value="{{ old('nom') }}" required>
                        @error('nom')<p class="erreur-champ">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="champs-2">
                    <div class="champ">
                        <label for="surnom">Surnom</label>
                        <input type="text" id="surnom" name="surnom" value="{{ old('surnom') }}" required>
                        @error('surnom')<p class="erreur-champ">{{ $message }}</p>@enderror
                    </div>
                    <div class="champ">
                        <label for="telephone">Téléphone</label>
                        <input type="tel" id="telephone" name="telephone" value="{{ old('telephone') }}" placeholder="06 00 00 00 00">
                        @error('telephone')<p class="erreur-champ">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="champ">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           autocomplete="email" required>
                    @error('email')<p class="erreur-champ">{{ $message }}</p>@enderror
                </div>

                <div class="champs-2">
                    <div class="champ">
                        <label for="adresse">Adresse</label>
                        <input type="text" id="adresse" name="adresse" value="{{ old('adresse') }}" placeholder="Votre adresse complète">
                        @error('adresse')<p class="erreur-champ">{{ $message }}</p>@enderror
                    </div>
                    <div class="champ">
                        <label for="ville">Ville</label>
                        <input type="text" id="ville" name="ville" value="{{ old('ville') }}">
                        @error('ville')<p class="erreur-champ">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="champs-2">
                    <div class="champ">
                        <label for="password">Mot de passe</label>
                        <input type="password" id="password" name="password" autocomplete="new-password" required>
                        @error('password')<p class="erreur-champ">{{ $message }}</p>@enderror
                    </div>
                    <div class="champ">
                        <label for="password_confirmation">Confirmer</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               autocomplete="new-password" required>
                    </div>
                </div>

                <label class="case">
                    <input type="checkbox" name="conditions" value="1" @checked(old('conditions')) required>
                    J'accepte les conditions générales et la politique de confidentialité
                </label>
                @error('conditions')<p class="erreur-champ">{{ $message }}</p>@enderror

                <button type="submit" class="btn btn-large">Créer mon compte</button>
            </form>

            <p class="auth-bas">Déjà membre ? <a href="{{ route('connexion') }}">Se connecter</a></p>
        </div>
    </div>

</div>
@endsection