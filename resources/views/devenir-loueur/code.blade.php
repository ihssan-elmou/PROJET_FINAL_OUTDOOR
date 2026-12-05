@extends('layouts.app')

@section('titre', 'Vérification | OutDoor')

@section('contenu')
<div class="conteneur conteneur-etroit">
    @include('devenir-loueur._etapes', ['actuelle' => 2])

    <section class="panneau">
        <small class="texte-vert">DEVENIR LOUEUR</small>
        <h1>Saisissez votre code</h1>
        <p class="texte-gris">Nous avons envoyé un code à 6 chiffres à votre adresse email.</p>

        @include('partials.messages-flash')

        <form id="form-code-loueur" method="POST" action="{{ route('loueur.valider') }}">
            @csrf
            <input type="hidden" name="code" id="code-loueur">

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

        <form method="POST" action="{{ route('loueur.envoyer') }}" class="renvoi">
            @csrf
            Vous n'avez rien reçu ?
            <button type="submit" class="lien-bouton">Renvoyer le code</button>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const cases = document.querySelectorAll('#form-code-loueur .case-code');
        const cache = document.getElementById('code-loueur');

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

        document.getElementById('form-code-loueur').addEventListener('submit', assembler);
    })();
</script>
@endpush