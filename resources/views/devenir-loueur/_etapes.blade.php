@php $actuelle = $actuelle ?? 1; @endphp
<ol class="etapes">
    @foreach ([1 => 'Vos informations', 2 => 'Vérification', 3 => 'Terminé'] as $numero => $libelle)
        <li class="etape {{ $numero === $actuelle ? 'actif' : ($numero < $actuelle ? 'fait' : '') }}">
            <span>{{ $numero }}</span> {{ $libelle }}
        </li>
    @endforeach
</ol>