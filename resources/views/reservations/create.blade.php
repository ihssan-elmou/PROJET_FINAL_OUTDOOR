@extends('layouts.app')

@section('titre', 'Réserver ' . $annonce->titre . ' | OutDoor')

@section('contenu')
@php
    $debut = old('date_debut', request('date_debut'));
    $fin = old('date_fin', request('date_fin'));
    $livraisonPossible = (bool) $annonce->livraison_possible;
    $mode = $livraisonPossible ? old('mode_recuperation', request('mode_recuperation', 'retrait')) : 'retrait';
    $surnom = $annonce->partenaire->surnom;
    $initiale = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($surnom, 0, 1));
@endphp

<div class="conteneur reservation-conteneur">
    <a href="{{ route('annonces.show', $annonce) }}" class="lien-retour">← Retour à l'annonce</a>

    <div class="reservation-titre">
        <small class="surtitre">DEMANDE DE RÉSERVATION</small>
        <h1>Finalisez votre séjour</h1>
    </div>

    <ol class="etapes">
        <li class="etape actif" id="indic-1"><span>1</span> Détails</li>
        <li class="etape" id="indic-2"><span>2</span> Confirmation</li>
        <li class="etape" id="indic-3"><span>3</span> Terminé</li>
    </ol>

    <form method="POST" action="{{ route('reservations.store', $annonce) }}"
          id="form-reservation" class="reservation-grille"
          data-prix="{{ $annonce->prix_jour }}"
          data-frais="{{ $annonce->frais_livraison ?? 0 }}">
        @csrf

        <div class="reservation-carte">

            @if ($errors->any())
                <div class="erreur-formulaire">
                    @foreach ($errors->all() as $erreur)
                        <p>{{ $erreur }}</p>
                    @endforeach
                </div>
            @endif

            {{-- ÉTAPE 1 : détails --}}
            <section id="panneau-1">
                <h2>Dates et récupération</h2>
                <p class="texte-gris">Indiquez vos dates : la disponibilité est vérifiée à l'envoi de la demande.</p>

                <div class="champs-2">
                    <div class="champ">
                        <label for="date_debut">Date d'arrivée</label>
                        <input type="date" id="date_debut" name="date_debut" value="{{ $debut }}"
                               min="{{ today()->toDateString() }}" required>
                    </div>
                    <div class="champ">
                        <label for="date_fin">Date de retour</label>
                        <input type="date" id="date_fin" name="date_fin" value="{{ $fin }}"
                               min="{{ today()->toDateString() }}" required>
                    </div>
                </div>
                <p class="erreur-champ" id="erreur-dates" hidden></p>

                <div class="choix-recup">
                    <label class="choix-carte">
                        <input type="radio" name="mode_recuperation" value="retrait" @checked($mode === 'retrait')>
                        <span>
                            <strong>Retrait sur place</strong>
                            <small>Gratuit · adresse après confirmation</small>
                        </span>
                    </label>

                    <label class="choix-carte {{ $livraisonPossible ? '' : 'desactive' }}">
                        <input type="radio" name="mode_recuperation" value="livraison"
                               @checked($mode === 'livraison') @disabled(! $livraisonPossible)>
                        <span>
                            <strong>Livraison</strong>
                            <small>
                                @if ($livraisonPossible)
                                    {{ number_format($annonce->frais_livraison, 0, ',', ' ') }} MAD · à votre adresse
                                @else
                                    Non disponible pour cette annonce
                                @endif
                            </small>
                        </span>
                    </label>
                </div>

                <div class="champ" id="bloc-adresse" hidden>
                    <label for="adresse_livraison">Adresse de livraison</label>
                    <input type="text" id="adresse_livraison" name="adresse_livraison"
                           value="{{ old('adresse_livraison') }}">
                </div>

                <div class="champ">
                    <label for="message">Message à {{ $surnom }}</label>
                    <textarea id="message" name="message" rows="4"
                              placeholder="Présentez votre projet, posez vos questions...">{{ old('message') }}</textarea>
                </div>

                <div class="reservation-actions">
                    <button type="button" class="btn btn-large btn-auto" id="btn-continuer">Continuer →</button>
                </div>
            </section>

            {{-- ÉTAPE 2 : confirmation --}}
            <section id="panneau-2" hidden>
                <h2>Vérifiez votre demande</h2>
                <p class="texte-gris">Relisez les informations avant l'envoi au propriétaire.</p>

                <dl class="recap">
                    <div><dt>Matériel</dt><dd>{{ $annonce->titre }}</dd></div>
                    <div><dt>Dates</dt><dd id="recap-dates">—</dd></div>
                    <div><dt>Récupération</dt><dd id="recap-mode">—</dd></div>
                    <div><dt>Total estimé</dt><dd id="recap-total">—</dd></div>
                    <div><dt>Caution</dt>
                        <dd>{{ number_format($annonce->caution, 0, ',', ' ') }} MAD, bloquée sur votre carte à la confirmation de la réservation, libérée après la location</dd></div>
                </dl>

                <div class="conditions-location">

    <h3>Conditions de location</h3>

    <ul>
        @foreach (config('conditions_location.recapitulatif') as $condition)
            <li>{{ $condition }}</li>
        @endforeach
    </ul>

    <p>
        <a href="{{ route('conditions.location') }}"
           target="_blank"
           rel="noopener">
            Lire les conditions complètes
        </a>
    </p>

    <input type="hidden"
           name="conditions_version"
           value="{{ config('conditions_location.version') }}">

    <label class="case">

        <input type="checkbox"
               name="conditions"
               value="1"
               required
               oninvalid="this.setCustomValidity('Vous devez lire et accepter les conditions de location')"
               onchange="this.setCustomValidity('')">

        J'ai lu et j'accepte les conditions de location.

    </label>

    @error('conditions')
        <p class="erreur-champ">{{ $message }}</p>
    @enderror

    @error('conditions_version')
        <p class="erreur-champ">{{ $message }}</p>
    @enderror

