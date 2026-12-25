@extends('layouts.app')

@section('titre', $annonce->titre . ' | OutDoor')

@section('contenu')
@php
    $photos = $annonce->photos;
    $saison = $annonce->saison instanceof \BackedEnum ? $annonce->saison->value : $annonce->saison;
    $nomsSaison = ['toutes_saisons' => 'Toutes saisons', 'ete' => 'Été', 'hiver' => 'Hiver'];
    $disponible = $annonce->date_dispo->lte(today())
        && ($annonce->date_fin_dispo === null || $annonce->date_fin_dispo->gte(today()));
    $initiales = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($annonce->partenaire->surnom, 0, 2));
@endphp

<div class="conteneur fiche">

    <nav class="fil-ariane">
        <a href="{{ route('accueil') }}">Accueil</a> ›
        <a href="{{ route('annonces.index', ['categorie' => $annonce->categorie_id]) }}">{{ $annonce->categorie->nom }}</a> ›
        <a href="{{ route('annonces.index', ['ville' => $annonce->ville]) }}">{{ $annonce->ville }}</a> ›
        <span>{{ $annonce->titre }}</span>
    </nav>

    <header class="fiche-entete">
        <div>
            <h1>{{ $annonce->titre }}</h1>
            <p class="fiche-lieu">
    {{ $annonce->ville }} ·

    @if ($avisObjet->isNotEmpty())
        @include('partials.etoiles', ['note' => $noteObjet])
        <strong>{{ number_format($noteObjet, 1, ',', ' ') }}/5</strong>
        ({{ $avisObjet->count() }} avis)
    @else
        @include('partials.etoiles', ['note' => null])
        Pas encore d'avis
    @endif
</p>
        </div>

        
        <div class="fiche-badges">
            @if ($annonce->est_premium)
                <span class="badge-premium badge-fixe">Premium</span>
            @endif
            <span class="badge-statut {{ $disponible ? 'badge-ok' : 'badge-ko' }}">
                {{ $disponible ? 'Disponible' : 'Indisponible' }}
            </span>
        </div>
    </header>

    

    <div class="fiche-colonnes">

        <div class="fiche-gauche">

            <div class="galerie">
                @if ($photos->isNotEmpty())
                    <img class="galerie-grande" src="{{ $photos->first()->url }}" alt="{{ $annonce->titre }}">
                    <div class="galerie-petites">
                        @foreach ($photos->slice(1, 2) as $photo)
                            <img src="{{ $photo->url }}" alt="{{ $annonce->titre }}">
                        @endforeach
                    </div>
                @else
                    <div class="carte-sans-photo galerie-grande">Pas de photo</div>
                @endif
            </div>

            <div class="caracteristiques">
                <div><strong>{{ $annonce->capacite ?? '—' }}</strong><span>Personnes</span></div>
                <div><strong>{{ $annonce->poids_kg ? $annonce->poids_kg . ' kg' : '—' }}</strong><span>Poids</span></div>
                <div><strong>{{ $nomsSaison[$saison] ?? '—' }}</strong><span>Saison</span></div>
                <div><strong>{{ number_format($annonce->caution, 0, ',', ' ') }} MAD</strong><span>Caution</span></div>
            </div>

            <section class="fiche-bloc">
                <h2>À propos de cet équipement</h2>
                @if ($annonce->description)
                    <p>{!! nl2br(e($annonce->description)) !!}</p>
                @else
                    <p class="texte-gris">Aucune description.</p>
                @endif
            </section>

           <section class="fiche-bloc proprietaire">
    <div class="avatar">{{ $initiales }}</div>

    <div class="proprietaire-infos">
    <small>PROPRIÉTAIRE</small>
    <strong>{{ $annonce->partenaire->surnom }}</strong>

    

    <div class="note-partenaire">
        @if ($nbAvisPartenaire > 0)
            @include('partials.etoiles', ['note' => $notePartenaire])
            <span>
                {{ number_format($notePartenaire, 1, ',', ' ') }}/5
                ({{ $nbAvisPartenaire }} avis)
            </span>
        @else
            <span class="texte-gris">Pas encore d'avis</span>
        @endif
    </div>
</div>

@if (auth()->check() && auth()->id() !== $annonce->partenaire->id)
    <form action="{{ route('suivis.basculer', $annonce->partenaire) }}"
          method="POST"
          style="margin-top: 10px;">
        @csrf

        <button type="submit" class="btn btn-contour">
            {{ $estSuivi ? 'Ne plus suivre' : 'Suivre' }}
        </button>
    </form>
@elseif (!auth()->check())
    <a href="{{ route('connexion') }}" class="btn btn-contour">
        Connectez-vous pour suivre
    </a>
@endif

    <div class="proprietaire-contact">
        @auth
            @if (auth()->id() != $annonce->partenaire->id)
                <a href="{{ route('messages.demarrer', $annonce) }}"
                   class="btn btn-contour">
                    Contacter le propriétaire
                </a>
            @endif
        @else
            <a href="{{ route('connexion') }}" class="btn btn-contour">
                Connectez-vous pour contacter
            </a>
        @endauth
    </div>
