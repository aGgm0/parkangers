// Fonctions partagées par les pages résultats et carte.

// "06:00" -> "6h00", "00:30" -> "0h30" (plus lisible que "00h30")
function heure(hhmm) {
  const [h, m] = hhmm.split(':');
  return `${parseInt(h, 10)}h${m}`;
}

function texteHoraire(p) {
  if (p.fermeture_exceptionnelle) return `Fermé : ${p.fermeture_exceptionnelle}`;
  if (p.ouvert_24h) return 'Ouvert 24h/24';
  if (p.ouvert === null) return 'Horaires non renseignés';
  if (p.ouvert) return `Ouvert jusqu'à ${heure(p.fermeture)}`;
  return p.ouverture ? `Fermé, ouvre à ${heure(p.ouverture)}` : 'Fermé';
}

// --- Distance depuis l'utilisateur ---
// La position GPS est lue et utilisée UNIQUEMENT dans le navigateur : elle n'est jamais
// envoyée à notre serveur (RGPD : minimisation). Le calcul se fait ici, en JavaScript.
let positionVous = null;   // { lat, lon } ou null si refusée / indisponible

// Demande la position une fois ; appelle ensuite "apres()" pour réafficher avec les distances
function demanderPosition(apres) {
  if (!navigator.geolocation) return;   // vieux navigateur : on garde la distance depuis la destination
  navigator.geolocation.getCurrentPosition(
    (pos) => {
      positionVous = { lat: pos.coords.latitude, lon: pos.coords.longitude };
      apres();
    },
    () => {},                                      // refusée : pas grave, on reste sur la destination
    { maximumAge: 60000, timeout: 10000 }          // une position de moins d'1 min suffit (éco batterie)
  );
}

// Même formule que distanceMetres() côté PHP (src/geo.php) : Haversine, à vol d'oiseau
function distanceMetres(lat1, lon1, lat2, lon2) {
  const R = 6371000;                      // rayon de la Terre en mètres
  const rad = (d) => d * Math.PI / 180;
  const a = Math.sin(rad(lat2 - lat1) / 2) ** 2
    + Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(rad(lon2 - lon1) / 2) ** 2;
  return 2 * R * Math.asin(Math.sqrt(a));
}

// Texte de distance d'un parking : depuis vous si on connaît votre position, sinon depuis la destination
function texteDistanceParking(p) {
  const d = distanceDepuisVous(p);
  if (d === null) return texteDistance(p.distance);
  return d < 50 ? 'Vous y êtes' : `${texteDistance(d)} de vous`;
}

function distanceDepuisVous(p) {
  return positionVous ? distanceMetres(positionVous.lat, positionVous.lon, p.lat, p.lon) : null;
}

function texteDistance(m) {
  if (m < 50) return 'Sur place';
  return m < 1000 ? `${Math.round(m / 10) * 10} m` : `${(m / 1000).toFixed(1).replace('.', ',')} km`;
}

// Pastille d'état : couleur + icône + chiffre + mot (jamais la couleur seule)
function etatPlaces(p) {
  let etat, texte;
  if (p.places_libres === null) {
    etat = 'inconnu'; texte = 'Places : info non disponible';
  } else if (p.places_libres === 0) {
    etat = 'complet'; texte = '0 place · Complet';
  } else if (estPresqueComplet(p)) {
    etat = 'presque'; texte = `${p.places_libres} places · Presque complet`;
  } else {
    etat = 'libre'; texte = `${p.places_libres} places libres`;
  }
  return { etat, texte };
}

function pastille(p) {
  const { etat, texte } = etatPlaces(p);
  const span = document.createElement('span');
  span.className = `pastille pastille-${etat}`;
  span.textContent = texte;
  return span;
}

// < 10 % de la capacité, ou <= 10 places si on ne connaît pas la capacité
function estPresqueComplet(p) {
  return p.capacite ? p.places_libres < p.capacite * 0.1 : p.places_libres <= 10;
}

