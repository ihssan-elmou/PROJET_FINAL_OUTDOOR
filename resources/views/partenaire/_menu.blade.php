@php
    $surTableau = request()->routeIs('partenaire.tableau');
    $sectionActive = request('section', 'tableau');
@endphp

<aside class="partenaire-sidebar">
    <a href="{{ route('partenaire.tableau') }}" class="partenaire-marque">
        <strong>OutDoor</strong>
        <span>ESPACE PARTENAIRE</span>
    </a>

    <nav class="partenaire-navigation" aria-label="Navigation partenaire">
        <a href="{{ route('partenaire.tableau', ['section' => 'tableau']) }}"
           class="{{ $surTableau && $sectionActive !== 'annonces' ? 'actif' : '' }}">
            Tableau de bord
        </a>
        <a href="{{ route('partenaire.tableau', ['section' => 'annonces']) }}"
           class="{{ ($surTableau && $sectionActive === 'annonces') || request()->routeIs('annonces.edit') ? 'actif' : '' }}">
            Mes annonces
        </a>
        <a href="{{ route('annonces.create') }}"
           class="{{ request()->routeIs('annonces.create') ? 'actif' : '' }}">
            Ajouter une annonce
        </a>
    </nav>

    <div class="partenaire-sidebar-bas">
        <p>Besoin d'aide ?</p>
        <span>Contactez notre équipe pour obtenir de l'aide.</span>
        <form method="POST" action="{{ route('deconnexion') }}">
            @csrf
            <button type="submit" class="partenaire-deconnexion">Se déconnecter</button>
        </form>
    </div>
</aside>