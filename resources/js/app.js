import './carte.js';

// ----- Menu mobile -----
const burger = document.querySelector('.burger');
const menu = document.querySelector('.menu');
if (burger && menu) {
    burger.addEventListener('click', () => {
        const ouvert = menu.classList.toggle('ouvert');
        burger.setAttribute('aria-expanded', ouvert);
    });
}

// ----- Menu de l'avatar : se ferme quand on clique ailleurs -----
document.addEventListener('click', (e) => {
    document.querySelectorAll('.menu-avatar[open]').forEach((d) => {
        if (!d.contains(e.target)) d.removeAttribute('open');
    });
});

// ----- Bouton « œil » : afficher / masquer un mot de passe -----
document.addEventListener('click', (e) => {
    const oeil = e.target.closest('[data-oeil]');
    if (!oeil) return;

    const champ = document.getElementById(oeil.dataset.oeil);
    const visible = champ.type === 'text';
    champ.type = visible ? 'password' : 'text';
    oeil.setAttribute('aria-label', visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
});

// ----- Favoris AJAX avec XMLHttpRequest -----

document.addEventListener('submit', function (e) {
    const formulaire = e.target.closest('[data-favori-form]');

    if (!formulaire) {
        return;
    }

    // Empêcher le rechargement de la page
    e.preventDefault();

    const bouton = formulaire.querySelector('button[type="submit"]');

    if (bouton.disabled) {
        return;
    }

    bouton.disabled = true;

    // 1. Créer l'objet XMLHttpRequest
    const xhr = new XMLHttpRequest();

    // 2. Ouvrir une requête POST asynchrone
    xhr.open('POST', formulaire.action, true);

    // 3. Ajouter les en-têtes
    xhr.setRequestHeader(
        'X-CSRF-TOKEN',
        formulaire.querySelector('[name="_token"]').value
    );

    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.setRequestHeader('Accept', 'application/json');

    // 4. Vérifier l'état de la requête
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            bouton.disabled = false;

            // 5. Vérifier le statut HTTP
            if (xhr.status === 200) {
                try {
                    // 6. Récupérer la réponse JSON
                    const resultat = JSON.parse(xhr.responseText);

                    // 7. Modifier le cœur sans recharger la page
                    if (resultat.success) {
                        bouton.classList.toggle('actif', resultat.estFavori);

                        bouton.setAttribute(
                            'aria-label',
                            resultat.estFavori
                                ? 'Retirer des favoris'
                                : 'Ajouter aux favoris'
                        );

                        // Supprimer la carte si on retire un favori
                        // depuis la page Mes favoris
                        if (
                            !resultat.estFavori &&
                            window.location.pathname.includes('/favoris')
                        ) {
                            const carte = formulaire.closest('.carte');

                            if (carte) {
                                carte.remove();
                            }
                        }
                    }
                } catch (erreur) {
                    console.error('Erreur JSON :', erreur);
                    alert('Réponse du serveur invalide.');
                }
            } else {
                console.error('Erreur HTTP :', xhr.status);
                alert('Impossible de mettre à jour les favoris.');
            }
        }
    };

    // 8. Gérer les erreurs réseau
    xhr.onerror = function () {
        bouton.disabled = false;
        alert('Erreur réseau. Réessaie.');
    };

    // 9. Envoyer la requête
    xhr.send(null);
});

// ----- Cloche de notifications : mise à jour toutes les 3 secondes (AJAX avec XMLHttpRequest) -----
(function () {
    var cloche = document.querySelector('[data-compteur-url]');
    var badge = cloche ? cloche.querySelector('[data-compteur-badge]') : null;
    if (!cloche || !badge) return;   // visiteur non connecté, ou cloche absente

    var INTERVALLE = 3000;          // 3 secondes

    function actualiserCloche() {
        // Inutile d'interroger le serveur si l'onglet est en arrière-plan
        if (document.visibilityState !== 'visible') return;

        // Création de l'objet XMLHttpRequest (un nouvel objet pour chaque requête)
        var objetXHR = new XMLHttpRequest();

        // Fonction de rappel : appelée à chaque changement d'état
        objetXHR.onreadystatechange = function () {
            // État 4 : les données sont disponibles chez le client ; statut 200 : tout s'est bien passé
            if (objetXHR.readyState === 4 && objetXHR.status === 200) {
                try {
                    var donnees = JSON.parse(objetXHR.responseText);
                    var nombre = Number(donnees.nombre) || 0;

                    // Mise à jour de la page (DOM)
                    badge.textContent = nombre > 99 ? '99+' : nombre;
                    badge.hidden = nombre < 1;
                } catch (erreur) {
                    // Réponse inattendue (par exemple session expirée) : on réessaie au prochain tour
                }
            }
        };

        // Configuration : méthode GET, requête asynchrone (true)
        objetXHR.open('GET', cloche.dataset.compteurUrl, true);
        objetXHR.setRequestHeader('Accept', 'application/json');
        objetXHR.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        // Envoi de la requête
        objetXHR.send(null);
    }

    setInterval(actualiserCloche, INTERVALLE);
    document.addEventListener('visibilitychange', actualiserCloche);   // mise à jour dès qu'on revient sur l'onglet
})();
// ----- Badge de messagerie partenaire : actualisation toutes les 3 secondes -----
(function () {
    var iconeMessages = document.querySelector('[data-messages-compteur-url]');
    var badge = iconeMessages
        ? iconeMessages.querySelector('[data-messages-compteur-badge]')
        : null;

    // Si l'icône n'existe pas, arrêter le script.
    if (!iconeMessages || !badge) return;

    var INTERVALLE = 3000;

    function actualiserCompteurMessages() {

        // Ne pas envoyer de requête si l'onglet est invisible.
        if (document.visibilityState !== 'visible') return;

        var xhr = new XMLHttpRequest();

        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4 && xhr.status === 200) {
                try {
                    var donnees = JSON.parse(xhr.responseText);
                    var nombre = Number(donnees.nombre) || 0;

                    // Actualiser le badge.
                    badge.textContent = nombre > 99 ? '99+' : nombre;
                    badge.hidden = nombre < 1;

                } catch (erreur) {
                    console.error('Erreur lors de la lecture du compteur de messages.');
                }
            }
        };

        xhr.open('GET', iconeMessages.dataset.messagesCompteurUrl, true);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        xhr.send(null);
    }

    // Actualiser dès le chargement de la page.
    actualiserCompteurMessages();

    // Actualiser toutes les 3 secondes.
    setInterval(actualiserCompteurMessages, INTERVALLE);

    // Actualiser lorsqu'on revient sur l'onglet.
    document.addEventListener('visibilitychange', actualiserCompteurMessages);

})();