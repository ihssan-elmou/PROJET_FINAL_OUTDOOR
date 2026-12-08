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
</head>
<body>
    <div class="ep">
        <header class="ep-haut">
            <div class="ep-marque">
                <a href="{{ route('admin.tableau') }}" class="ep-logo">OutDoor</a>
                <span class="ep-pastille">ADMINISTRATION</span>
            </div>
            <span class="menu-nom">{{ auth()->user()->prenom }}</span>
        </header>

        <div class="ep-corps">
            <aside class="ep-sidebar">
                <p class="ep-sidebar-titre">ESPACE ADMINISTRATEUR</p>
                <nav>
                    <a href="{{ route('admin.tableau') }}"
                       class="ep-lien {{ request()->routeIs('admin.tableau') ? 'actif' : '' }}">
                        Tableau de bord
                    </a>
                </nav>
            </aside>

            <main class="ep-contenu">
                @include('partials.messages-flash')
                @yield('contenu')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>