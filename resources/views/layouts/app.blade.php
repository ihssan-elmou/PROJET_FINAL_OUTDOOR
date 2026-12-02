<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titre', 'OutDoor')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>

@hasSection('plein-ecran')
    @yield('plein-ecran')
@else
    @include('partials.navbar')
    @include('partials.messages-flash')

    <main>
        @yield('contenu')
    </main>

    @include('partials.footer')
@endif

@stack('scripts')
</body>
</html>