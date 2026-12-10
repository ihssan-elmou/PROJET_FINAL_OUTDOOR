@if ($vers === 'partenaire')
    <a href="{{ route('partenaire.tableau') }}"
       class="{{ request()->routeIs('partenaire.*', 'annonces.create', 'annonces.edit') ? 'actif' : '' }}">
        Espace partenaire
    </a>

@elseif ($vers === 'client')
    <a href="{{ route('accueil') }}">
        Espace client
    </a>

@elseif (Route::has('loueur.devenir'))
    <a href="{{ route('loueur.devenir') }}"
       class="{{ request()->routeIs('loueur.*') ? 'actif' : '' }}">
        Devenir loueur
    </a>
@endif