// --- Choix du GPS : de simples liens, aucune API ni clé ---
// (la page doit contenir le <dialog id="choix-gps">)
function ouvrirChoixGps(p) {
  document.getElementById('gps-waze').href = `https://waze.com/ul?ll=${p.lat},${p.lon}&navigate=yes`;
  document.getElementById('gps-google').href = `https://www.google.com/maps/dir/?api=1&destination=${p.lat},${p.lon}`;
  document.getElementById('gps-apple').href = `https://maps.apple.com/?daddr=${p.lat},${p.lon}`;
  document.getElementById('choix-gps').showModal();
}


// --- Fiche détaillée d'un parking (toutes les infos dont on dispose) ---
// (la page doit contenir le <dialog id="fiche">)
// "destination" = { lat, lon } du lieu cherché : sert à la mini-carte en haut de la fiche
function ouvrirFiche(p, destination) {
  const contenu = document.getElementById('fiche-contenu');
  const titre = document.createElement('h2');
  titre.id = 'fiche-nom';
  titre.className = 'titre-section';
  titre.textContent = p.nom;
  // À l'ouverture, le focus va sur le titre et pas sur l'étoile (sinon contour vert inutile).
  // Le lecteur d'écran annonce ainsi le nom du parking ; Tab mène ensuite à l'étoile.
  titre.tabIndex = -1;   // -1 = focalisable par le code, mais pas une étape de Tab en plus

  // En-tête de la fiche : nom, étoile favori, bouton × (comme les apps de cartes)
  const entete = document.createElement('div');
  entete.className = 'fiche-entete';
  const fermer = document.createElement('button');
  fermer.type = 'button';
  fermer.className = 'bouton-fermer';
  fermer.textContent = '×';
  fermer.setAttribute('aria-label', 'Fermer la fiche');
  fermer.addEventListener('click', () => document.getElementById('fiche').close());
  entete.append(titre, boutonFavori(p), fermer);

  const elements = [entete];
  if (p.adresse) elements.push(ligneTexte(p.adresse, 'texte-secondaire'));

  const etat = pastille(p);
  if (p.capacite) etat.textContent += ` (sur ${p.capacite})`;
  elements.push(etat);

  // Liste "intitulé : valeur" ; une info inconnue n'est pas affichée plutôt qu'inventée
  const dl = document.createElement('dl');
  dl.className = 'fiche-infos';
  const infos = [
    ['Depuis vous', positionVous ? `${texteDistance(distanceDepuisVous(p))} (à vol d'oiseau)` : null],
    ['Depuis la destination', texteDistance(p.distance)],
    ["Aujourd'hui", texteHoraire(p)],
    ['Horaires semaine', p.horaires_semaine],
    ['Dimanche', p.horaires_dimanche],
    ['À savoir', p.infos],                // seulement ce que les horaires et tarifs ne disent pas (ex : marché)
    ['Places PMR', p.places_pmr !== null ? String(p.places_pmr) : null],
    ['Temps réel', p.places_libres === null ? "Pas de capteur : nombre de places inconnu"
                 : (p.maj_places ? `Mis à jour à ${heure(p.maj_places)}` : 'Oui')],
  ];
  infos.forEach(([intitule, valeur]) => {
    if (!valeur) return;
    const dt = document.createElement('dt');
    dt.textContent = intitule;
    const dd = document.createElement('dd');
    dd.textContent = valeur;
    dl.append(dt, dd);
  });
  elements.push(dl);
  const tarifs = blocTarifs(p);
  if (tarifs) elements.push(tarifs);

  const bouton = document.createElement('button');
  bouton.type = 'button';
  bouton.className = 'bouton-principal';
  bouton.textContent = 'Y aller';
  bouton.addEventListener('click', () => {
    document.getElementById('fiche').close();
    ouvrirChoixGps(p);
  });
  elements.push(bouton);

  // Mini-carte entre l'en-tête et l'adresse, SEULEMENT si on connaît la destination
  let zoneCarte = null;
  if (destination) {
    zoneCarte = document.createElement('div');
    zoneCarte.className = 'mini-carte';
    zoneCarte.setAttribute('aria-hidden', 'true');   // décor : la distance est déjà écrite en texte
    elements.splice(1, 0, zoneCarte);
  }

  contenu.replaceChildren(...elements);
  document.getElementById('fiche').showModal();
  titre.focus();
  // La carte se crée APRÈS l'ouverture : Leaflet a besoin de connaître la taille réelle du bloc
  if (zoneCarte) miniCarte(zoneCarte, p, destination);
}


