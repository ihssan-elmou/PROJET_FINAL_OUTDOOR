{{--
    Lien de changement d'espace, avec une petite phrase explicative.
    Paramètre $vers : 'partenaire' | 'client' | 'loueur'
--}}
@php $vers = $vers ?? 'partenaire'; @endphp

@if ($vers === 'partenaire')
    <a href="{{ route('partenaire.tableau') }}"
       class="lien-espace {{ request()->routeIs('partenaire.*', 'annonces.create', 'annonces.edit') ? 'actif' : '' }}">
        <strong>Espace partenaire</strong>
        <small>Gérez vos annonces et vos demandes</small>
    </a>
@elseif ($vers === 'client')
    <a href="{{ route('accueil') }}" class="lien-espace">
        <strong>Espace client</strong>
        <small>Louez du matériel et suivez vos réservations</small>
    </a>
@elseif (Route::has('loueur.devenir'))
    <a href="{{ route('loueur.devenir') }}"
       class="lien-espace {{ request()->routeIs('loueur.*') ? 'actif' : '' }}">
        <strong>Devenir loueur</strong>
        <small>Proposez votre matériel en 3 étapes</small>
    </a>
@endif