@extends('layouts.app')

@section('titre', 'Mon profil')

@section('contenu')
<section class="conteneur page-profil">
    <div class="entete-page">
        <div>
            <h1>Mon profil</h1>
            <p>Consultez et modifiez vos informations personnelles.</p>
        </div>
    </div>

    <div class="carte profil-carte">
        <form method="POST" action="{{ route('profil.update') }}">
           @csrf
            @method('PUT')

            <h2 class="profil-titre">Informations personnelles</h2>

           

            <div class="grille-formulaire">
                <div class="champ">
                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom"
                        value="{{ old('prenom', $utilisateur->prenom) }}" required>
                    @error('prenom')
                        <small class="erreur">{{ $message }}</small>
                    @enderror
                </div>

                <div class="champ">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom"
                        value="{{ old('nom', $utilisateur->nom) }}" required>
                    @error('nom')
                        <small class="erreur">{{ $message }}</small>
                    @enderror
                </div>

                <div class="champ">
                    <label for="surnom">Nom d'utilisateur</label>
                    <input type="text" id="surnom" name="surnom"
                        value="{{ old('surnom', $utilisateur->surnom) }}" required>
                    @error('surnom')
                        <small class="erreur">{{ $message }}</small>
                    @enderror
                </div>

                <div class="champ">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email"
                        value="{{ old('email', $utilisateur->email) }}" required>
                    @error('email')
                        <small class="erreur">{{ $message }}</small>
                    @enderror
                </div>

                <div class="champ">
                    <label for="telephone">Téléphone</label>
                    <input type="text" id="telephone" name="telephone"
                        value="{{ old('telephone', $utilisateur->telephone) }}">
                    @error('telephone')
                        <small class="erreur">{{ $message }}</small>
                    @enderror
                </div>

                <div class="champ">
                    <label for="ville">Ville</label>
                    <input type="text" id="ville" name="ville"
                        value="{{ old('ville', $utilisateur->ville) }}">
                    @error('ville')
                        <small class="erreur">{{ $message }}</small>
                    @enderror
                </div>

                <div class="champ champ-large">
                    <label for="adresse">Adresse</label>
                    <input type="text" id="adresse" name="adresse"
                        value="{{ old('adresse', $utilisateur->adresse) }}">
                    @error('adresse')
                        <small class="erreur">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            <div class="actions-formulaire">
                <button type="submit" class="btn">Enregistrer les modifications</button>
                <a href="{{ route('accueil') }}" class="btn btn-contour">Annuler</a>
            </div>
        </form>
    </div>
</section>
@endsection