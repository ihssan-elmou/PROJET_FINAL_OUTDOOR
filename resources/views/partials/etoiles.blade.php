@php
    $pleines = (int) round($note ?? 0);
@endphp

<span class="etoiles" title="{{ number_format($note ?? 0, 1, ',') }} sur 5">
    @for ($i = 1; $i <= 5; $i++)
        <span class="{{ $i <= $pleines ? 'etoile-pleine' : 'etoile-vide' }}">★</span>
    @endfor
</span>