<!DOCTYPE html>
<html lang="fr">
<head>
    <!-- Définit l'encodage des caractères -->
    <meta charset="UTF-8">

    <!-- Adapte la largeur de la page à l'écran de l'utilisateur -->
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Fournit le token CSRF pour sécuriser les requêtes JavaScript -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Définit le titre de la page avec un titre par défaut -->
    <title>@yield('titre', 'OutDoor')</title>

    <!-- Charge la police DM Sans depuis Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Charge les fichiers CSS et JavaScript avec Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>

    <!-- Vérifie si la page possède une section plein écran -->
    @hasSection('plein-ecran')

        <!-- Affiche le contenu plein écran sans navbar ni footer -->
        @yield('plein-ecran')

    @else

        <!-- Affiche la barre de navigation -->
        @include('partials.navbar')

        <!-- Affiche les messages de confirmation ou d'erreur -->
        @include('partials.messages-flash')

        <!-- Contient le contenu principal de chaque page -->
        <main>
            @yield('contenu')
        </main>

        <!-- Affiche le pied de page -->
        @include('partials.footer')

    @endif

    <!-- Affiche les scripts JavaScript supplémentaires des pages -->
    @stack('scripts')

</body>
</html>