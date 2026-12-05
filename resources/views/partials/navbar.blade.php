<header class="entete">
    <div class="entete-gauche">
        <a href="{{ route('accueil') }}" class="logo">OutDoor</a>
        @auth
            <span class="pastille-espace">ESPACE CLIENT</span>
        @endauth
    </div>

    <button type="button" class="burger" aria-label="Menu" aria-expanded="false">☰</button>

    <nav class="menu">
        <a href="{{ route('accueil') }}">Accueil</a>
        <a href="{{ route('annonces.index') }}">Explorer</a>

        @auth
            <a href="{{ route('reservations.index') }}">Mes réservations</a>

            @if (auth()->user()->est_partenaire)
                <a href="{{ route('partenaire.tableau') }}">Espace partenaire</a>
            @elseif (Route::has('loueur.devenir'))
                <a href="{{ route('loueur.devenir') }}">Devenir loueur</a>
            @endif

            <span class="menu-nom">{{ auth()->user()->prenom }}</span>

            <form method="POST" action="{{ route('deconnexion') }}">
                @csrf
                <button type="submit" class="btn btn-contour">Déconnexion</button>
            </form>
        @else
            <a href="{{ route('inscription') }}" class="btn btn-contour">Inscription</a>
            <a href="{{ route('connexion') }}" class="btn">Connexion</a>
        @endauth
    </nav>
</header>