@php
    $u = auth()->user();
    $initiale = \Illuminate\Support\Str::upper(
        \Illuminate\Support\Str::substr($u->prenom, 0, 1)
    );
@endphp

<a href="{{ route('profil.edit') }}" class="menu-profil" aria-label="Mon profil">
    <span class="avatar-nav">{{ $initiale }}</span>
    <span class="menu-nom">{{ $u->prenom }}</span>
</a>