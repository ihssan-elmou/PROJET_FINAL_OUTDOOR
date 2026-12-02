@extends('layouts.app')

@section('titre', 'Vérification | OutDoor')

@section('plein-ecran')
<div class="auth-centre">
    <div class="auth-boite">

        <a href="{{ route('accueil') }}" class="auth-logo-sombre">OutDoor</a>
        <p class="texte-gris">Partagez, explorez, profitez !</p>

        <div class="icone-verif">✓</div>
        <h1>Vérifiez votre identité</h1>
        <p class="texte-gris">Nous avons envoyé un code à 6 chiffres à votre adresse email.</p>

        @include('partials.messages-flash')

        <form id="form-code" method="POST" action="{{ route('2fa.verifier') }}">
            @csrf
            <input type="hidden" name="code" id="code">

            <div class="code-cases">
                @for ($i = 0; $i < 6; $i++)
                    <input type="text" class="case-code" maxlength="1" inputmode="numeric"
                           autocomplete="one-time-code" aria-label="Chiffre {{ $i + 1 }}"
                           @if ($i === 0) autofocus @endif>
                @endfor
            </div>
            @error('code')<p class="erreur-champ">{{ $message }}</p>@enderror

            <button type="submit" class="btn btn-large">Valider le code</button>
        </form>

        <form method="POST" action="{{ route('2fa.renvoyer') }}" class="renvoi">
            @csrf
            Vous n'avez rien reçu ?
            <button type="submit" id="btn-renvoyer" class="lien-bouton">Renvoyer le code</button>
            <small id="compte"></small>
        </form>

        <p class="note-securite">Cette étape protège votre compte et vos réservations.</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const cases = document.querySelectorAll('.case-code');
    const cache = document.getElementById('code');

    function assembler() {
        cache.value = Array.from(cases).map(c => c.value).join('');
    }

    cases.forEach((c, i) => {
        c.addEventListener('input', () => {
            c.value = c.value.replace(/\D/g, '');
            if (c.value && cases[i + 1]) cases[i + 1].focus();
            assembler();
        });
        c.addEventListener('keydown', e => {
            if (e.key === 'Backspace' && !c.value && cases[i - 1]) cases[i - 1].focus();
        });
        c.addEventListener('paste', e => {
            e.preventDefault();
            const texte = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6);
            texte.split('').forEach((ch, k) => { cases[k].value = ch; });
            cases[Math.min(texte.length, 5)].focus();
            assembler();
        });
    });

    document.getElementById('form-code').addEventListener('submit', assembler);

    const bouton = document.getElementById('btn-renvoyer');
    let reste = 60;
    const compte = document.getElementById('compte');
    bouton.disabled = true;
    const minuteur = setInterval(() => {
        reste--;
        compte.textContent = 'Nouveau code disponible dans 00:' + String(reste).padStart(2, '0');
        if (reste <= 0) {
            clearInterval(minuteur);
            bouton.disabled = false;
            compte.textContent = '';
        }
    }, 1000);
</script>
@endpush