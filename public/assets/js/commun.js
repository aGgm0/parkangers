// Fonctions partagées par les pages résultats et carte.

function texteHoraire(p) {
  if (p.fermeture_exceptionnelle) return `Fermé : ${p.fermeture_exceptionnelle}`;
  if (p.ouvert_24h) return 'Ouvert 24h/24';
  if (p.ouvert === null) return 'Horaires non renseignés';
  if (p.ouvert) return `Ouvert jusqu'à ${p.fermeture.replace(':', 'h')}`;
  return p.ouverture ? `Fermé (ouvre à ${p.ouverture.replace(':', 'h')})` : 'Fermé';
}

function texteDistance(m) {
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