</div>

                <div class="reservation-actions">
                    <button type="button" class="btn btn-contour btn-auto" id="btn-modifier">← Modifier</button>
                    <button type="submit" class="btn btn-large btn-auto">Envoyer la demande</button>
                </div>
            </section>
        </div>

        <aside class="reservation-resume">
            <small class="surtitre">VOTRE RÉSERVATION</small>
            <h3>{{ $annonce->titre }}</h3>

            <div class="resume-proprio">
                <span class="avatar">{{ $initiale }}</span>
                <span>Proposé par <strong>{{ $surnom }}</strong></span>
            </div>

            <div class="resume-ligne"><span>Durée</span><strong id="resume-duree">—</strong></div>
            <div class="resume-ligne"><span>Total estimé</span><strong id="resume-total">—</strong></div>
            <p class="resume-ligne" id="resume-livraison" hidden></p>

            <div class="protection">
                <strong>Demande protégée</strong><br>
                Aucun débit avant confirmation.
            </div>
        </aside>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const f = document.getElementById('form-reservation');
    const prix = parseFloat(f.dataset.prix);
    const frais = parseFloat(f.dataset.frais);
    const dureeMin = {{ max(1, (int) $annonce->duree_min) }};
    const debut = f.date_debut;
    const fin = f.date_fin;
    const adresse = f.adresse_livraison;
    const panneau1 = document.getElementById('panneau-1');
    const panneau2 = document.getElementById('panneau-2');
    const blocAdresse = document.getElementById('bloc-adresse');
    const erreurDates = document.getElementById('erreur-dates');
    const btnContinuer = document.getElementById('btn-continuer');

    let jours = 0;
    let total = 0;

    function modeChoisi() {
        return f.querySelector('[name=mode_recuperation]:checked')?.value ?? 'retrait';
    }

    function majResume() {
        const livraison = modeChoisi() === 'livraison';
        blocAdresse.hidden = !livraison;
        adresse.required = livraison;

        if (debut.value) fin.min = debut.value;

        erreurDates.hidden = true;
        btnContinuer.disabled = false;
        jours = 0;

        if (debut.value && fin.value && fin.value < debut.value) {
            erreurDates.textContent = "La date de retour ne peut pas être avant la date d'arrivée.";
            erreurDates.hidden = false;
            btnContinuer.disabled = true;
        } else if (debut.value && fin.value) {
            jours = Math.round((new Date(fin.value) - new Date(debut.value)) / 86400000) + 1;
        }

        if (jours && jours < dureeMin) {
            erreurDates.textContent = 'La durée minimale de location est de ' + dureeMin + ' jours.';
            erreurDates.hidden = false;
            btnContinuer.disabled = true;
            jours = 0;
        }

        total = jours ? prix * jours + (livraison ? frais : 0) : 0;
        document.getElementById('resume-duree').textContent = jours ? jours + (jours > 1 ? ' jours' : ' jour') : '—';
        document.getElementById('resume-total').textContent = jours ? total + ' MAD' : '—';

        const ligne = document.getElementById('resume-livraison');
        ligne.hidden = !(livraison && jours);
        ligne.innerHTML = '<span>Dont livraison</span><strong>' + frais + ' MAD</strong>';
    }

    function etape1Valide() {
        for (const champ of panneau1.querySelectorAll('input, textarea')) {
            if (!champ.checkValidity()) {
                champ.reportValidity();
                return false;
            }
        }
        return jours > 0;
    }

    function afficherEtape(numero) {
        panneau1.hidden = numero !== 1;
        panneau2.hidden = numero !== 2;
        document.getElementById('indic-1').className = 'etape ' + (numero === 1 ? 'actif' : 'fait');
        document.getElementById('indic-2').className = 'etape ' + (numero === 2 ? 'actif' : '');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    btnContinuer.addEventListener('click', () => {
        if (!etape1Valide()) return;
        document.getElementById('recap-dates').textContent = debut.value + ' → ' + fin.value + ' (' + jours + (jours > 1 ? ' jours' : ' jour') + ')';
        document.getElementById('recap-mode').textContent = modeChoisi() === 'livraison' ? 'Livraison à ' + adresse.value : 'Retrait sur place';
        document.getElementById('recap-total').textContent = total + ' MAD';
        afficherEtape(2);
    });

    document.getElementById('btn-modifier').addEventListener('click', () => afficherEtape(1));

    f.addEventListener('change', majResume);
    majResume();
</script>
@endpush