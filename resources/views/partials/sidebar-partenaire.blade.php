@php
    $section = request('section', 'tableau');

    $liens = [
        [
            'libelle' => 'Tableau de bord',
            'url' => route('partenaire.tableau', ['section' => 'tableau']),
            'actif' => request()->routeIs('partenaire.tableau') && $section === 'tableau',
        ],
        [
            'libelle' => 'Mes annonces',
            'url' => route('partenaire.tableau', ['section' => 'annonces']),
            'actif' => (request()->routeIs('partenaire.tableau') && $section === 'annonces')
                || request()->routeIs('annonces.edit'),
        ],
        [
            'libelle' => 'Ajouter une annonce',
            'url' => route('annonces.create'),
            'actif' => request()->routeIs('annonces.create'),
        ],
        [
            'libelle' => 'Évaluations',
            'url' => route('evaluations.index', ['espace' => 'partenaire']),
            'actif' => request()->routeIs('evaluations.*'),
        ],
    ];

    if (Route::has('partenaire.reservations')) {
        $liens[] = [
            'libelle' => 'Réservations reçues',
            'url' => route('partenaire.reservations'),
            'actif' => request()->routeIs('partenaire.reservations'),
        ];
    }

    if (Route::has('partenaire.fiches-clients')) {
        $liens[] = [
            'libelle' => 'Fiches clients',
            'url' => route('partenaire.fiches-clients'),
            'actif' => request()->routeIs('partenaire.fiches-clients*'),
        ];
    }

    if (Route::has('partenaire.historique')) {
        $liens[] = [
            'libelle' => 'Historique',
            'url' => route('partenaire.historique'),
            'actif' => request()->routeIs('partenaire.historique'),
        ];
    }

    if (Route::has('reclamations.index')) {
        $liens[] = [
            'libelle' => 'Mes réclamations',
            'url' => route('reclamations.index', ['espace' => 'partenaire']),
            'actif' => request()->routeIs('reclamations.*'),
        ];
    }

    if (Route::has('premium.index')) {
        $liens[] = [
            'libelle' => 'Option Premium',
            'url' => route('premium.index'),
            'actif' => request()->routeIs('premium.*'),
        ];
    }
@endphp

<aside class="ep-sidebar">
    <p class="ep-sidebar-titre">GESTION PARTENAIRE</p>

    <nav aria-label="Navigation partenaire">
        @foreach ($liens as $lien)
            <a href="{{ $lien['url'] }}"
               class="ep-lien {{ $lien['actif'] ? 'actif' : '' }}">
                {{ $lien['libelle'] }}
            </a>
        @endforeach
    </nav>
</aside>