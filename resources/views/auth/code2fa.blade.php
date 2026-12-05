@extends('layouts.app')

@section('titre', 'Vérification | OutDoor')

@section('plein-ecran')
@php
    // À l'inscription, l'utilisateur vient de saisir son email : on l'affiche pour qu'il vérifie.
    $emailCode = auth()->user()?->email ?? session('email_2fa');
@endphp
<div class="auth-centre">
    <div class="auth-boite">

        <div class="icone-verif">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/></svg>
        </div>

        <small class="auth-eyebrow">SÉCURITÉ DU COMPTE</small>
        <h1>Vérifiez votre identité</h1>
        <p class="texte-gris">
            Nous avons envoyé un code à 6 chiffres à
            @if ($emailCode)
                <strong>{{ $emailCode }}</strong>.
            @else
                votre adresse email.
            @endif
        </p>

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

            <label class="case">
                <input type="checkbox" name="appareil_confiance" value="1" @checked(old('appareil_confiance', true))>
                Faire confiance à cet appareil 30 jours
            </label>

            <button type="submit" class="btn btn-large">Valider le code</button>
        </form>

        <form method="POST" action="{{ route('2fa.renvoyer') }}" class="renvoi">
            @csrf
            <button type="submit" id="btn-renvoyer" class="lien-bouton">Renvoyer le code</button>
            <span id="compte"></span>
        </form>

        {{-- Visible seulement quand Fatimazahrae aura créé la route (nom proposé : 2fa.modifier) --}}
        @if (Route::has('2fa.modifier'))
            <p class="lien-aide">
                Vous n'avez pas accès à cet email ?
                <a href="{{ route('2fa.modifier') }}">Modifier l'adresse</a>
            </p>
        @endif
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

    // Minuteur du bouton « Renvoyer le code »
    const bouton = document.getElementById('btn-renvoyer');
    const compte = document.getElementById('compte');
    let reste = 45;

    function afficherReste() {
        const m = String(Math.floor(reste / 60)).padStart(2, '0');
        const s = String(reste % 60).padStart(2, '0');
        compte.textContent = 'dans ' + m + ':' + s;
    }

    bouton.disabled = true;
    afficherReste();

    const minuteur = setInterval(() => {
        reste--;
        if (reste <= 0) {
            clearInterval(minuteur);
            bouton.disabled = false;
            compte.textContent = '';
            return;
        }
        afficherReste();
    }, 1000);
</script>
@endpush