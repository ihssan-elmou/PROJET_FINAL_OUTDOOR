{{--
    Barre de navigation du site.
    - visiteur : Accueil, Explorer, Inscription, Connexion
    - connecté : Accueil, Explorer, Mes réservations, Mes favoris,
      changement d'espace, icônes, avatar, Déconnexion
--}}

@php
    $utilisateur = auth()->user();
@endphp

<header class="entete">

    <div class="entete-gauche">
        <a href="{{ route('accueil') }}" class="logo"><img src="{{ asset('images/logo-navbar.png') }}" alt="OutDoor" style="height:50px; width:auto; display:block;"></a>

        @auth
            <span class="pastille-espace">ESPACE CLIENT</span>
        @endauth
    </div>

    <button type="button" class="burger" aria-label="Menu" aria-expanded="false">
        ☰
    </button>

    <nav class="menu" aria-label="Navigation principale">

        <a href="{{ route('accueil') }}"
           class="{{ request()->routeIs('accueil') ? 'actif' : '' }}">
            Accueil
        </a>

        <a href="{{ route('annonces.index') }}"
           class="{{ request()->routeIs('annonces.*') ? 'actif' : '' }}">
            Explorer
        </a>

        @auth

            <a href="{{ route('reservations.index') }}"
               class="{{ request()->routeIs('reservations.*') ? 'actif' : '' }}">
                Mes réservations
            </a>

           <a href="{{ route('evaluations.index', ['espace' => 'client']) }}"
   class="{{ request()->routeIs('evaluations.*') ? 'actif' : '' }}">
    Évaluations
</a>

            <a href="{{ route('reclamations.index', ['espace' => 'client']) }}"
   class="{{ request()->routeIs('reclamations.*') ? 'actif' : '' }}">
    Mes réclamations
</a>

            @if (Route::has('favoris.index'))
                <a href="{{ route('favoris.index') }}"
                   class="{{ request()->routeIs('favoris.*') ? 'actif' : '' }}">
                    Mes favoris
                </a>
            @endif

            @if (Route::has('suivis.index'))
                <a href="{{ route('suivis.index') }}"
                    class="{{ request()->routeIs('suivis.*') ? 'actif' : '' }}">
                    Mes partenaires suivis
    </a>
@endif

            @if ($utilisateur->est_partenaire)
                @include('partials.lien-espace', ['vers' => 'partenaire'])
            @else
                @include('partials.lien-espace', ['vers' => 'loueur'])
            @endif

            @if ($utilisateur->est_admin && Route::has('admin.tableau'))
                <a href="{{ route('admin.tableau') }}"
                   class="{{ request()->routeIs('admin.*') ? 'actif' : '' }}">
                    Administration
                </a>
            @endif

            {{-- Icônes messagerie et notifications --}}
            <div class="menu-icones">

                {{-- Messagerie --}}
                @if (Route::has('messages.index'))
                    <a href="{{ route('messages.index') }}"
                       class="icone-bouton"
                       aria-label="Messagerie"
                       data-messages-compteur-url="{{ route('messages.compteur') }}">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-4-.9L3 21l1.9-5.5a9 9 0 0 1-.9-4A8.5 8.5 0 0 1 12.5 3h.5a8.5 8.5 0 0 1 8 8v.5Z"/>
                        </svg>

                        <span class="icone-badge"
                              data-messages-compteur-badge
                              @if (($nbMessagesNonLus ?? 0) < 1) hidden @endif>
                            {{ $nbMessagesNonLus ?? 0 }}
                        </span>
                    </a>
                @endif

                {{-- Notifications --}}
                @if (Route::has('notifications.index'))
                    <a href="{{ route('notifications.index') }}"
                       class="icone-bouton"
                       aria-label="Notifications"
                       @if (Route::has('notifications.compteur'))
                           data-compteur-url="{{ route('notifications.compteur') }}"
                       @endif>

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 8-3 8h18s-3-1-3-8"/>
                            <path d="M10 20a2 2 0 0 0 4 0"/>
                        </svg>

                        <span class="icone-badge"
                              data-compteur-badge
                              @if (($nbNotificationsNonLues ?? 0) < 1) hidden @endif>
                            {{ $nbNotificationsNonLues ?? 0 }}
                        </span>
                    </a>
                @endif

            </div>

            {{-- Profil utilisateur --}}
            @include('partials.menu-avatar')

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

        @else

            <a href="{{ route('inscription') }}" class="btn btn-contour">
                Inscription
            </a>

            <a href="{{ route('connexion') }}" class="btn">
                Connexion
            </a>

        @endauth

    </nav>
</header>