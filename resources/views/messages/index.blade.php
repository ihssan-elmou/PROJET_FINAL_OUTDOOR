@extends(
    request()->routeIs('partenaire.messages')
        ? 'layouts.partenaire'
        : 'layouts.app'
)

@section('titre', 'Mes messages')

@php
    $estEspacePartenaire = request()->routeIs('partenaire.messages');
@endphp

@section($estEspacePartenaire ? 'partenaire' : 'contenu')

<div class="messages-page">

    <div class="messages-entete">
        <div>
            <span class="surtitre">ESPACE PERSONNEL</span>
            <h1>Mes messages</h1>
            <p>Retrouvez et gérez vos conversations.</p>
        </div>
    </div>

    <div class="messages-conteneur">

        {{-- PANNEAU GAUCHE : LISTE DES CONVERSATIONS --}}
        <aside class="conversations-panneau">

            <div class="conversations-entete">
                <h2>Conversations</h2>
                <span>{{ $conversations->count() }}</span>
            </div>

            {{-- Recherche --}}
            <div class="conversations-recherche">
                <input
                    type="search"
                    id="recherche-conversation"
                    placeholder="Rechercher une conversation..."
                >
            </div>

            <div class="conversations-liste">

                @forelse($conversations as $conversation)

                    @php
                        $utilisateur = auth()->user();

                        $contact = $utilisateur->id == $conversation->client->id
                            ? $conversation->annonce->partenaire
                            : $conversation->client;

                        $nomContact = trim(
                            ($contact->prenom ?? '') . ' ' .
                            ($contact->nom ?? '')
                        );

                        $initiales = strtoupper(
                            substr($contact->prenom ?? '', 0, 1) .
                            substr($contact->nom ?? '', 0, 1)
                        );

                        $selectionnee =
                            request('annonce') == $conversation->annonce->id &&
                            request('client') == $conversation->client->id;

                        $texteRecherche = $nomContact . ' ' .
                            ($conversation->annonce->objet->libelle ?? '');
                    @endphp

                    <a
                        href="{{ $estEspacePartenaire
                            ? route('partenaire.messages', [
                                'annonce' => $conversation->annonce->id,
                                'client' => $conversation->client->id
                            ])
                            : route('messages.index', [
                                'annonce' => $conversation->annonce->id,
                                'client' => $conversation->client->id
                            ]) }}"
                        class="conversation-carte {{ $selectionnee ? 'conversation-active' : '' }}"
                        data-recherche="{{ $texteRecherche }}"
                    >

                        <div class="conversation-avatar">
                            {{ $initiales ?: '?' }}
                        </div>

                        <div class="conversation-informations">

                            <div class="conversation-ligne">
                                <h3>{{ $nomContact ?: 'Utilisateur' }}</h3>

                                @if($conversation->non_lus > 0)
                                    <span class="conversation-non-lus">
                                        {{ $conversation->non_lus }}
                                    </span>
                                @endif
                            </div>

                            <p class="conversation-annonce">
                                {{ $conversation->annonce->objet->libelle ?? 'Annonce' }}
                            </p>

                            <p class="conversation-dernier-message">
                                {{ $conversation->dernier_message->contenu }}
                            </p>

                        </div>

                    </a>

                @empty

                    <div class="conversations-vides">
                        <h3>Aucune conversation</h3>
                        <p>Vos échanges apparaîtront ici.</p>
                    </div>

                @endforelse

            </div>

        </aside>

        {{-- PANNEAU DROIT : DISCUSSION --}}
        <section class="messages-accueil">

            @if($annonce && $client)

                @php
                    $utilisateur = auth()->user();

                    $contact = $utilisateur->id == $client->id
                        ? $annonce->partenaire
                        : $client;

                    $nomContact = trim(
                        ($contact->prenom ?? '') . ' ' .
                        ($contact->nom ?? '')
                    );

                    $initialesContact = strtoupper(
                        substr($contact->prenom ?? '', 0, 1) .
                        substr($contact->nom ?? '', 0, 1)
                    );
                @endphp

                {{-- EN-TÊTE DU CONTACT --}}
                <div class="discussion-entete">

                    <div class="conversation-avatar">
                        {{ $initialesContact ?: '?' }}
                    </div>

                    <div>
                        <h2>{{ $nomContact ?: 'Utilisateur' }}</h2>
                        <p>{{ $annonce->objet->libelle ?? 'Annonce' }}</p>
                    </div>

                </div>

                {{-- LISTE DES MESSAGES --}}
                <div
                    class="discussion-messages"
                    id="discussion-messages"
                    data-utilisateur-id="{{ $utilisateur->id }}"
                    data-url-nouveaux="{{ $estEspacePartenaire
                        ? route('partenaire.messages.nouveaux', [
                            'annonce' => $annonce->id,
                            'client' => $client->id
                        ])
                        : route('messages.nouveaux', [
                            'annonce' => $annonce->id,
                            'client' => $client->id
                        ]) }}"
                >

                    @forelse($messagesSelectionnes as $message)

                        @php
                            $monMessage =
                                $message->expediteur_id == $utilisateur->id;
                        @endphp

                        <div
                            class="message-ligne {{ $monMessage ? 'message-moi' : 'message-autre' }}"
                            data-message-id="{{ $message->id }}"
                        >

                            <div class="message-bulle">

                                <p>{{ $message->contenu }}</p>

                                <span class="message-heure">
                                    {{ $message->date_envoi?->format('H:i') }}
                                </span>

                            </div>

                        </div>

                    @empty

                        <div class="conversation-vide">
                            <h3>Commencez la conversation</h3>
                            <p>Envoyez votre premier message.</p>
                        </div>

                    @endforelse

                </div>

                {{-- FORMULAIRE D'ENVOI --}}
                <form
                    action="{{ $estEspacePartenaire
                        ? route('partenaire.messages.store', [
                            'annonce' => $annonce->id,
                            'client' => $client->id
                        ])
                        : route('messages.store', [
                            'annonce' => $annonce->id,
                            'client' => $client->id
                        ]) }}"
                    method="POST"
                    class="conversation-formulaire"
                    id="formulaire-message"
                >

                    @csrf

                    <textarea
                        name="contenu"
                        rows="2"
                        placeholder="Écrivez votre message..."
                        maxlength="5000"
                        required
                    >{{ old('contenu') }}</textarea>

                    <button type="submit" class="conversation-envoyer">
                        Envoyer ➤
                    </button>

                </form>

                <p id="erreur-ajax" class="erreur-message" hidden></p>

                @error('contenu')
                    <p class="erreur-message">{{ $message }}</p>
                @enderror

            @else

                <div class="messages-accueil-contenu">
                    <h2>Bienvenue dans votre messagerie</h2>

                    <p>
                        Sélectionnez une conversation pour consulter
                        vos échanges et envoyer un message.
                    </p>
                </div>

            @endif

        </section>

    </div>

