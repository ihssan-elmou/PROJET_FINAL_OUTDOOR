{{--
    Barre de navigation du site.
    - visiteur : Accueil, Explorer, Inscription, Connexion
    - connecté : Accueil, Explorer, Mes réservations, changement d'espace (avec phrase), icônes, avatar, Déconnexion
--}}
@php $utilisateur = auth()->user(); @endphp

<header class="entete">
    <div class="entete-gauche">
        <a href="{{ route('accueil') }}" class="logo">OutDoor</a>
        @auth
            <span class="pastille-espace">ESPACE CLIENT</span>
        @endauth
    </div>

    <button type="button" class="burger" aria-label="Menu" aria-expanded="false">☰</button>

    <nav class="menu" aria-label="Navigation principale">
        <a href="{{ route('accueil') }}" class="{{ request()->routeIs('accueil') ? 'actif' : '' }}">Accueil</a>
        <a href="{{ route('annonces.index') }}" class="{{ request()->routeIs('annonces.*') ? 'actif' : '' }}">Explorer</a>

        @auth
            <a href="{{ route('reservations.index') }}" class="{{ request()->routeIs('reservations.*') ? 'actif' : '' }}">Mes réservations</a>
             @if (Route::has('favoris.index'))
                <a href="{{ route('favoris.index') }}" class="{{ request()->routeIs('favoris.*') ? 'actif' : '' }}">Mes favoris</a>
             @endif

            {{-- Un partenaire est aussi un client : il passe d'un espace à l'autre ici --}}
            @if ($utilisateur->est_partenaire)
                @include('partials.lien-espace', ['vers' => 'partenaire'])
            @else
                @include('partials.lien-espace', ['vers' => 'loueur'])
            @endif

            @if ($utilisateur->est_admin && Route::has('admin.tableau'))
                <a href="{{ route('admin.tableau') }}" class="{{ request()->routeIs('admin.*') ? 'actif' : '' }}">Administration</a>
            @endif

            <div class="menu-icones">
                @if (Route::has('messages.index'))
                    <a href="{{ route('messages.index') }}" class="icone-bouton" aria-label="Messagerie">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg>
                        @if (($nbMessagesNonLus ?? 0) > 0)
                            <span class="icone-badge">{{ $nbMessagesNonLus }}</span>
                        @endif
                    </a>
                @endif

                                @if (Route::has('notifications.index'))
                    <a href="{{ route('notifications.index') }}" class="icone-bouton" aria-label="Notifications"
                       @if (Route::has('notifications.compteur')) data-compteur-url="{{ route('notifications.compteur') }}" @endif>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
                        <span class="icone-badge" data-compteur-badge @if (($nbNotificationsNonLues ?? 0) < 1) hidden @endif>{{ $nbNotificationsNonLues ?? 0 }}</span>
                    </a>
                @endif
            </div>

            @include('partials.menu-avatar')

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