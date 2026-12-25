@extends('layouts.app')

@section('titre', 'Inscription | OutDoor')

@section('plein-ecran')
@php
    // Le lien « Devenir loueur » de la navbar arrive avec ?type=partenaire
    $typeParDefaut = request('type') === 'partenaire' ? 'partenaire' : 'client';
@endphp
<div class="auth">

    <div class="auth-visuel"
         style="background-image: linear-gradient(rgba(0,0,0,.25), rgba(0,0,0,.65)), url('{{ asset('images/montagne.jpg') }}');">
        <a href="{{ route('accueil') }}" class="auth-logo"><img src="{{ asset('images/logo-navbar.png') }}" alt="OutDoor" style="height:70px; width:auto; display:block; filter:brightness(0) invert(1);"></a>
        <div class="auth-slogan">
            <small>VOTRE PROCHAINE AVENTURE</small>
            <h2>La montagne n'attend que vous.</h2>
            <p>Rejoignez la communauté marocaine qui préfère partager plutôt qu'acheter.</p>
        </div>
    </div>

    <div class="auth-formulaire">
        <div class="auth-carte auth-carte-large">
            <a href="{{ route('accueil') }}" class="auth-retour">← Retour à l'accueil</a>
            <small class="surtitre">CRÉER VOTRE COMPTE</small>
            <h1>Bienvenue sur OutDoor</h1>
            <p class="texte-gris">Un seul compte pour louer et proposer du matériel.</p>

            @include('partials.messages-flash')

            <form method="POST" action="{{ route('inscription') }}">
                @csrf

                <div class="choix-compte">
                    <label class="choix">
                        <input type="radio" name="type_compte" value="client"
                               @checked(old('type_compte', $typeParDefaut) === 'client')>
                        <span class="choix-icone">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        </span>
                        <span class="choix-texte">
                            <strong>Je loue du matériel</strong>
                            <small>Compte client</small>
                        </span>
                    </label>

                    <label class="choix">
                        <input type="radio" name="type_compte" value="partenaire"
                               @checked(old('type_compte', $typeParDefaut) === 'partenaire')>
                        <span class="choix-icone">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 20 12 4l9 16z"/><path d="M9.5 20 12 15l2.5 5"/></svg>
                        </span>
                        <span class="choix-texte">
                            <strong>Je propose du matériel</strong>
                            <small>Client + partenaire</small>
                        </span>
                    </label>
                </div>
                @error('type_compte')<p class="erreur-champ">{{ $message }}</p>@enderror

                <div class="champs-2">
                    <div class="champ">
                        <label for="prenom">Prénom</label>
                        <input type="text" id="prenom" name="prenom" value="{{ old('prenom') }}" placeholder="Sarah" required>
                        @error('prenom')<p class="erreur-champ">{{ $message }}</p>@enderror
                    </div>
                    <div class="champ">
                        <label for="nom">Nom</label>
                        <input type="text" id="nom" name="nom" value="{{ old('nom') }}" placeholder="El Amrani" required>
                        @error('nom')<p class="erreur-champ">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="champs-2">
                    <div class="champ">
                        <label for="surnom">Surnom</label>
                        <input type="text" id="surnom" name="surnom" value="{{ old('surnom') }}" placeholder="SarahRif" required>
                        @error('surnom')<p class="erreur-champ">{{ $message }}</p>@enderror
                    </div>
                    <div class="champ">
                        <label for="telephone">Téléphone</label>
                        <input type="tel" id="telephone" name="telephone" value="{{ old('telephone') }}" placeholder="+212 6 00 00 00 00">
                        @error('telephone')<p class="erreur-champ">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="champ">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           placeholder="sarah@email.ma" autocomplete="email" required>
                    @error('email')<p class="erreur-champ">{{ $message }}</p>@enderror
                </div>

                <div class="champs-2">
                    <div class="champ">
                        <label for="adresse">Adresse</label>
                        <input type="text" id="adresse" name="adresse" value="{{ old('adresse') }}" placeholder="Tétouan, Maroc">
                        @error('adresse')<p class="erreur-champ">{{ $message }}</p>@enderror
                    </div>
                    <div class="champ">
                        <label for="ville">Ville</label>
                        <input type="text" id="ville" name="ville" value="{{ old('ville') }}" placeholder="Tétouan">
                        @error('ville')<p class="erreur-champ">{{ $message }}</p>@enderror
                    </div>
                </div>

                @include('partials.champ-mot-de-passe', [
                    'id' => 'password',
                    'name' => 'password',
                    'label' => 'Mot de passe',
                    'autocomplete' => 'new-password',
                ])

                @include('partials.champ-mot-de-passe', [
                    'id' => 'password_confirmation',
                    'name' => 'password_confirmation',
                    'label' => 'Confirmation du mot de passe',
                    'autocomplete' => 'new-password',
                ])

                <label class="case">
                    <input type="checkbox" name="conditions" value="1" @checked(old('conditions')) required>
                    J'accepte les conditions d'utilisation et la politique de confidentialité.
                </label>
                @error('conditions')<p class="erreur-champ">{{ $message }}</p>@enderror

                <button type="submit" class="btn btn-large">Créer mon compte →</button>
            </form>

            <p class="auth-bas">Déjà membre ? <a href="{{ route('connexion') }}">Se connecter</a></p>
        </div>
    </div>

</div>
@endsection