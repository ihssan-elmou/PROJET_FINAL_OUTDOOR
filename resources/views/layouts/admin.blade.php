<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titre', 'Administration') - OutDoor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        #filtres-utilisateurs { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 1rem; }
        #filtres-utilisateurs .champ { flex: 1 1 220px; margin: 0; }

        .tableau-ligne { grid-template-columns: minmax(0, 1.5fr) minmax(0, 2.6fr) minmax(0, .9fr) minmax(0, .8fr) minmax(0, 1.3fr) minmax(0, 1fr); }
        .tableau-ligne > * { overflow-wrap: anywhere; }
        .tableau-ligne:not(.tableau-entete):hover { background: var(--vert-clair); }
        .tableau form { margin: 0; }

        .admin-personne { display: flex; align-items: center; gap: .7rem; }
        .admin-personne .avatar { width: 36px; height: 36px; flex-shrink: 0; }
        .ep-contenu .alerte { max-width: none; margin: 0 0 1rem; }

        .admin-droite { display: flex; align-items: center; gap: .8rem; }
        .admin-droite form { margin: 0; }
    </style>
</head>
<body>
    <div class="ep">
        <header class="ep-haut">
            <div class="ep-marque">
                <a href="{{ route('admin.tableau') }}" class="ep-logo"><img src="{{ asset('images/logo-navbar.png') }}" alt="OutDoor" style="height:50px; width:auto; display:block;"></a>
                <span class="ep-pastille">ADMINISTRATION</span>
            </div>

            <div class="admin-droite">
                <span class="menu-nom">{{ auth()->user()->prenom }}</span>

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
            <aside class="ep-sidebar">
                <p class="ep-sidebar-titre">ESPACE ADMINISTRATEUR</p>
                <nav>
                    <a href="{{ route('admin.tableau') }}"
                       class="ep-lien {{ request()->routeIs('admin.tableau') ? 'actif' : '' }}">
                        Tableau de bord
                    </a>
                    <a href="{{ route('admin.utilisateurs.index') }}"
                       class="ep-lien {{ request()->routeIs('admin.utilisateurs.*') ? 'actif' : '' }}">
                        Utilisateurs
                    </a>
                    <a href="{{ route('admin.categories.index') }}"
                       class="ep-lien {{ request()->routeIs('admin.categories.*') ? 'actif' : '' }}">
                        Catégories
                    </a>
                    <a href="{{ route('admin.parametres.edit') }}"
                       class="ep-lien {{ request()->routeIs('admin.parametres.*') ? 'actif' : '' }}">
                        Paramètres
                    </a>
                    <a href="{{ route('admin.comptes-bloques.index') }}"
                       class="ep-lien {{ request()->routeIs('admin.comptes-bloques.*') ? 'actif' : '' }}">
                        Réservations suspendues
                    </a>
                    <a href="{{ route('admin.avis-contestes.index') }}"
                       class="ep-lien {{ request()->routeIs('admin.avis-contestes.*') ? 'actif' : '' }}">
                        Avis contestés
                    </a>
                </nav>
            </aside>

            <main class="ep-contenu">
                @include('partials.messages-flash')
                @error('nom')
                <div class="alerte alerte-erreur">{{ $message }}</div>
                @enderror
                @yield('contenu')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>