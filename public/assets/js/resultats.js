// Page résultats : appelle /api/parkings.php puis affiche une carte par parking.
// Les fonctions communes (pastille, horaires, GPS…) sont dans commun.js, chargé avant.

const params = new URLSearchParams(window.location.search);
const lat = params.get('lat');
const lon = params.get('lon');
const statut = document.getElementById('statut');
const liste = document.getElementById('liste');

const lieuAffiche = params.get('lieu') || 'votre destination';
document.getElementById('lieu').textContent = lieuAffiche;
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
  const maj = majDonnees ? ` · places à ${heure(majDonnees)}` : '';
  statut.textContent = visibles.length === 0
    ? 'Aucun parking ne correspond dans un rayon de 1,5 km.'
    : `${visibles.length} parking${visibles.length > 1 ? 's' : ''} proches de ${lieuAffiche}${maj}`;
  // Deux groupes : d'abord ceux où l'on connaît les places, puis les autres (moins d'infos)
  const avecCapteur = visibles.filter((p) => p.places_libres !== null);
  const sansCapteur = visibles.filter((p) => p.places_libres === null);
  const elements = [];
  if (avecCapteur.length) elements.push(titreGroupe('Places en temps réel'), ...avecCapteur.map(carteParking));
  if (sansCapteur.length) elements.push(titreGroupe('Autres parkings (places inconnues)'), ...sansCapteur.map(carteParking));
  liste.replaceChildren(...elements);
}

function titreGroupe(texte) {
  const li = document.createElement('li');
  li.className = 'titre-groupe';
  const h2 = document.createElement('h2');
  h2.textContent = texte;
  li.append(h2);
  return li;
}

// Une ligne compacte par parking, comme dans les apps de cartes :
// [nombre de places] [nom + distance + horaire] [Y aller]
// Toute la zone de gauche est un seul bouton qui ouvre la fiche (grande zone tactile).
function carteParking(p) {
  const li = document.createElement('li');
  li.className = 'carte';

  const { etat, texte } = etatPlaces(p);

  const zoneFiche = document.createElement('button');
  zoneFiche.type = 'button';
  zoneFiche.className = 'carte-principale';
  zoneFiche.setAttribute('aria-label', `${p.nom}, ${texteDistanceParking(p)}, ${texte}, ${texteHoraire(p)}. Voir la fiche`);
  zoneFiche.addEventListener('click', () => ouvrirFiche(p, { lat: Number(lat), lon: Number(lon) }));

  // Bloc coloré : chiffre en gros + mot (l'info ne passe jamais que par la couleur)
  const bloc = document.createElement('span');
  bloc.className = `bloc-places pastille-${etat}`;
  bloc.setAttribute('aria-hidden', 'true');      // déjà lu dans l'aria-label du bouton
  const chiffre = document.createElement('strong');
  chiffre.textContent = p.places_libres === null ? '?' : String(p.places_libres);
  const mot = document.createElement('span');
  mot.textContent = { libre: 'libres', presque: 'bientôt plein', complet: 'complet', inconnu: 'inconnu' }[etat];
  bloc.append(chiffre, mot);

  const textes = document.createElement('span');
  textes.className = 'carte-textes';
  textes.setAttribute('aria-hidden', 'true');
  const nom = document.createElement('strong');
  nom.className = 'carte-nom';
  nom.textContent = p.nom;
  const infos = document.createElement('span');
  infos.className = 'texte-petit';
  infos.textContent = `${texteDistanceParking(p)} · ${texteHoraire(p)}`;
  textes.append(nom, infos);

  zoneFiche.append(bloc, textes);

  const boutonY = document.createElement('button');
  boutonY.type = 'button';
  boutonY.className = 'bouton-yaller';
  // Icône "flèche de navigation" (comme dans les apps de GPS) ; le texte est dans l'aria-label.
  // innerHTML sans risque ici : c'est un texte fixe écrit par nous, aucune donnée externe dedans.
  boutonY.innerHTML = '<svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M21 3L3 10.5l7.5 2.9L13.5 21z"/></svg>';
  boutonY.setAttribute('aria-label', `Y aller : ${p.nom}`);
  boutonY.addEventListener('click', () => ouvrirChoixGps(p));

  li.append(zoneFiche, boutonY);
  return li;
}

charger();
// Les parkings restent triés par proximité de la DESTINATION (c'est là qu'on va se garer),
// mais la distance affichée est celle depuis vous dès que le GPS répond.
demanderPosition(() => { if (parkings.length) afficher(); });
