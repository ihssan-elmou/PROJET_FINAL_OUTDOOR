@php
    $annonce = $annonce ?? null;
    $val = fn ($champ, $defaut = '') => old($champ, $annonce?->{$champ} ?? $defaut);
@endphp

@foreach ($errors->all() as $erreur)
    <p class="alerte alerte-erreur">{{ $erreur }}</p>
@endforeach

<div class="champ">
    <label for="titre">Nom de l'équipement *</label>
    <input id="titre" name="titre" type="text" maxlength="120"
           required value="{{ $val('titre') }}"
           placeholder="Ex. Tente Trek 3 places">
</div>

<div class="champ">
    <label for="categorie_id">Catégorie *</label>
    <select id="categorie_id" name="categorie_id" required>
        <option value="">Choisir une catégorie</option>
        @foreach ($categories as $categorie)
            @if ($categorie->parent_id)
                <option value="{{ $categorie->id }}"
                    @selected((string) $val('categorie_id') === (string) $categorie->id)>
                    {{ $categorie->nom }}
                </option>
            @endif
        @endforeach
    </select>
</div>

<div class="champ">
    <label for="description">Description</label>
    <textarea id="description" name="description" rows="5"
              maxlength="5000">{{ $val('description') }}</textarea>
</div>

<div class="grille-formulaire">
    <div class="champ">
        <label for="prix_jour">Prix par jour (MAD) *</label>
        <input id="prix_jour" name="prix_jour" type="number"
               min="0.01" step="0.01" required value="{{ $val('prix_jour') }}">
    </div>
    <div class="champ">
        <label for="caution">Caution (MAD)</label>
        <input id="caution" name="caution" type="number"
               min="0" step="0.01" value="{{ $val('caution', 0) }}">
    </div>
</div>

<div class="champ">
    <label for="ville">Ville *</label>
    <input id="ville" name="ville" type="text" maxlength="60"
           required value="{{ $val('ville') }}">
</div>

<div class="grille-formulaire">
    <div class="champ">
        <label for="date_dispo">Disponible à partir du *</label>
        <input id="date_dispo" name="date_dispo" type="date" required
               @unless ($annonce) min="{{ today()->toDateString() }}" @endunless
               value="{{ $val('date_dispo') ? \Illuminate\Support\Carbon::parse($val('date_dispo'))->format('Y-m-d') : '' }}">
    </div>
    <div class="champ">
        <label for="date_fin_dispo">Disponible jusqu'au</label>
        <input id="date_fin_dispo" name="date_fin_dispo" type="date"
               @unless ($annonce) min="{{ today()->toDateString() }}" @endunless
               value="{{ $val('date_fin_dispo') ? \Illuminate\Support\Carbon::parse($val('date_fin_dispo'))->format('Y-m-d') : '' }}">
    </div>
</div>

<div class="grille-formulaire">
    <div class="champ">
        <label for="capacite">Capacité (personnes)</label>
        <input id="capacite" name="capacite" type="number"
               min="1" max="50" value="{{ $val('capacite') }}">
    </div>
    <div class="champ">
        <label for="poids_kg">Poids (kg)</label>
        <input id="poids_kg" name="poids_kg" type="number"
               min="0" step="0.01" value="{{ $val('poids_kg') }}">
    </div>
</div>

<div class="champ">
    <label for="saison">Saison *</label>
    <select id="saison" name="saison" required>
        <option value="toutes_saisons" @selected($val('saison', 'toutes_saisons') === 'toutes_saisons')>Toutes saisons</option>
        <option value="ete" @selected($val('saison') === 'ete')>Été</option>
        <option value="hiver" @selected($val('saison') === 'hiver')>Hiver</option>
    </select>
</div>

<div class="champ">
    <label for="photos">Photos (JPG, PNG ou WEBP — 6 maximum, 2 Mo chacune)</label>
    <input id="photos" name="photos[]" type="file"
           accept=".jpg,.jpeg,.png,.webp" multiple
           {{ $annonce ? '' : 'required' }}>

    @if ($annonce && $annonce->photos->isNotEmpty())
        <p class="texte-gris">Photos déjà enregistrées :</p>
        <div class="photos-existantes">
            @foreach ($annonce->photos as $photo)
                <img src="{{ $photo->url }}"
                     alt="Photo de {{ $annonce->titre }}"
                     width="100" loading="lazy">
            @endforeach
        </div>
    @endif
</div>

<div class="champ">
    <label class="interrupteur" for="livraison_possible">
        <span>Je propose la livraison</span>
        <input id="livraison_possible" name="livraison_possible"
               type="checkbox" value="1"
               @checked($val('livraison_possible', false))>
    </label>
</div>

<div class="champ" id="bloc-frais" @unless ($val('livraison_possible', false)) hidden @endunless>
    <label for="frais_livraison">Frais de livraison (MAD)</label>
    <input id="frais_livraison" name="frais_livraison"
           type="number" min="0" step="0.01"
           value="{{ $val('frais_livraison', 0) }}">
</div>

<h2>Localisation sur la carte</h2>
<p class="texte-gris">
    Cliquez sur la carte pour préciser la position approximative de votre équipement.
</p>

<input type="hidden" id="latitude" name="latitude" value="{{ $val('latitude') }}">
<input type="hidden" id="longitude" name="longitude" value="{{ $val('longitude') }}">

<div id="carte-saisie" class="carte-saisie"
     aria-label="Carte de localisation"></div>

@push('scripts')
<script>
    (function () {
        const interrupteur = document.getElementById('livraison_possible');
        const bloc = document.getElementById('bloc-frais');
        const frais = document.getElementById('frais_livraison');
        const debut = document.getElementById('date_dispo');
        const fin = document.getElementById('date_fin_dispo');

        function majLivraison() {
            bloc.hidden = !interrupteur.checked;
            if (!interrupteur.checked) frais.value = 0;
        }

        function majDates() {
            if (debut.value) {
                fin.min = debut.value;
                if (fin.value && fin.value < debut.value) fin.value = '';
            }
        }

        interrupteur.addEventListener('change', majLivraison);
        debut.addEventListener('change', majDates);
        majLivraison();
        majDates();
    })();
</script>
@endpush