
// Gestion des cartes interactives avec Leaflet

import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

// Configuration des icônes des marqueurs pour Vite
delete L.Icon.Default.prototype._getIconUrl;

L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIcon2x,
    shadowUrl: markerShadow,
});

// Échappe le HTML pour éviter les injections XSS
const echapper = (texte) =>
    String(texte).replace(/[&<>"']/g, (c) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    }[c]));

const tuiles = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const attribution = '© OpenStreetMap';

// ----- Carte de saisie du formulaire d'annonce -----
const carteSaisie = document.getElementById('carte-saisie');

if (carteSaisie) {
    const lat = document.getElementById('latitude');
    const lng = document.getElementById('longitude');

    const a = lat.value !== '';
    const depart = a
        ? [parseFloat(lat.value), parseFloat(lng.value)]
        : [35.5785, -5.3684];

    const carte = L.map(carteSaisie).setView(depart, a ? 13 : 9);

    L.tileLayer(tuiles, { attribution }).addTo(carte);

    let marqueur = a ? L.circleMarker(depart).addTo(carte) : null;

    carte.on('click', (e) => {
        lat.value = e.latlng.lat.toFixed(6);
        lng.value = e.latlng.lng.toFixed(6);

        if (marqueur) {
            marqueur.setLatLng(e.latlng);
        } else {
            marqueur = L.circleMarker(e.latlng).addTo(carte);
        }
    });
}

// ----- Carte de la fiche annonce -----
const carteFiche = document.getElementById('carte-fiche');

if (carteFiche && carteFiche.dataset.lat) {
    const pos = [
        parseFloat(carteFiche.dataset.lat),
        parseFloat(carteFiche.dataset.lng),
    ];

    const carte = L.map(carteFiche).setView(pos, 13);

    L.tileLayer(tuiles, { attribution }).addTo(carte);

    L.circle(pos, {
        radius: 800,
        color: '#2f6b2f',
    }).addTo(carte);
}

// ----- Affichage des annonces géolocalisées -----
function afficherAnnonces(element) {
    let annonces = [];

    try {
        annonces = JSON.parse(element.dataset.annonces || '[]');
    } catch (e) {
        annonces = [];
    }

    const localisees = annonces.filter(
        (a) => Number.isFinite(a.lat) && Number.isFinite(a.lng)
    );

    if (!localisees.length) return null;

    const carte = L.map(element).setView(
        [localisees[0].lat, localisees[0].lng],
        6
    );

    L.tileLayer(tuiles, { attribution }).addTo(carte);

    const marqueurs = localisees.map((a) =>
        L.marker([a.lat, a.lng])
            .addTo(carte)
            .bindPopup(`
                <strong>${echapper(a.titre)}</strong><br>
                ${echapper(a.ville)}<br>
                ${echapper(a.prix)} MAD / jour<br>
                <a href="${echapper(a.url)}">Voir l'annonce</a>
            `)
    );

    if (marqueurs.length > 1) {
        carte.fitBounds(
            L.featureGroup(marqueurs).getBounds().pad(0.15)
        );
    }

    return carte;
}

// ----- Carte des résultats de recherche -----
const carteResultats = document.getElementById('carte-resultats');

if (carteResultats && !afficherAnnonces(carteResultats)) {
    carteResultats.hidden = true;
}

// ----- Accueil : bascule Mosaïque / Carte / Liste -----
const bascule = document.querySelector('[data-bascule]');

if (bascule) {
    const grille = document.getElementById('vue-grille');
    const zoneCarte = document.getElementById('vue-carte');

    let carteAccueil = null;

    bascule.querySelectorAll('button').forEach((bouton) => {
        bouton.addEventListener('click', () => {
            const vue = bouton.dataset.vue;

            bascule.querySelectorAll('button').forEach((b) => {
                b.classList.toggle('actif', b === bouton);
            });

            grille.hidden = vue === 'carte';
            grille.classList.toggle('vue-liste', vue === 'liste');
            zoneCarte.hidden = vue !== 'carte';

            if (vue === 'carte') {
                if (!carteAccueil) {
                    carteAccueil = afficherAnnonces(zoneCarte);

                    if (!carteAccueil) {
                        zoneCarte.textContent =
                            "Aucune annonce n'est géolocalisée pour le moment.";
                    }
                } else {
                    carteAccueil.invalidateSize();
                }
            }
        });
    });
}
