// Carte interactive : appui long (ou clic droit) = "je veux aller là" -> parkings proches en pastilles.
// Leaflet : bibliothèque de carte libre. Fond de carte : OpenStreetMap.

const params = new URLSearchParams(window.location.search);
const statut = document.getElementById('statut');
const CENTRE_ANGERS = [47.4712, -0.5518];

// --- Création de la carte ---
const carte = L.map('carte', { zoomControl: true }).setView(CENTRE_ANGERS, 15);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19,
  attribution: '© contributeurs OpenStreetMap', // obligatoire (licence ODbL)
}).addTo(carte);

const calqueParkings = L.layerGroup().addTo(carte);   // on vide/remplit ce calque à chaque recherche
let epingle = null;

// --- "Je veux aller là" ---
// Leaflet transforme l'appui long sur mobile en événement "contextmenu" (comme le clic droit)
carte.on('contextmenu', (e) => choisirDestination(e.latlng.lat, e.latlng.lng, 'le point choisi'));

// Alternative sans appui long (clavier, souris) : chercher au centre de la carte
document.getElementById('ici').addEventListener('click', () => {
  const c = carte.getCenter();
  choisirDestination(c.lat, c.lng, 'le centre de la carte');
});

async function choisirDestination(lat, lon, lieu) {
  // Épingle de destination
  if (epingle) epingle.remove();
  epingle = L.marker([lat, lon], { title: 'Destination', alt: 'Destination' }).addTo(carte);

  document.getElementById('lieu').textContent = lieu === 'le point choisi' ? 'Point choisi sur la carte' : lieu;
  // Le lien "Liste" garde la même destination
  document.getElementById('onglet-liste').href = `/resultats.php?${new URLSearchParams({ lat: lat.toFixed(5), lon: lon.toFixed(5), lieu })}`;
  statut.textContent = 'Recherche des parkings…';

  try {
    const reponse = await fetch(`/api/parkings.php?lat=${lat.toFixed(5)}&lon=${lon.toFixed(5)}&rayon=1000`);
    const donnees = await reponse.json();
    if (!reponse.ok) throw new Error(donnees.erreur);
    afficherParkings(donnees.parkings);
    statut.textContent = donnees.parkings.length
      ? `${donnees.parkings.length} parking(s) à moins d'1 km. Touchez une pastille pour les détails.`
      : "Aucun parking à moins d'1 km de ce point.";
  } catch (err) {
    statut.textContent = err.message || 'Impossible de charger les parkings.';
  }
}

// --- Pastilles sur la carte ---
function afficherParkings(parkings) {
  calqueParkings.clearLayers();
  const points = [epingle.getLatLng()];

  parkings.forEach((p) => {
    const { etat, texte } = etatPlaces(p);

    // Le marqueur est une petite pastille avec le nombre de places (ou "?")
    const contenu = document.createElement('span');
    contenu.className = `marqueur pastille-${etat}`;
    contenu.textContent = p.places_libres === null ? '?' : String(p.places_libres);

    const marqueur = L.marker([p.lat, p.lon], {
      icon: L.divIcon({ html: contenu, className: '', iconSize: null }),
      title: `${p.nom} : ${texte}`,   // lu au survol et par les lecteurs d'écran
      keyboard: true,
    });
    marqueur.bindPopup(() => bulle(p, texte));
    calqueParkings.addLayer(marqueur);
    points.push([p.lat, p.lon]);
  });

  // Zoom automatique pour voir la destination et tous les parkings
  carte.fitBounds(L.latLngBounds(points), { padding: [40, 40], maxZoom: 17 });
}

// Contenu de la bulle (construit en DOM + textContent : anti-XSS)
function bulle(p, texte) {
  const div = document.createElement('div');
  div.className = 'bulle';
  const titre = document.createElement('strong');
  titre.textContent = p.nom;
  const infos = document.createElement('span');
  infos.textContent = `${texteDistance(p.distance)} · ${texteHoraire(p)}`;
  const places = document.createElement('span');
  places.textContent = texte;
  const bouton = document.createElement('button');
  bouton.type = 'button';
  bouton.className = 'bouton-yaller';
  bouton.textContent = 'Y aller';
  bouton.addEventListener('click', () => ouvrirChoixGps(p));
  div.append(titre, infos, places, bouton);
  return div;
}

// --- Arrivée depuis la page résultats (onglet Carte) : destination déjà connue ---
const lat = parseFloat(params.get('lat'));
const lon = parseFloat(params.get('lon'));
if (!Number.isNaN(lat) && !Number.isNaN(lon)) {
  choisirDestination(lat, lon, params.get('lieu') || 'votre destination');
} else {
  document.getElementById('onglet-liste').href = '/';
}
