// Carte interactive : appui long (ou clic droit) = "je veux aller là" -> parkings proches en pastilles.
// Leaflet : bibliothèque de carte libre. Fond de carte : Plan IGN.

const params = new URLSearchParams(window.location.search);
const statut = document.getElementById('statut');
const CENTRE_ANGERS = [47.4712, -0.5518];

// --- Création de la carte ---
// Boutons +/− seulement sur ordinateur : sur téléphone on zoome avec deux doigts (comme les apps)
const carte = L.map('carte', { zoomControl: !L.Browser.mobile }).setView(CENTRE_ANGERS, 15);
// Fond "Plan IGN" (Géoplateforme de l'IGN) : plus épuré que le fond OSM, gratuit, sans clé,
// service public français. La fonction coucheIGN() est dans commun.js (partagée avec la mini-carte).
coucheIGN().addTo(carte);

const calqueParkings = L.layerGroup().addTo(carte);   // on vide/remplit ce calque à chaque recherche
let epingle = null;

// --- "Je veux aller là" ---
// Ordinateur : clic droit. Android : l'appui long déclenche aussi "contextmenu".
let dernierAppuiLong = 0;
carte.on('contextmenu', (e) => {
  if (Date.now() - dernierAppuiLong < 1000) return;   // déjà traité par notre détecteur (évite le doublon)
  choisirDestination(e.latlng.lat, e.latlng.lng, 'le point choisi');
});

// iPhone : Safari ne déclenche PAS "contextmenu" sur un appui long. On le détecte nous-mêmes :
// doigt posé 500 ms sans bouger (plus de 10 px = l'utilisateur fait glisser la carte, on annule).
const zoneCarte = document.getElementById('carte');
let minuteurAppui = null;
let departAppui = null;

zoneCarte.addEventListener('touchstart', (e) => {
  if (e.touches.length !== 1) return;            // deux doigts = zoom, pas un appui long
  const t = e.touches[0];
  departAppui = { x: t.clientX, y: t.clientY };
  minuteurAppui = setTimeout(() => {
    const rect = zoneCarte.getBoundingClientRect();
    const point = carte.containerPointToLatLng([departAppui.x - rect.left, departAppui.y - rect.top]);
    dernierAppuiLong = Date.now();
    if (navigator.vibrate) navigator.vibrate(30);  // petit retour haptique (Android)
    choisirDestination(point.lat, point.lng, 'le point choisi');
  }, 500);
}, { passive: true });

zoneCarte.addEventListener('touchmove', (e) => {
  if (!departAppui) return;
  const t = e.touches[0];
  if (Math.hypot(t.clientX - departAppui.x, t.clientY - departAppui.y) > 10) clearTimeout(minuteurAppui);
}, { passive: true });

['touchend', 'touchcancel'].forEach((type) => zoneCarte.addEventListener(type, () => clearTimeout(minuteurAppui)));

// Alternative sans appui long (clavier, souris) : chercher au centre de la carte
document.getElementById('ici').addEventListener('click', () => {
  const c = carte.getCenter();
  choisirDestination(c.lat, c.lng, 'le centre de la carte');
});

async function choisirDestination(lat, lon, lieu) {
  // Épingle de destination
  if (epingle) epingle.remove();
  // Épingle aux couleurs du site (au lieu de l'épingle bleue par défaut de Leaflet)
  const icone = document.createElement('span');
  icone.className = 'epingle-destination';
  epingle = L.marker([lat, lon], {
    title: 'Destination',
    icon: L.divIcon({ html: icone, className: '', iconSize: [30, 42], iconAnchor: [15, 42] }),
  }).addTo(carte);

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
      ? `${donnees.parkings.length} parking${donnees.parkings.length > 1 ? 's' : ''} à moins d'1 km · touchez un chiffre`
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
    // Pas de mini-carte dans la fiche ici : la grande carte est déjà affichée derrière
    marqueur.on('click', () => ouvrirFiche(p));   // toucher une pastille = fiche complète
    calqueParkings.addLayer(marqueur);
    points.push([p.lat, p.lon]);
  });

  // Zoom automatique pour voir la destination et tous les parkings
  carte.fitBounds(L.latLngBounds(points), { padding: [40, 40], maxZoom: 17 });
}

// --- Arrivée depuis la page résultats (onglet Carte) : destination déjà connue ---
const lat = parseFloat(params.get('lat'));
const lon = parseFloat(params.get('lon'));
if (!Number.isNaN(lat) && !Number.isNaN(lon)) {
  choisirDestination(lat, lon, params.get('lieu') || 'votre destination');
} else {
  document.getElementById('onglet-liste').href = '/';
}

// --- Votre position : point bleu sur la carte (et distance "depuis vous" dans les fiches) ---
demanderPosition(() => {
  L.circleMarker([positionVous.lat, positionVous.lon], {
    radius: 8, color: '#FFFFFF', weight: 3, fillColor: '#2563EB', fillOpacity: 1,
  }).bindTooltip('Vous êtes ici').addTo(carte);
});
