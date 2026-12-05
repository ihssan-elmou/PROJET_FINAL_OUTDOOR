@extends('layouts.app')

@section('plein-ecran')
<div class="ep">
    <header class="ep-haut">
        <div class="ep-marque">
            <a href="{{ route('accueil') }}" class="ep-logo">OutDoor</a>
            <span class="ep-pastille">ESPACE PARTENAIRE</span>
        </div>

        <a href="{{ route('accueil') }}" class="ep-public">Accueil public →</a>

        <div class="ep-droite">
            @include('partials.menu-avatar', ['espace' => 'partenaire'])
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