// --- Bloc « Tarifs » de la fiche : transforme le texte de la base en tableau ---
// Format en base (une ligne par tarif, modifiable dans l'admin) :
//   "1re heure : Gratuit"  -> une ligne du tableau (intitulé à gauche, prix à droite)
//   "# Week-end"           -> un titre de section
//   "Payant lun-sam 9h-19h" (sans « : ») -> une remarque au-dessus du tableau
function blocTarifs(p) {
  if (!p.gratuit && !p.tarifs) return null;          // tarifs inconnus : on n'affiche rien plutôt qu'inventer
  const bloc = document.createElement('section');
  bloc.className = 'tarifs';
  bloc.setAttribute('aria-labelledby', 'tarifs-titre');
  const titre = document.createElement('h3');
  titre.id = 'tarifs-titre';
  titre.className = 'tarifs-titre';
  titre.textContent = 'Tarifs';
  bloc.append(titre);

  if (p.gratuit) {
    bloc.append(badgeGratuit('Parking gratuit'));
    return bloc;
  }

  const tableau = document.createElement('table');
  tableau.className = 'tarifs-tableau';
  const corps = document.createElement('tbody');
  p.tarifs.split('\n').forEach((ligne) => {
    ligne = ligne.trim();
    if (!ligne) return;
    if (ligne.startsWith('#')) {                      // titre de section
      const tr = document.createElement('tr');
      tr.className = 'tarifs-section';
      const th = document.createElement('th');
      th.colSpan = 2;
      th.scope = 'colgroup';
      th.textContent = ligne.slice(1).trim();
      tr.append(th);
      corps.append(tr);
      return;
    }
    const position = ligne.lastIndexOf(' : ');      // le dernier « : » sépare l'intitulé du prix
    if (position === -1) {                            // remarque
      bloc.append(ligneTexte(ligne, 'tarifs-remarque'));
      return;
    }
    const intitule = ligne.slice(0, position);
    const prix = ligne.slice(position + 3);
    const tr = document.createElement('tr');
    const th = document.createElement('th');
    th.scope = 'row';
    th.textContent = intitule;
    const td = document.createElement('td');
    if (prix.toLowerCase() === 'gratuit') td.append(badgeGratuit('Gratuit'));
    else td.textContent = prix;
    tr.append(th, td);
    corps.append(tr);
  });
  tableau.append(corps);
  if (corps.children.length) bloc.append(tableau);
  bloc.append(ligneTexte('Source : parking-angers.fr. Tarifs indicatifs, à vérifier sur place.', 'texte-petit tarifs-source'));
  return bloc;
}

function badgeGratuit(texte) {
  const span = document.createElement('span');
  span.className = 'tarif-gratuit';
  span.textContent = texte;
  return span;
}

// --- Mini-carte de la fiche : destination (épingle) + parking (pastille) + pointillé entre les deux ---
let miniCarteActuelle = null;

function miniCarte(element, p, destination) {
  if (miniCarteActuelle) miniCarteActuelle.remove();   // on détruit l'ancienne (fiche précédente)
  const carte = L.map(element, {
    zoomControl: false,
    dragging: false, touchZoom: false, scrollWheelZoom: false,
    doubleClickZoom: false, boxZoom: false, keyboard: false,
  });
  miniCarteActuelle = carte;
  carte.attributionControl.setPrefix(false);   // garde juste le crédit IGN obligatoire, en petit
  coucheIGN().addTo(carte);

  const dest = [destination.lat, destination.lon];
  const parking = [p.lat, p.lon];

  // Trait pointillé = distance à vol d'oiseau (ce n'est pas le trajet à pied)
  L.polyline([dest, parking], { color: '#4E6B2F', weight: 3, dashArray: '6 8' }).addTo(carte);

  const epingle = document.createElement('span');
  epingle.className = 'epingle-destination';
  L.marker(dest, { icon: L.divIcon({ html: epingle, className: '', iconSize: [30, 42], iconAnchor: [15, 42] }) }).addTo(carte);

  const { etat } = etatPlaces(p);
  const pastilleCarte = document.createElement('span');
  pastilleCarte.className = `marqueur pastille-${etat}`;
  pastilleCarte.textContent = p.places_libres === null ? 'P' : String(p.places_libres);
  L.marker(parking, { icon: L.divIcon({ html: pastilleCarte, className: '', iconSize: null }) }).addTo(carte);

  // Zoom pour voir les deux points ; s'ils sont au même endroit, zoom fixe
  if (p.distance < 30) {
    carte.setView(parking, 17);
  } else {
    // plus de marge en haut : l'épingle dépasse de 42 px au-dessus de son point
    carte.fitBounds([dest, parking], { paddingTopLeft: [36, 54], paddingBottomRight: [36, 24], maxZoom: 17 });
  }
}

