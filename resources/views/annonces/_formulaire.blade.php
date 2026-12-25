@php
    $annonce = $annonce ?? null;
    $objets = $objets ?? collect();
    $edition = $annonce !== null;

    $val = fn ($champ, $defaut = '') => old($champ, $annonce?->{$champ} ?? $defaut);
    $valObjet = fn ($champ, $defaut = '') => old($champ, $annonce?->objet?->{$champ} ?? $defaut);

    // Le choix "objet existant / nouvel objet" n'existe qu'à la création, et seulement si le partenaire a déjà des objets
    $choixPossible = ! $edition && $objets->isNotEmpty();
    if ($choixPossible) {
        $mode = old('objet_id') ? 'existant' : (old('titre') !== null ? 'nouveau' : 'existant');
    } else {
        $mode = 'nouveau';
    }

    $saison = $valObjet('saison', 'toutes_saisons');
    if ($saison instanceof \BackedEnum) { $saison = $saison->value; }

    $etat = $valObjet('etat', 'bon');
    if ($etat instanceof \BackedEnum) { $etat = $etat->value; }
@endphp

@foreach ($errors->all() as $erreur)
    <p class="alerte alerte-erreur">{{ $erreur }}</p>
@endforeach

{{-- ===== 1. Objet ===== --}}
@if ($choixPossible)
    <section class="formulaire-bloc">
        <h2>Choisissez l'objet à proposer</h2>
        <p class="texte-gris">Un objet est votre matériel physique. Une annonce est son offre de location.</p>

        <div class="bascule">
            <label>
                <input type="radio" name="mode_objet" value="existant" @checked($mode === 'existant')>
                <span>Objet existant</span>
            </label>
            <label>
                <input type="radio" name="mode_objet" value="nouveau" @checked($mode === 'nouveau')>
                <span>Créer un nouvel objet</span>
            </label>
        </div>

        <div id="bloc-existant" class="objet-liste" @if ($mode !== 'existant') hidden @endif>
            @foreach ($objets as $objet)
                @php $photoObjet = $objet->photos->first(); @endphp
                <label class="objet-carte">
                    <input type="radio" name="objet_id" value="{{ $objet->id }}"
                           @checked((string) old('objet_id') === (string) $objet->id || ($loop->first && ! old('objet_id')))>
                    @if ($photoObjet)
                        <img src="{{ $photoObjet->url }}" alt="{{ $objet->libelle }}">
                    @else
                        <span class="objet-sans-photo">Pas de photo</span>
                    @endif
                    <span class="objet-texte">
                        <strong>{{ $objet->libelle }}</strong>
                        <small>{{ $objet->categorie?->nom }}</small>
                    </span>
                </label>
            @endforeach
        </div>
    </section>
@endif

