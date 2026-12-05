{{--
    Avatar + prénom. S'il existe des liens secondaires (favoris, évaluations, profil), l'avatar
    ouvre un petit menu ; sinon il est affiché simplement.
    « Mes réservations », le changement d'espace et la déconnexion sont dans la barre du haut.
--}}
@php
    $u = auth()->user();
    $initiale = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->prenom, 0, 1));

    $liens = collect([
        'favoris.index'     => 'Mes favoris',
        'evaluations.index' => 'Mes évaluations',
        'profil.edit'       => 'Mon profil',
    ])->filter(fn ($libelle, $nomRoute) => Route::has($nomRoute));
@endphp

@if ($liens->isEmpty())
    <span class="menu-profil">
        <span class="avatar-nav">{{ $initiale }}</span>
        <span class="menu-nom">{{ $u->prenom }}</span>
    </span>
@else
    <details class="menu-avatar">
        <summary aria-label="Menu du compte">
            <span class="avatar-nav">{{ $initiale }}</span>
            <span class="menu-nom">{{ $u->prenom }}</span>
            <span class="menu-fleche" aria-hidden="true">▾</span>
        </summary>

        <div class="menu-avatar-panneau">
            @foreach ($liens as $nomRoute => $libelle)
                <a href="{{ route($nomRoute) }}">{{ $libelle }}</a>
            @endforeach
        </div>
    </details>
@endif