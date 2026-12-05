@extends('layouts.app')

@section('plein-ecran')
<div class="espace-partenaire">
    @include('partenaire._menu')

    <div class="partenaire-contenu">
        <header class="partenaire-entete">
            <div>
                <span class="partenaire-surtitre">ESPACE PARTENAIRE</span>
                <h1>Bonjour {{ auth()->user()->prenom }} !</h1>
            </div>

            <div class="partenaire-entete-droite">
                <a href="{{ route('accueil') }}" class="lien-section">Accueil public →</a>
                <a href="{{ route('reservations.index') }}" class="lien-section">Espace client →</a>

                @unless (request()->routeIs('annonces.create'))
                    <a href="{{ route('annonces.create') }}" class="btn partenaire-ajouter">+ Ajouter une annonce</a>
                @endunless

                <div class="partenaire-profil">
                    <span class="avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->prenom, 0, 1)) }}</span>
                    <div>
                        <strong>{{ auth()->user()->prenom }}</strong>
                        <small>Partenaire</small>
                    </div>
                </div>
            </div>
        </header>

        @include('partials.messages-flash')

        @yield('partenaire')
    </div>
</div>
@endsection