</section>

            <section class="fiche-bloc">
                <h2>Localisation</h2>
                <p>{{ $annonce->ville }} · L'adresse exacte sera communiquée après confirmation.</p>

                @if ($annonce->latitude && $annonce->longitude)
                    <div id="carte-fiche" class="carte-leaflet"
                         data-lat="{{ $annonce->latitude }}" data-lng="{{ $annonce->longitude }}"></div>
                @endif
            </section>
        </div>

        <aside class="reservation-bloc">
            <p class="prix-jour"><strong>{{ number_format($annonce->prix_jour, 0, ',', ' ') }} MAD</strong> / jour</p>

            @if ($annonce->duree_min > 1)
                <p>Minimum {{ $annonce->duree_min }} jours de location.</p>
            @endif

            <form id="form-reservation" method="GET" action="{{ route('reservations.create', $annonce) }}"
                  data-prix="{{ $annonce->prix_jour }}"
                  data-frais="{{ $annonce->frais_livraison ?? 0 }}">
                <div class="champ">
                    <label for="date_debut">Arrivée</label>
                    <input type="date" id="date_debut" name="date_debut" min="{{ today()->toDateString() }}" required>
                </div>

                <div class="champ">
                    <label for="date_fin">Retour</label>
                    <input type="date" id="date_fin" name="date_fin" min="{{ today()->toDateString() }}" required>
                </div>

                <div class="champ">
                    <label for="mode_recuperation">Mode de récupération</label>
                    <select id="mode_recuperation" name="mode_recuperation">
                        <option value="retrait">Retrait chez le propriétaire</option>
                        @if ($annonce->livraison_possible)
                            <option value="livraison">Livraison (+ {{ number_format($annonce->frais_livraison, 0, ',', ' ') }} MAD)</option>
                        @endif
                    </select>
                </div>

                <p class="estimation">
                    <span id="detail-prix">Choisissez vos dates</span><br>
                    <strong>Total estimé : <span id="total-prix">—</span></strong>
                </p>
                <small class="texte-gris">Caution : {{ number_format($annonce->caution, 0, ',', ' ') }} MAD (bloquée sur votre carte à la confirmation)</small>

                <button type="submit" class="btn btn-large">Réserver maintenant</button>
            </form>
        </aside>

    </div>
</div>
<section class="conteneur avis-section">
    <h2>Avis des clients</h2>

    @forelse ($avisObjet as $avis)
        <article class="avis-carte">
            <div class="avis-entete">
                <div>
                    <strong>{{ $avis->auteur?->surnom ?? 'Client' }}</strong>

                    <div class="avis-etoiles">
                        @include('partials.etoiles', ['note' => $avis->note])
                    </div>
                </div>

                <time datetime="{{ $avis->created_at?->toDateString() }}">
                    {{ $avis->created_at?->format('d/m/Y') ?? '' }}
                </time>
            </div>

            @if ($avis->commentaire)
                <p class="avis-commentaire">{{ $avis->commentaire }}</p>
            @endif
        </article>
    @empty
        <p class="texte-gris">Aucun avis publié pour le moment.</p>
    @endforelse
</section>
@if ($offresPremium->isNotEmpty())
    <section class="section-premium-categorie">
        <h2>Offres premium de la catégorie</h2>

        <div class="grille-cartes">
            @foreach ($offresPremium as $offre)
                @include('partials.carte-annonce', [
                    'annonce' => $offre
                ])
            @endforeach
        </div>
    </section>
@endif
@endsection

@push('scripts')
<script>
    const formulaire = document.getElementById('form-reservation');
    const prixJour = parseFloat(formulaire.dataset.prix);
    const frais = parseFloat(formulaire.dataset.frais);
    const debut = document.getElementById('date_debut');
    const fin = document.getElementById('date_fin');
    const mode = document.getElementById('mode_recuperation');
    const detail = document.getElementById('detail-prix');
    const total = document.getElementById('total-prix');
    const bouton = formulaire.querySelector('button[type=submit]');
    const dureeMin = {{ max(1, (int) $annonce->duree_min) }};

    // Vérification : la période choisie est-elle déjà réservée ?
    let verif = 0;

    async function verifierDisponibilite() {
        const n = ++verif;
        const url = '{{ route("reservations.disponibilite", $annonce) }}'
                  + '?date_debut=' + debut.value + '&date_fin=' + fin.value;
        try {
            const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await r.json();
            if (n !== verif) return; // une réponse plus récente existe
            if (r.ok && data.disponible === false) {
                detail.textContent = data.message;
                detail.style.color = '#c0392b';
                detail.style.fontWeight = '600';
                total.textContent = '—';
                bouton.disabled = true;
            }
        } catch (e) { /* en cas d'erreur, le serveur revérifiera à la soumission */ }
    }

    function mettreAJour() {
        fin.min = debut.value || '{{ today()->toDateString() }}';

        detail.style.color = '';
        detail.style.fontWeight = '';
        bouton.disabled = false;

        if (!debut.value || !fin.value) {
            verif++;
            detail.textContent = 'Choisissez vos dates';
            total.textContent = '—';
            return;
        }

        if (fin.value < debut.value) {
            verif++;
            detail.textContent = 'Dates invalides : le retour ne peut pas être avant l\'arrivée.';
            detail.style.color = '#c0392b';
            detail.style.fontWeight = '600';
            total.textContent = '—';
            bouton.disabled = true;
            return;
        }

        const jours = Math.round((new Date(fin.value) - new Date(debut.value)) / 86400000) + 1;
        if (jours < dureeMin) {
            verif++;
            detail.textContent = 'La durée minimale de location est de ' + dureeMin + ' jours.';
            detail.style.color = '#c0392b';
            detail.style.fontWeight = '600';
            total.textContent = '—';
            bouton.disabled = true;
            return;
        }

        const livraison = mode.value === 'livraison' ? frais : 0;
        detail.textContent = prixJour + ' MAD × ' + jours + ' jour(s)';
        total.textContent = (prixJour * jours + livraison) + ' MAD';

        verifierDisponibilite();
    }

    debut.addEventListener('change', mettreAJour);
    fin.addEventListener('change', mettreAJour);
    mode.addEventListener('change', mettreAJour);
    mettreAJour();
</script>
@endpush