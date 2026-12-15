@extends(request('espace') === 'partenaire' ? 'layouts.partenaire' : 'layouts.app')

@section('titre', 'Mes évaluations | OutDoor')

@section(request('espace') === 'partenaire' ? 'partenaire' : 'contenu')

@php
    $onglet = request('onglet', 'rediger');
    $espace = request('espace') === 'partenaire' ? 'partenaire' : 'client';
@endphp

<section class="evaluation-page">

    {{-- Messages de confirmation et erreurs --}}
    @if (session('succes'))
        <div class="evaluation-information">
            <p>{{ session('succes') }}</p>
        </div>
    @endif

    @if ($errors->has('contestation') || $errors->has('motif') || $errors->has('details'))
        <div class="evaluation-erreur">
            @foreach ($errors->all() as $erreur)
                <p>{{ $erreur }}</p>
            @endforeach
        </div>
    @endif

    {{-- En-tête --}}
    <div class="evaluation-entete">
        <p class="evaluation-surtitre">CONFIANCE PARTAGÉE</p>
        <h1>Mes évaluations</h1>
        <p class="evaluation-description">
            Vos retours aident toute la communauté.
        </p>
    </div>

    {{-- Navigation --}}
    <div class="evaluation-onglets">

        <a href="{{ route('evaluations.index', ['espace' => $espace]) }}"
           class="evaluation-onglet {{ $onglet === 'rediger' ? 'actif' : '' }}">
            À rédiger
        </a>

        <a href="{{ route('evaluations.index', ['espace' => $espace, 'onglet' => 'recues']) }}"
           class="evaluation-onglet {{ $onglet === 'recues' ? 'actif' : '' }}">
            Reçues
        </a>

        <a href="{{ route('evaluations.index', ['espace' => $espace, 'onglet' => 'historique']) }}"
           class="evaluation-onglet {{ $onglet === 'historique' ? 'actif' : '' }}">
            Historique
        </a>

    </div>

    {{-- ONGLET : À RÉDIGER --}}
    @if ($onglet === 'rediger')

        @forelse ($aEvaluer as $r)

            @php
                $annonce = $r->annonce;
                $photo = $annonce->photoPrincipale;
                $estClient = auth()->id() === (int) $r->client_id;
                $partenaire = $annonce->partenaire;
            @endphp

            <div class="evaluation-carte">

                {{-- Résumé de la location --}}
                <div class="evaluation-resume">

                    @if ($photo)
                        <img src="{{ $photo->url }}"
                             alt="{{ $annonce->titre }}"
                             class="evaluation-photo">
                    @else
                        <div class="evaluation-photo evaluation-photo-vide">
                            OutDoor
                        </div>
                    @endif

                    <div class="evaluation-resume-infos">

                        <p class="evaluation-date">
                            Location terminée le
                            {{ $r->date_fin->translatedFormat('j F') }}
                        </p>

                        <h2>{{ $annonce->titre }}</h2>

                        <p class="evaluation-proprietaire">
                            @if ($estClient)
                                Proposée par
                                {{ $partenaire?->prenom }} {{ $partenaire?->nom }}
                            @else
                                Location effectuée par
                                {{ $r->client?->prenom }} {{ $r->client?->nom }}
                            @endif
                        </p>

                    </div>
                </div>

                {{-- Formulaire d'évaluation --}}
                <form method="POST"
                      action="{{ route('evaluations.store', $r) }}"
                      class="form-evaluation-carte">

                    @csrf

                    <h3 class="evaluation-question">
                        Comment s'est passée votre location ?
                    </h3>

                    @if ($estClient)

                        {{-- Évaluation globale de l'objet --}}
                        <div class="evaluation-critere">
                            <span>Évaluation globale de l'objet</span>

                            <div class="evaluation-etoiles">
                                @for ($i = 5; $i >= 1; $i--)
                                    <input
                                        type="radio"
                                        id="objet-{{ $r->id }}-{{ $i }}"
                                        name="note_objet"
                                        value="{{ $i }}"
                                        {{ old('note_objet') == $i ? 'checked' : '' }}
                                        required
                                    >

                                    <label for="objet-{{ $r->id }}-{{ $i }}"
                                           aria-label="{{ $i }} sur 5">★</label>
                                @endfor
                            </div>
                        </div>

                        {{-- Questions dynamiques sur l'objet --}}
                        @foreach (config('questionnaires.objet') as $question)
                            <div class="evaluation-critere">
                                <span>{{ $question['libelle'] }}</span>

                                <div class="evaluation-choix-options">
                                    @foreach ($question['valeurs'] as $valeur => $libelle)
                                        <label>
                                            <input
                                                type="radio"
                                                name="reponses_objet[{{ $question['code'] }}]"
                                                value="{{ $valeur }}"
                                                {{ old('reponses_objet.' . $question['code']) == $valeur ? 'checked' : '' }}
                                                required
                                            >
                                            {{ $libelle }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        {{-- Évaluation globale du partenaire --}}
                        <div class="evaluation-critere">
                            <span>Évaluation globale du partenaire</span>

                            <div class="evaluation-etoiles">
                                @for ($i = 5; $i >= 1; $i--)
                                    <input
                                        type="radio"
                                        id="partenaire-{{ $r->id }}-{{ $i }}"
                                        name="note_partenaire"
                                        value="{{ $i }}"
                                        {{ old('note_partenaire') == $i ? 'checked' : '' }}
                                        required
                                    >

                                    <label for="partenaire-{{ $r->id }}-{{ $i }}"
                                           aria-label="{{ $i }} sur 5">★</label>
                                @endfor
                            </div>
                        </div>

                        {{-- Questions dynamiques sur le partenaire --}}
                        @foreach (config('questionnaires.partenaire') as $question)
                            <div class="evaluation-critere">
                                <span>{{ $question['libelle'] }}</span>

                                <div class="evaluation-choix-options">
                                    @foreach ($question['valeurs'] as $valeur => $libelle)
                                        <label>
                                            <input
                                                type="radio"
                                                name="reponses_partenaire[{{ $question['code'] }}]"
                                                value="{{ $valeur }}"
                                                {{ old('reponses_partenaire.' . $question['code']) == $valeur ? 'checked' : '' }}
                                                required
                                            >
                                            {{ $libelle }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        <input type="hidden" name="commentaire_objet">
                        <input type="hidden" name="commentaire_partenaire">

                    @else

                        {{-- Évaluation globale du client --}}
                        <div class="evaluation-critere">
                            <span>Évaluation globale du client</span>

                            <div class="evaluation-etoiles">
                                @for ($i = 5; $i >= 1; $i--)
                                    <input
                                        type="radio"
                                        id="client-{{ $r->id }}-{{ $i }}"
                                        name="note_client"
                                        value="{{ $i }}"
                                        {{ old('note_client') == $i ? 'checked' : '' }}
                                        required
                                    >

                                    <label for="client-{{ $r->id }}-{{ $i }}"
                                           aria-label="{{ $i }} sur 5">★</label>
                                @endfor
                            </div>
                        </div>

                        {{-- Questions dynamiques sur le client --}}
                        @foreach (config('questionnaires.client') as $question)
                            <div class="evaluation-critere">
                                <span>{{ $question['libelle'] }}</span>

                                <div class="evaluation-choix-options">
                                    @foreach ($question['valeurs'] as $valeur => $libelle)
                                        <label>
                                            <input
                                                type="radio"
                                                name="reponses_client[{{ $question['code'] }}]"
                                                value="{{ $valeur }}"
                                                {{ old('reponses_client.' . $question['code']) == $valeur ? 'checked' : '' }}
                                                required
                                            >
                                            {{ $libelle }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        <input type="hidden" name="commentaire_client">

                    @endif

                    {{-- Commentaire commun --}}
                    <div class="evaluation-commentaire">

                        <label>VOTRE COMMENTAIRE</label>

                        <textarea maxlength="1000"
                                  class="commentaire-commun"
                                  placeholder="Partagez votre expérience avec la communauté...">{{ old('commentaire_objet', old('commentaire_partenaire', old('commentaire_client', ''))) }}</textarea>

                    </div>

                    <button type="submit" class="evaluation-bouton">
                        Envoyer mon évaluation
                    </button>

                </form>

            </div>

        @empty

            <div class="evaluation-carte">
                <p>Aucune réservation à évaluer pour le moment.</p>
            </div>

        @endforelse

    @endif

    {{-- ONGLET : REÇUES --}}
    @if ($onglet === 'recues')

        @forelse ($recues as $e)

            <div class="evaluation-carte evaluation-avis-carte">

                <div class="evaluation-avis-entete">

                    <div>
                        <h2>{{ $e->reservation->annonce->titre }}</h2>

                        <p>
                            Avis de
                            {{ $e->auteur->prenom }}
                            {{ $e->auteur->nom }}
                        </p>
                    </div>

                    <strong>{{ $e->note }}/5 ★</strong>

                </div>

                <p class="evaluation-avis-commentaire">
    {{ $e->commentaire ?: 'Aucun commentaire.' }}
</p>

                {{-- Bouton et formulaire de contestation --}}
                @if ($e->contestations->where('auteur_id', auth()->id())->isEmpty())

                    <details class="evaluation-contestation">

                        <summary class="btn-contester">
                            Contester cet avis
                        </summary>

                        <form method="POST"
                              action="{{ route('evaluations.contester', $e) }}"
                              class="form-contestation">

                            @csrf

                            <div class="form-groupe">
                                <label for="motif-{{ $e->id }}">
                                    Motif de la contestation
                                </label>

                                <select name="motif"
                                        id="motif-{{ $e->id }}"
                                        required>

                                    <option value="">Choisir un motif</option>

                                    <option value="reponses_inexactes">
                                        Les réponses ne correspondent pas à la réalité
                                    </option>

                                    <option value="represailles">
                                        Avis donné en représailles d'un désaccord
                                    </option>

                                    <option value="autre_reservation">
                                        L'avis concerne une autre location
                                    </option>

                                    <option value="autre">
                                        Autre motif (à préciser)
                                    </option>

                                </select>
                            </div>

                            <div class="form-groupe"
                                 id="details-container-{{ $e->id }}"
                                 hidden>

                                <label for="details-{{ $e->id }}">
                                    Précisez votre motif
                                </label>

                                <textarea name="details"
                                          id="details-{{ $e->id }}"
                                          rows="3"
                                          maxlength="1000"
                                          placeholder="Expliquez brièvement votre contestation..."></textarea>
                            </div>

                            <button type="submit" class="btn-contestation-envoyer">
                                Envoyer la contestation
                            </button>

                        </form>

                    </details>

                @else

                    <p class="evaluation-contestation-envoyee">
                        Vous avez déjà contesté cet avis.
                    </p>

                @endif

            </div>

        @empty

            <div class="evaluation-carte">
                <p>Aucun avis reçu pour le moment.</p>
            </div>

        @endforelse

    @endif

    {{-- ONGLET : HISTORIQUE --}}
    @if ($onglet === 'historique')

        @forelse ($donnees as $e)

            <div class="evaluation-carte evaluation-avis-carte">

                <div class="evaluation-avis-entete">

                    <div>
                        <h2>{{ $e->reservation->annonce->titre }}</h2>

                        <p>
                            @switch($e->cible)

                                @case('objet')
                                    Évaluation de l'objet
                                    @break

                                @case('partenaire')
                                    Évaluation du propriétaire
                                    @break

                                @case('client')
                                    Évaluation du client
                                    @break

                            @endswitch
                        </p>
                    </div>

                    <strong>{{ $e->note }}/5 ★</strong>

                </div>

                <p class="evaluation-avis-commentaire">
                    {{ $e->commentaire ?: 'Aucun commentaire.' }}
                </p>

                @if (!empty($e->reponses))
    @php
        $questionnaire = config('questionnaires.' . $e->cible, []);
    @endphp

    <div class="evaluation-reponses">
        <h4>Vos réponses au questionnaire</h4>

        @foreach ($questionnaire as $question)
            @php
                $valeur = $e->reponses[$question['code']] ?? null;
            @endphp

            @if ($valeur !== null)
                <p>
                    <strong>{{ $question['libelle'] }}</strong>
                    {{ $question['valeurs'][$valeur] ?? $valeur }}
                </p>
            @endif
        @endforeach
    </div>
@endif

                <p class="evaluation-statut">
                    {{ $e->visible ? 'Avis publié' : 'En attente de publication' }}
                </p>

            </div>

        @empty

            <div class="evaluation-carte">
                <p>Vous n'avez encore rédigé aucun avis.</p>
            </div>

        @endforelse

    @endif

</section>

{{-- Copie du commentaire commun vers les champs attendus par Laravel --}}
<script>
document.querySelectorAll('.form-evaluation-carte').forEach(function(form) {

    form.addEventListener('submit', function() {

        const commentaire = form.querySelector('.commentaire-commun').value;

        form.querySelectorAll(
            'input[name="commentaire_objet"], input[name="commentaire_partenaire"], input[name="commentaire_client"]'
        ).forEach(function(champ) {

            champ.value = commentaire;

        });

    });

});
</script>

<script>
// Afficher les détails uniquement pour le motif "Autre"
document.querySelectorAll('.form-contestation select[name="motif"]').forEach(function(select) {

    function gererDetails() {
        const formulaire = select.closest('.form-contestation');
        const container = formulaire.querySelector('[id^="details-container-"]');
        const textarea = container.querySelector('textarea');

        const afficher = select.value === 'autre';

        container.hidden = !afficher;
        textarea.required = afficher;

        if (!afficher) {
            textarea.value = '';
        }
    }

    select.addEventListener('change', gererDetails);
    gererDetails();

});
</script>

@endsection