// Fond de carte Plan IGN (Géoplateforme), utilisé par la page carte et la mini-carte
function coucheIGN() {
  return L.tileLayer(
    'https://data.geopf.fr/wmts?SERVICE=WMTS&REQUEST=GetTile&VERSION=1.0.0'
    + '&LAYER=GEOGRAPHICALGRIDSYSTEMS.PLANIGNV2&STYLE=normal&FORMAT=image/png'
    + '&TILEMATRIXSET=PM&TILEMATRIX={z}&TILEROW={y}&TILECOL={x}',
    { maxNativeZoom: 19, maxZoom: 20, attribution: 'Plan IGN © IGN / Géoplateforme' }
  );
}

function ligneTexte(texte, classe) {
  const p = document.createElement('p');
  p.className = classe;
  p.textContent = texte;
  return p;
}


// --- Favoris : étoile vide = non, pleine = oui (aria-pressed pour les lecteurs d'écran) ---
// La page doit contenir <meta name="csrf"> et <body data-connecte="0|1">.
function boutonFavori(p) {
  const bouton = document.createElement('button');
  bouton.type = 'button';
  bouton.className = 'etoile';
  majEtoile(bouton, p);
  bouton.addEventListener('click', async () => {
    if (document.body.dataset.connecte !== '1') {
      window.location.href = '/connexion.php';   // il faut un compte pour enregistrer un favori
      return;
    }
    const corps = new FormData();
    corps.append('parking_id', p.id);
    const csrf = document.querySelector('meta[name="csrf"]').content;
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
  bouton.setAttribute('aria-pressed', String(Boolean(p.favori)));
  bouton.setAttribute('aria-label', `${p.nom} dans mes favoris`);
}

// --- Panneaux du bas (<dialog class="feuille">), comme dans une app ---
//  - toucher le fond grisé les ferme ;
//  - glisser vers le bas les ferme (si on tire de plus de 100 px), sinon le panneau revient en place.
// (Le bouton × et la touche Échap restent là pour ceux qui ne peuvent pas glisser : accessibilité.)
document.querySelectorAll('dialog.feuille').forEach((dialog) => {
  dialog.addEventListener('click', (e) => {
    if (e.target === dialog) dialog.close();   // clic sur le fond, pas sur le contenu
  });

  let departY = null;   // position du doigt au début du geste
  let decalage = 0;     // de combien de pixels on a tiré vers le bas

  dialog.addEventListener('touchstart', (e) => {
    // On ne commence le geste que si le contenu du panneau est tout en haut
    // (sinon le doigt sert à faire défiler une longue fiche)
    if (dialog.scrollTop > 0) return;
    departY = e.touches[0].clientY;
    decalage = 0;
    dialog.classList.remove('revient');
  }, { passive: true });

  // passive: false = on a le droit d'empêcher le défilement de la page derrière
  dialog.addEventListener('touchmove', (e) => {
    if (departY === null) return;
    decalage = Math.max(0, e.touches[0].clientY - departY);   // vers le haut : on ne bouge pas
    if (decalage > 0) {
      e.preventDefault();
      dialog.style.transform = `translateY(${decalage}px)`;   // le panneau suit le doigt
    }
  }, { passive: false });

  dialog.addEventListener('touchend', () => {
    if (departY === null) return;
    departY = null;
    dialog.classList.add('revient');            // petite animation de retour
    if (decalage > 100) {
      dialog.close();
    }
    dialog.style.transform = '';
  });
});
