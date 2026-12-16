// Fond de l'accueil : une vraie carte autour de vous, très épurée (décolorée en CSS).
// C'est un simple décor : on ne peut ni la toucher ni la déplacer.
//
// Vie privée : la position reste dans le navigateur, elle n'est envoyée nulle part
// (les tuiles de carte demandées à l'IGN révèlent seulement le quartier affiché, comme toute carte).
// Sans autorisation, la carte est centrée sur le centre-ville d'Angers.

const CENTRE_VILLE = [47.4712, -0.5518];   // place du Ralliement
// Sur un grand écran (ordinateur) on zoome un cran de plus, sinon la carte paraît trop lointaine
const ZOOM = window.innerWidth > 700 ? 17 : 16;

const fond = L.map('fond-carte', {
  zoomControl: false, attributionControl: false,   // crédit IGN écrit en bas de la page
  dragging: false, touchZoom: false, scrollWheelZoom: false,
  doubleClickZoom: false, boxZoom: false, keyboard: false,
}).setView(CENTRE_VILLE, ZOOM);

L.tileLayer(
  'https://data.geopf.fr/wmts?SERVICE=WMTS&REQUEST=GetTile&VERSION=1.0.0'
  + '&LAYER=GEOGRAPHICALGRIDSYSTEMS.PLANIGNV2&STYLE=normal&FORMAT=image/png'
  + '&TILEMATRIXSET=PM&TILEMATRIX={z}&TILEROW={y}&TILECOL={x}',
  { maxNativeZoom: 19, maxZoom: 19 }
).addTo(fond);

// On place le point un peu plus haut que le centre, pour qu'il ne soit pas caché par la recherche
function centrerSur(lat, lon) {
  fond.setView([lat, lon], ZOOM, { animate: false });
  fond.panBy([0, window.innerHeight * 0.25], { animate: false });
}

function afficherVous(lat, lon) {
  const point = document.createElement('span');
  point.className = 'point-vous';
  L.marker([lat, lon], { icon: L.divIcon({ html: point, className: '', iconSize: [18, 18] }), interactive: false }).addTo(fond);
  centrerSur(lat, lon);
}

centrerSur(...CENTRE_VILLE);

// On demande la position dès l'arrivée (choix d'Alexandre : la carte doit montrer où l'on est).
// Si la personne refuse, la carte reste centrée sur le centre-ville : rien ne casse.
if (navigator.geolocation) {
  navigator.geolocation.getCurrentPosition(
    (pos) => afficherVous(pos.coords.latitude, pos.coords.longitude),
    () => {},                                 // refus ou GPS indisponible : on garde le centre-ville
    { maximumAge: 300000, timeout: 10000 }    // une position de moins de 5 min suffit pour un décor
  );
}
