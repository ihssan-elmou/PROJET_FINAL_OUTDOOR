@extends('layouts.app')

@section('plein-ecran')
<div class="ep">
    <header class="ep-haut">
        <div class="ep-marque">
            <a href="{{ route('accueil') }}" class="ep-logo"><img src="{{ asset('images/logo-navbar.png') }}" alt="OutDoor" style="height:50px; width:auto; display:block;"></a>
            <span class="ep-pastille">ESPACE PARTENAIRE</span>
        </div>

        <a href="{{ route('accueil') }}" class="ep-public">Accueil public →</a>

        <div class="ep-droite">

    {{-- Icône de messagerie partenaire --}}
    <a href="{{ route('partenaire.messages') }}"
       class="icone-bouton"
       aria-label="Messagerie"
       data-messages-compteur-url="{{ route('partenaire.messages.compteur') }}">

        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-4-.9L3 21l1.9-5.5a9 9 0 0 1-.9-4A8.5 8.5 0 0 1 12.5 3h.5a8.5 8.5 0 0 1 8 8v.5Z"/>
        </svg>

        <span class="icone-badge"
              data-messages-compteur-badge
              @if (($nbMessagesNonLusPartenaire ?? 0) < 1) hidden @endif>
            {{ $nbMessagesNonLusPartenaire ?? 0 }}
        </span>
    </a>

    {{-- Avatar partenaire --}}
    @include('partials.menu-avatar', ['espace' => 'partenaire'])
    {{-- Déconnexion --}}
<form method="POST" action="{{ route('deconnexion') }}">
    @csrf

    <button type="submit"
            class="nav-deconnexion"
            aria-label="Déconnexion"
            title="Déconnexion">

        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M10 17l5-5-5-5"/>
            <path d="M15 12H3"/>
            <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
        </svg>

    </button>
</form>

</div>
    </header>

    <div class="ep-corps">
        @include('partials.sidebar-partenaire')

        <div class="ep-contenu">
            @include('partials.messages-flash')

            @yield('partenaire')
        </div>
    </div>
</div>
@endsection