<section class="formulaire-bloc" id="bloc-objet" @if ($mode === 'existant') hidden @endif>
    <h2>{{ $choixPossible ? 'Nouvel objet' : 'Votre équipement' }}</h2>

    <div class="grille-formulaire">
        <div class="champ">
            <label for="categorie_id">Catégorie *</label>
            <select id="categorie_id" name="categorie_id" required>
                <option value="">Choisir une catégorie</option>
                @foreach ($categories as $categorie)
                    @if ($categorie->parent_id)
                        <option value="{{ $categorie->id }}"
                            @selected((string) $valObjet('categorie_id') === (string) $categorie->id)>
                            {{ $categorie->nom }}
                        </option>
                    @endif
                @endforeach
            </select>
        </div>

        <div class="champ">
            <label for="saison">Saison *</label>
            <select id="saison" name="saison" required>
                <option value="toutes_saisons" @selected($saison === 'toutes_saisons')>Toutes saisons</option>
                <option value="ete" @selected($saison === 'ete')>Été</option>
                <option value="hiver" @selected($saison === 'hiver')>Hiver</option>
            </select>
        </div>
    </div>

    <div class="grille-formulaire">
        <div class="champ">
            <label for="marque">Marque</label>
            <input id="marque" name="marque" type="text" maxlength="60" value="{{ $valObjet('marque') }}">
        </div>
        <div class="champ">
            <label for="modele">Modèle</label>
            <input id="modele" name="modele" type="text" maxlength="60" value="{{ $valObjet('modele') }}">
        </div>
    </div>

    <div class="grille-formulaire">
        <div class="champ">
            <label for="capacite">Capacité (personnes)</label>
            <input id="capacite" name="capacite" type="number" min="1" max="50" value="{{ $valObjet('capacite') }}">
        </div>
        <div class="champ">
            <label for="poids_kg">Poids (kg)</label>
            <input id="poids_kg" name="poids_kg" type="number" min="0" step="0.01" value="{{ $valObjet('poids_kg') }}">
        </div>
    </div>

    <div class="champ">
        <label for="etat">État</label>
        <select id="etat" name="etat">
            <option value="neuf" @selected($etat === 'neuf')>Neuf</option>
            <option value="bon" @selected($etat === 'bon')>Bon état</option>
            <option value="usage" @selected($etat === 'usage')>Usagé</option>
        </select>
    </div>

    <div class="champ">
        <label for="photos">Photos (JPG, PNG ou WEBP, 6 maximum, 2 Mo chacune)</label>
        <input id="photos" name="photos[]" type="file" accept=".jpg,.jpeg,.png,.webp" multiple>

        @if ($edition && $annonce->photos->isNotEmpty())
            <p class="texte-gris">Photos déjà enregistrées :</p>
            <div class="photos-existantes">
                @foreach ($annonce->photos as $photo)
                    <img src="{{ $photo->url }}" alt="Photo de {{ $annonce->titre }}" width="100" loading="lazy">
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- ===== 2. Annonce ===== --}}
<section class="formulaire-bloc">
    <h2>Votre annonce</h2>

    <div class="champ">
        <label for="titre">Titre de l'annonce *</label>
        <input id="titre" name="titre" type="text" maxlength="120" required
               value="{{ $val('titre') }}" placeholder="Ex. Tente Trek 3 places">
    </div>

    <div class="champ">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="5" maxlength="5000">{{ $val('description') }}</textarea>
    </div>

    <div class="grille-formulaire">
        <div class="champ">
            <label for="prix_jour">Prix par jour (MAD) *</label>
            <input id="prix_jour" name="prix_jour" type="number" min="0.01" step="0.01" required
                   value="{{ $val('prix_jour') }}">
        </div>
        <div class="champ">
            <label for="caution">Caution (MAD)</label>
            <input id="caution" name="caution" type="number" min="0" step="0.01"
                   value="{{ $val('caution', 0) }}">
        </div>
    </div>

    <div class="champ">
        <label for="duree_min">Durée minimale (jours) *</label>
        <input id="duree_min" name="duree_min" type="number" min="1" max="30" step="1" required
               value="{{ $val('duree_min', 1) }}">
    </div>

    <div class="champ">
        <label for="ville">Ville *</label>
        <input id="ville" name="ville" type="text" maxlength="60" required value="{{ $val('ville') }}">
    </div>

    <div class="grille-formulaire">
        <div class="champ">
            <label for="date_dispo">Disponible à partir du *</label>
            <input id="date_dispo" name="date_dispo" type="date" required
                   @unless ($edition) min="{{ today()->toDateString() }}" @endunless
                   value="{{ $val('date_dispo') ? \Illuminate\Support\Carbon::parse($val('date_dispo'))->format('Y-m-d') : '' }}">
        </div>
        <div class="champ">
            <label for="date_fin_dispo">Disponible jusqu'au</label>
            <input id="date_fin_dispo" name="date_fin_dispo" type="date"
                   @unless ($edition) min="{{ today()->toDateString() }}" @endunless
                   value="{{ $val('date_fin_dispo') ? \Illuminate\Support\Carbon::parse($val('date_fin_dispo'))->format('Y-m-d') : '' }}">
        </div>
    </div>

    <div class="champ">
        <label class="interrupteur" for="livraison_possible">
            <span>Je propose la livraison</span>
            <input id="livraison_possible" name="livraison_possible" type="checkbox" value="1"
                   @checked($val('livraison_possible', false))>
        </label>
    </div>

    <div class="champ" id="bloc-frais" @unless ($val('livraison_possible', false)) hidden @endunless>
        <label for="frais_livraison">Frais de livraison (MAD)</label>
        <input id="frais_livraison" name="frais_livraison" type="number" min="0" step="0.01"
               value="{{ $val('frais_livraison', 0) }}">
    </div>