</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    // --------------------------------------------------
    // 1. NORMALISER LE TEXTE POUR LA RECHERCHE
    // --------------------------------------------------

    function normaliserTexte(texte) {
        return texte
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    // --------------------------------------------------
    // 2. RECHERCHER UNE CONVERSATION
    // --------------------------------------------------

    const rechercheConversation =
        document.getElementById('recherche-conversation');

    rechercheConversation?.addEventListener('input', function () {

        const recherche = normaliserTexte(this.value);

        document.querySelectorAll('.conversation-carte').forEach(carte => {

            const texte = normaliserTexte(
                carte.dataset.recherche || ''
            );

            carte.style.display = texte.includes(recherche)
                ? 'flex'
                : 'none';
        });
    });

    // --------------------------------------------------
    // 3. RÉCUPÉRER LES ÉLÉMENTS DE LA DISCUSSION
    // --------------------------------------------------

    const discussionMessages =
        document.getElementById('discussion-messages');

    const formulaire =
        document.getElementById('formulaire-message');

    const erreurAjax =
        document.getElementById('erreur-ajax');

    if (!discussionMessages || !formulaire) {
        return;
    }

    const utilisateurId =
        Number(discussionMessages.dataset.utilisateurId);

    const urlNouveaux =
        discussionMessages.dataset.urlNouveaux;

    const boutonEnvoyer =
        formulaire.querySelector('button[type="submit"]');

    const champMessage =
        formulaire.querySelector('textarea[name="contenu"]');

    const token =
        formulaire.querySelector('input[name="_token"]').value;

    // Retrouver l'identifiant du dernier message affiché.
    let dernierId = 0;

    document.querySelectorAll('.message-ligne[data-message-id]')
        .forEach(element => {

            const id = Number(element.dataset.messageId);

            if (id > dernierId) {
                dernierId = id;
            }
        });

    // Défilement automatique vers le bas.
    function defilerVersBas() {
        discussionMessages.scrollTop =
            discussionMessages.scrollHeight;
    }

    defilerVersBas();

    // --------------------------------------------------
    // 4. AJOUTER UN MESSAGE DANS LE DOM
    // --------------------------------------------------

    function ajouterMessage(message) {

        // Éviter les doublons.
        if (discussionMessages.querySelector(
            '[data-message-id="' + message.id + '"]'
        )) {
            return;
        }

        // Supprimer le message indiquant que la conversation est vide.
        const messageVide =
            discussionMessages.querySelector('.conversation-vide');

        if (messageVide) {
            messageVide.remove();
        }

        // Créer la ligne du message.
        const ligne = document.createElement('div');

        const monMessage =
            Number(message.expediteur_id) === utilisateurId;

        ligne.className = 'message-ligne ' +
            (monMessage ? 'message-moi' : 'message-autre');

        ligne.dataset.messageId = message.id;

        // Créer la bulle.
        const bulle = document.createElement('div');
        bulle.className = 'message-bulle';

        // Ajouter le contenu de manière sécurisée.
        const contenu = document.createElement('p');
        contenu.textContent = message.contenu;

        // Ajouter l'heure.
        const heure = document.createElement('span');
        heure.className = 'message-heure';
        heure.textContent = message.heure || '';

        // Assembler les éléments.
        bulle.appendChild(contenu);
        bulle.appendChild(heure);
        ligne.appendChild(bulle);

        // Ajouter le message dans la discussion.
        discussionMessages.appendChild(ligne);

        // Mettre à jour le dernier identifiant.
        if (Number(message.id) > dernierId) {
            dernierId = Number(message.id);
        }

        defilerVersBas();
    }

    // --------------------------------------------------
    // 5. ENVOYER UN MESSAGE AVEC XMLHTTPREQUEST
    // --------------------------------------------------

    formulaire.addEventListener('submit', function (event) {

        // Empêcher le rechargement de la page.
        event.preventDefault();

        const contenu = champMessage.value.trim();

        if (contenu === '') {
            return;
        }

        erreurAjax.hidden = true;
        boutonEnvoyer.disabled = true;

        // Créer l'objet XMLHttpRequest.
        const xhr = new XMLHttpRequest();

        // Configurer la requête POST.
        xhr.open('POST', formulaire.action, true);

        xhr.setRequestHeader(
            'Content-Type',
            'application/x-www-form-urlencoded'
        );

        xhr.setRequestHeader('Accept', 'application/json');

        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        // Préparer les données.
        const parametres =
            '_token=' + encodeURIComponent(token) +
            '&contenu=' + encodeURIComponent(contenu);

        // Traiter la réponse du serveur.
        xhr.onreadystatechange = function () {

            if (xhr.readyState === 4) {

                boutonEnvoyer.disabled = false;

                if (xhr.status === 200) {

                    try {

                        const reponse = JSON.parse(xhr.responseText);

                        if (reponse.success && reponse.message) {

                            ajouterMessage(reponse.message);

                            champMessage.value = '';
                            erreurAjax.hidden = true;

                        } else {

                            erreurAjax.textContent =
                                'Impossible d’envoyer le message.';

                            erreurAjax.hidden = false;
                        }

                    } catch (erreur) {

                        erreurAjax.textContent =
                            'Erreur lors de la lecture de la réponse du serveur.';

                        erreurAjax.hidden = false;
                    }

                } else {

                    erreurAjax.textContent =
                        'Erreur lors de l’envoi du message. Code : ' +
                        xhr.status;

                    erreurAjax.hidden = false;
                }
            }
        };

        // Envoyer la requête.
        xhr.send(parametres);
    });

    // --------------------------------------------------
    // 6. RÉCUPÉRER AUTOMATIQUEMENT LES NOUVEAUX MESSAGES
    // --------------------------------------------------

    function recupererNouveauxMessages() {

        const xhr = new XMLHttpRequest();

        const url = urlNouveaux +
            '?dernier_id=' + dernierId;

        // Configurer la requête GET.
        xhr.open('GET', url, true);

        xhr.setRequestHeader('Accept', 'application/json');

        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        // Traiter la réponse.
        xhr.onreadystatechange = function () {

            if (xhr.readyState === 4 && xhr.status === 200) {

                try {

                    const reponse = JSON.parse(xhr.responseText);

                    if (reponse.messages) {

                        reponse.messages.forEach(function (message) {
                            ajouterMessage(message);
                        });
                    }

                } catch (erreur) {

                    console.error(
                        'Erreur lors de la récupération des messages.',
                        erreur
                    );
                }
            }
        };

        // Envoyer la requête.
        xhr.send(null);
    }

    // Vérifier les nouveaux messages toutes les 3 secondes.
    setInterval(recupererNouveauxMessages, 3000);

});
</script>
@endpush
