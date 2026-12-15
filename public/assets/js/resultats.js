// Page résultats : appelle /api/parkings.php puis affiche une carte par parking.
// Les fonctions communes (pastille, horaires, GPS…) sont dans commun.js, chargé avant.

const params = new URLSearchParams(window.location.search);
const lat = params.get('lat');
const lon = params.get('lon');
const statut = document.getElementById('statut');
const liste = document.getElementById('liste');

document.getElementById('lieu').textContent = params.get('lieu') || 'votre destination';
document.getElementById('onglet-carte').href = `/carte.php?${params}`;

let parkings = [];                       // tous les résultats reçus
let majDonnees = null;                   // heure de mise à jour des places ("10:42")
const filtresActifs = new Set();         // ex : {'ouvert', 'pmr'}

// --- Chargement ---
async function charger() {
  try {
    const reponse = await fetch(`/api/parkings.php?lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lon)}&rayon=1500`);
    const donnees = await reponse.json();
    if (!reponse.ok) throw new Error(donnees.erreur);
    parkings = donnees.parkings;
    majDonnees = donnees.maj;
    afficher();
  } catch (e) {
    statut.textContent = e.message || 'Impossible de charger les parkings.';
  }
}

// --- Filtres ---
document.querySelectorAll('.puce').forEach((puce) => {
  puce.addEventListener('click', () => {
    const filtre = puce.dataset.filtre;
    const actif = !filtresActifs.has(filtre);
    actif ? filtresActifs.add(filtre) : filtresActifs.delete(filtre);
    puce.setAttribute('aria-pressed', String(actif));
    afficher();
  });
});

function passeLesFiltres(p) {
  if (filtresActifs.has('ouvert') && p.ouvert !== true) return false;
  if (filtresActifs.has('pmr') && !(p.places_pmr > 0)) return false;
  if (filtresActifs.has('tempsreel') && p.places_libres === null) return false;
  return true;
}

// --- Affichage ---
function afficher() {
  const visibles = parkings.filter(passeLesFiltres);
  const maj = majDonnees ? ` · Données mises à jour à ${majDonnees.replace(':', 'h')}` : '';
  statut.textContent = visibles.length === 0
    ? 'Aucun parking ne correspond dans un rayon de 1,5 km.'
    : `${visibles.length} parking(s)${maj}`;
  liste.replaceChildren(...visibles.map(carteParking));
}

function carteParking(p) {
  const li = document.createElement('li');
  li.className = 'carte';

  const haut = document.createElement('div');
  haut.className = 'carte-haut';
  const titre = document.createElement('h2');
  titre.className = 'titre-parking';
  titre.textContent = p.nom;
  haut.append(titre, boutonFavori(p));

  const infos = document.createElement('span');
  infos.className = 'texte-petit';
  infos.textContent = `${texteDistance(p.distance)} · ${texteHoraire(p)}`;

  const bas = document.createElement('div');
  bas.className = 'carte-bas';
  const boutonY = document.createElement('button');
  boutonY.type = 'button';
  boutonY.className = 'bouton-yaller';
  boutonY.textContent = 'Y aller';
  boutonY.setAttribute('aria-label', `Y aller : ${p.nom}`);
  boutonY.addEventListener('click', () => ouvrirChoixGps(p));
  bas.append(pastille(p), boutonY);

  li.append(haut, infos);
  if (p.infos) {
    const note = document.createElement('span');
    note.className = 'texte-petit';
    note.textContent = p.infos;
    li.append(note);
  }
  li.append(bas);
  return li;
}

// --- Favoris : étoile vide = non, pleine = oui (aria-pressed pour les lecteurs d'écran) ---
const csrf = document.querySelector('meta[name="csrf"]').content;
const connecte = document.body.dataset.connecte === '1';

function boutonFavori(p) {
  const bouton = document.createElement('button');
  bouton.type = 'button';
  bouton.className = 'etoile';
  majEtoile(bouton, p);
  bouton.addEventListener('click', async () => {
    if (!connecte) {
      window.location.href = '/connexion.php';
      return;
    }
    const corps = new FormData();
    corps.append('parking_id', p.id);
    const reponse = await fetch('/api/favori.php', { method: 'POST', body: corps, headers: { 'X-CSRF-Token': csrf } });
    if (reponse.ok) {
      p.favori = (await reponse.json()).favori;
      majEtoile(bouton, p);
    }
  });
  return bouton;
}

function majEtoile(bouton, p) {
  bouton.textContent = p.favori ? '★' : '☆';
  bouton.setAttribute('aria-pressed', String(p.favori));
  bouton.setAttribute('aria-label', `${p.nom} dans mes favoris`);
}

charger();
