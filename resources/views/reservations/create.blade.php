@extends('layouts.app')

@section('titre', 'Réserver ' . $annonce->titre . ' | OutDoor')

@section('contenu')
@php
    $debut = old('date_debut', request('date_debut'));
    $fin = old('date_fin', request('date_fin'));
    $mode = old('mode_recuperation', request('mode_recuperation', 'retrait'));
@endphp

<div class="conteneur">
    <nav class="fil-ariane">
        <a href="{{ route('annonces.show', $annonce) }}">{{ $annonce->titre }}</a> › <span>Réservation</span>
    </nav>

    <h1>Finalisez votre <span class="texte-vert">réservation</span></h1>
    <p class="texte-gris">Encore quelques détails avant le départ.</p>

    <form method="POST" action="{{ route('reservations.store', $annonce) }}"
          id="form-reservation" class="reservation-page"
          data-prix="{{ $annonce->prix_jour }}"
          data-frais="{{ $annonce->frais_livraison ?? 0 }}">
        @csrf

        <div class="reservation-etapes">
            <section class="panneau">
                <h2>1. Vos dates</h2>
                <div class="champs-2">
                    <div class="champ">
                        <label for="date_debut">Date de retrait</label>
                        <input type="date" id="date_debut" name="date_debut" value="{{ $debut }}"
                               min="{{ today()->toDateString() }}" required>
                        @error('date_debut') <p class="erreur-champ">{{ $message }}</p> @enderror
                    </div>
                    <div class="champ">
                        <label for="date_fin">Date de retour</label>
                        <input type="date" id="date_fin" name="date_fin" value="{{ $fin }}"
                               min="{{ today()->toDateString() }}" required>
                        @error('date_fin') <p class="erreur-champ">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="panneau">
                <h2>2. Récupération du matériel</h2>
                <div class="choix-compte">
                    <label class="choix">
                        <input type="radio" name="mode_recuperation" value="retrait" @checked($mode === 'retrait')>
                        <strong>Retrait sur place</strong>
                        <span>Gratuit · {{ $annonce->ville }}</span>
                    </label>
                    @if ($annonce->livraison_possible)
                        <label class="choix">
                            <input type="radio" name="mode_recuperation" value="livraison" @checked($mode === 'livraison')>
                            <strong>Livraison</strong>
                            <span>{{ number_format($annonce->frais_livraison, 0, ',', ' ') }} DH · à votre adresse</span>
                        </label>
                    @endif
                </div>
                <div class="champ" id="bloc-adresse" hidden>
                    <label for="adresse_livraison">Adresse de livraison</label>
                    <input type="text" id="adresse_livraison" name="adresse_livraison" value="{{ old('adresse_livraison') }}">
                    @error('adresse_livraison') <p class="erreur-champ">{{ $message }}</p> @enderror
                </div>
            </section>

            <section class="panneau">
                <h2>3. Message au propriétaire</h2>
                <div class="champ">
                    <textarea name="message" rows="4" placeholder="Présentez votre projet, posez vos questions...">{{ old('message') }}</textarea>
                </div>
                <small class="texte-gris">Le propriétaire dispose de 48 heures pour répondre à votre demande.</small>
            </section>

            <section class="panneau">
                <h2>4. Vos coordonnées</h2>
                <p><strong>{{ auth()->user()->prenom }} {{ auth()->user()->nom }}</strong></p>
                <p class="texte-gris">
                    {{ auth()->user()->email }}@if (auth()->user()->telephone) · {{ auth()->user()->telephone }}@endif
                </p>
                <small class="texte-gris">Transmises au propriétaire uniquement après confirmation.</small>
            </section>

            <label class="case">
                <input type="checkbox" required> J'accepte les conditions de location et la politique d'annulation.
            </label>
        </div>

        <aside class="reservation-bloc">
            <strong>{{ $annonce->titre }}</strong>
            <p class="texte-gris">{{ $annonce->ville }}</p>
            <p class="estimation"><span id="detail-prix">Choisissez vos dates</span></p>
            <p class="estimation" id="ligne-livraison" hidden></p>
            <p class="estimation"><strong>Total : <span id="total-prix">—</span></strong></p>
            <small class="texte-gris">Caution : {{ number_format($annonce->caution, 0, ',', ' ') }} DH (non débitée)</small>
            <button type="submit" class="btn btn-large">Envoyer la demande</button>
            <small class="texte-gris">Vous ne serez débité qu'après confirmation du propriétaire.</small>
        </aside>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const f = document.getElementById('form-reservation');
    const prix = parseFloat(f.dataset.prix), frais = parseFloat(f.dataset.frais);
    const debut = f.date_debut, fin = f.date_fin;
    const adresse = document.getElementById('bloc-adresse');

    function maj() {
        const livraison = f.querySelector('[name=mode_recuperation]:checked')?.value === 'livraison';
        adresse.hidden = !livraison;
        const ligne = document.getElementById('ligne-livraison');
        ligne.hidden = !livraison;
        ligne.textContent = 'Livraison : ' + frais + ' DH';
        if (!debut.value || !fin.value) return;
        const jours = Math.max(1, Math.round((new Date(fin.value) - new Date(debut.value)) / 86400000));
        document.getElementById('detail-prix').textContent = prix + ' DH × ' + jours + ' jour(s)';
        document.getElementById('total-prix').textContent = (prix * jours + (livraison ? frais : 0)) + ' DH';
    }
    f.addEventListener('change', maj);
    maj();
</script>
@endpush