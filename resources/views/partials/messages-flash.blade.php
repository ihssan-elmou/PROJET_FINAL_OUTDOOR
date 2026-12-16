@php
    $messageSucces = session('succes') ?? session('status');
@endphp

@if ($messageSucces)
    <div class="alerte alerte-succes">{{ $messageSucces }}</div>
@endif

@if (session('erreur'))
    <div class="alerte alerte-erreur">{{ session('erreur') }}</div>
@endif