<header class="entete">
    <a href="{{ route('accueil') }}" class="logo">OutDoor</a>

    <nav class="menu">
        <a href="{{ route('annonces.index') }}">Explorer</a>
        <a href="{{ route('partenaire.annonces.create') }}">Devenir loueur</a>
        <a href="{{ route('inscription') }}" class="btn btn-contour">Inscription</a>
        <a href="{{ route('login') }}" class="btn">Connexion</a>
    </nav>
</header>