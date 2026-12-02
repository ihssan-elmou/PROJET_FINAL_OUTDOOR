@if (session('succes'))
    <div class="alerte alerte-succes">{{ session('succes') }}</div>
@endif

@if (session('erreur'))
    <div class="alerte alerte-erreur">{{ session('erreur') }}</div>
@endif