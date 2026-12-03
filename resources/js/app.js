import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

// Icônes des marqueurs (sinon elles sont cassées avec Vite)
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIcon2x,
    shadowUrl: markerShadow,
});

// ----- Menu mobile -----
const burger = document.querySelector('.burger');
const menu = document.querySelector('.menu');
if (burger && menu) {
    burger.addEventListener('click', () => {
        const ouvert = menu.classList.toggle('ouvert');
        burger.setAttribute('aria-expanded', ouvert);
    });
}

const tuiles = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const attribution = '© OpenStreetMap';

// ----- Carte de saisie (formulaire d'annonce) : un clic place la position -----
const carteSaisie = document.getElementById('carte-saisie');
if (carteSaisie) {
    const lat = document.getElementById('latitude');
    const lng = document.getElementById('longitude');
    const a = lat.value !== '';
    const depart = a ? [parseFloat(lat.value), parseFloat(lng.value)] : [35.5785, -5.3684]; // Tétouan
    const carte = L.map(carteSaisie).setView(depart, a ? 13 : 9);
    L.tileLayer(tuiles, { attribution }).addTo(carte);

    let marqueur = a ? L.circleMarker(depart).addTo(carte) : null;
    carte.on('click', (e) => {
        lat.value = e.latlng.lat.toFixed(6);
        lng.value = e.latlng.lng.toFixed(6);
        if (marqueur) marqueur.setLatLng(e.latlng);
        else marqueur = L.circleMarker(e.latlng).addTo(carte);
    });
}

// ----- Carte de la fiche annonce : zone approximative (R8) -----
const carteFiche = document.getElementById('carte-fiche');
if (carteFiche && carteFiche.dataset.lat) {
    const pos = [parseFloat(carteFiche.dataset.lat), parseFloat(carteFiche.dataset.lng)];
    const carte = L.map(carteFiche).setView(pos, 13);
    L.tileLayer(tuiles, { attribution }).addTo(carte);
    L.circle(pos, { radius: 800, color: '#2f6b2f' }).addTo(carte);
}

// ----- Carte des résultats de recherche -----
const carteResultats = document.getElementById('carte-resultats');
if (carteResultats) {
    let annonces = [];

    try {
        annonces = JSON.parse(carteResultats.dataset.annonces || '[]');
    } catch (e) {
        annonces = [];
    }

    const localisees = annonces.filter(
        (a) => Number.isFinite(a.lat) && Number.isFinite(a.lng)
    );

    if (localisees.length) {
        const carte = L.map(carteResultats).setView(
            [localisees[0].lat, localisees[0].lng],
            6
        );

        L.tileLayer(tuiles, { attribution }).addTo(carte);

        const marqueurs = [];

        localisees.forEach((a) => {
            const marqueur = L.marker([a.lat, a.lng]).addTo(carte);

            marqueur.bindPopup(`
                <strong>${a.titre}</strong><br>
                ${a.ville}<br>
                ${a.prix} MAD / jour<br>
                <a href="${a.url}">Voir l'annonce</a>
            `);

            marqueurs.push(marqueur);
        });

        if (marqueurs.length > 1) {
            carte.fitBounds(
                L.featureGroup(marqueurs).getBounds().pad(0.15)
            );
        }
    } else {
        carteResultats.hidden = true;
    }
}
