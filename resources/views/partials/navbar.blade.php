<header class="entete">
    <a href="{{ route('accueil') }}" class="logo">OutDoor</a>

    <button type="button" class="burger" aria-label="Menu" aria-expanded="false">☰</button>

    <nav class="menu">
        <a href="{{ route('annonces.index') }}">Explorer</a>

        @auth
            @if (auth()->user()->est_partenaire)
                <a href="{{ route('partenaire.tableau') }}">Mon espace</a>
                <a href="{{ route('annonces.create') }}">Déposer une annonce</a>
            @endif

            <a href="{{ route('reservations.index') }}">Mes réservations</a>

            <span class="menu-nom">{{ auth()->user()->prenom }}</span>

            <form method="POST" action="{{ route('deconnexion') }}">
                @csrf
                <button type="submit" class="btn btn-contour">Déconnexion</button>
            </form>
        @else
            <a href="{{ route('annonces.create') }}">Devenir loueur</a>
            <a href="{{ route('inscription') }}" class="btn btn-contour">Inscription</a>
            <a href="{{ route('connexion') }}" class="btn">Connexion</a>
        @endauth
    </nav>
</header>