</section>

{{-- ===== 3. Localisation ===== --}}
<section class="formulaire-bloc">
    <h2>Localisation sur la carte</h2>
    <p class="texte-gris">Cliquez sur la carte pour préciser la position approximative de votre équipement.</p>

    <input type="hidden" id="latitude" name="latitude" value="{{ $val('latitude') }}">
    <input type="hidden" id="longitude" name="longitude" value="{{ $val('longitude') }}">

    <div id="carte-saisie" class="carte-saisie" aria-label="Carte de localisation"></div>
</section>

@push('scripts')
<script>
    (function () {
        const creation = {{ $edition ? 'false' : 'true' }};

        // --- Objet existant ou nouvel objet ---
        const radiosMode = document.querySelectorAll('[name=mode_objet]');
        const radiosObjet = document.querySelectorAll('[name=objet_id]');
        const blocExistant = document.getElementById('bloc-existant');
        const blocObjet = document.getElementById('bloc-objet');
        const photos = document.getElementById('photos');

        function majMode() {
            const choisi = document.querySelector('[name=mode_objet]:checked');
            const existant = choisi ? choisi.value === 'existant' : false;

            if (blocExistant) blocExistant.hidden = !existant;
            blocObjet.hidden = existant;

            // Un champ désactivé n'est pas envoyé et n'est pas contrôlé par le navigateur
            blocObjet.querySelectorAll('input, select, textarea').forEach(c => { c.disabled = existant; });
            radiosObjet.forEach(r => { r.disabled = !existant; r.required = existant; });

            photos.required = creation && !existant;
        }

        radiosMode.forEach(r => r.addEventListener('change', majMode));
        majMode();

        // --- Livraison ---
        const interrupteur = document.getElementById('livraison_possible');
        const bloc = document.getElementById('bloc-frais');
        const frais = document.getElementById('frais_livraison');

        function majLivraison() {
            bloc.hidden = !interrupteur.checked;
            if (!interrupteur.checked) frais.value = 0;
        }

        interrupteur.addEventListener('change', majLivraison);
        majLivraison();

        // --- Dates ---
        const debut = document.getElementById('date_dispo');
        const fin = document.getElementById('date_fin_dispo');

        function majDates() {
            if (debut.value) {
                fin.min = debut.value;
                if (fin.value && fin.value < debut.value) fin.value = '';
            }
        }

        debut.addEventListener('change', majDates);
        majDates();

        // --- Caution : 10 fois le prix par jour au maximum ---
        const prix = document.getElementById('prix_jour');
        const caution = document.getElementById('caution');
        const messageCaution = document.createElement('small');
        messageCaution.style.color = '#c0392b';
        caution.after(messageCaution);

        function majCaution() {
            const max = Math.round(1000 * Number(prix.value)) / 100;
            const tropHaute = prix.value !== '' && Number(caution.value) > max;
            const texte = tropHaute ? `La caution ne doit pas dépasser ${max} MAD .` : '';

            messageCaution.textContent = texte;
            caution.setCustomValidity(texte);
        }

        prix.addEventListener('input', majCaution);
        caution.addEventListener('input', majCaution);
        majCaution();

        const duree = document.getElementById('duree_min');
        const messagePeriode = document.createElement('small');
         messagePeriode.style.color = '#c0392b';
         fin.after(messagePeriode);

       function majPeriode() {
    const min = Number(duree.value);
    const jours = (new Date(fin.value) - new Date(debut.value)) / 86400000 + 1;
    const tropCourt = debut.value && fin.value && jours < min;
    const texte = tropCourt ? `La période de disponibilité doit durer au moins ${min} jours.` : '';

    messagePeriode.textContent = texte;
    fin.setCustomValidity(texte);
}

     [debut, fin, duree].forEach(champ => champ.addEventListener('input', majPeriode));
     majPeriode();

    })();
</script>
@endpush