// Page d'accueil : autocomplétion (lieux + adresses) + bouton "Autour de moi".
// Dans les deux cas, on finit par aller sur resultats.php avec lat, lon et le nom du lieu.

const champ = document.getElementById('dest');
const listeSuggestions = document.getElementById('suggestions');
const statut = document.getElementById('statut');

function allerAuxResultats(lat, lon, lieu) {
  if (lieu !== 'votre position') ajouterRecent({ lat, lon, lieu });
  const params = new URLSearchParams({ lat, lon, lieu });
  window.location.href = `/resultats.php?${params}`;
}

// --- Autocomplétion ---
// "Debounce" : on attend 300 ms après la dernière touche avant d'appeler l'API.
// Sinon "chateau" = 7 requêtes au lieu d'une (éco + on ne surcharge pas l'IGN).
let minuteur = null;
champ.addEventListener('input', () => {
  clearTimeout(minuteur);
  minuteur = setTimeout(chercherAdresses, 300);
});

async function chercherAdresses() {
  const q = champ.value.trim();
  if (q.length < 3) {
    fermerSuggestions();
    return;
  }
  try {
    const reponse = await fetch(`/api/adresse.php?q=${encodeURIComponent(q)}`);
    const suggestions = await reponse.json();
    if (!reponse.ok) throw new Error(suggestions.erreur);
    afficherSuggestions(suggestions);
  } catch (e) {
    statut.textContent = "La recherche ne répond pas. Essayez « Autour de moi ».";
  }
}

function afficherSuggestions(suggestions) {
  if (suggestions.length === 0) {
    fermerSuggestions();
    statut.textContent = 'Aucun lieu ni adresse trouvé à Angers.';
    return;
  }
  statut.textContent = `${suggestions.length} suggestion(s).`;
  // textContent partout : le texte venant de l'API ne peut pas injecter de HTML (anti-XSS)
  listeSuggestions.replaceChildren(...suggestions.map((s) => {
    const li = document.createElement('li');
    const bouton = document.createElement('button');
    bouton.type = 'button';
    bouton.className = 'suggestion';
    const nom = document.createElement('strong');
    nom.textContent = s.nom;
    const detail = document.createElement('span');
    detail.textContent = s.detail;
    bouton.append(nom, detail);
    bouton.addEventListener('click', () => allerAuxResultats(s.lat, s.lon, s.nom));
    li.append(bouton);
    return li;
  }));
  listeSuggestions.hidden = false;
  champ.setAttribute('aria-expanded', 'true');
}

function fermerSuggestions() {
  listeSuggestions.hidden = true;
  champ.setAttribute('aria-expanded', 'false');
}

// --- Clavier : flèches dans les suggestions ---
// Tab marche déjà (ce sont de vrais <button>). Les flèches, c'est ce qu'attend un utilisateur
// clavier ou lecteur d'écran sur un champ "combobox". Entrée prend la 1re suggestion, Échap ferme la liste.
function boutonsSuggestions() {
  return [...listeSuggestions.querySelectorAll('button')];
}

champ.addEventListener('keydown', (e) => {
  if (e.key === 'ArrowDown' && !listeSuggestions.hidden) {
    e.preventDefault();               // sinon la page défile
    boutonsSuggestions()[0]?.focus();
  } else if (e.key === 'Enter' && !listeSuggestions.hidden) {
    // Entrée dans le champ = on prend la 1re suggestion (comme sur un moteur de recherche)
    e.preventDefault();
    boutonsSuggestions()[0]?.click();
  } else if (e.key === 'Escape') {
    fermerSuggestions();
  }
});

listeSuggestions.addEventListener('keydown', (e) => {
  const boutons = boutonsSuggestions();
  const i = boutons.indexOf(document.activeElement);
  if (e.key === 'ArrowDown') {
    e.preventDefault();
    boutons[Math.min(i + 1, boutons.length - 1)].focus();
  } else if (e.key === 'ArrowUp') {
    e.preventDefault();
    if (i <= 0) champ.focus(); else boutons[i - 1].focus();
  } else if (e.key === 'Escape') {
    fermerSuggestions();
    champ.focus();
  }
});

// --- Autour de moi ---
document.getElementById('autour').addEventListener('click', () => {
  if (!navigator.geolocation) {
    statut.textContent = 'Votre navigateur ne permet pas la géolocalisation. Tapez une adresse.';
    return;
  }
  statut.textContent = 'Recherche de votre position…';
  navigator.geolocation.getCurrentPosition(
    (pos) => allerAuxResultats(pos.coords.latitude.toFixed(5), pos.coords.longitude.toFixed(5), 'votre position'),
    () => { statut.textContent = 'Position refusée ou indisponible. Tapez plutôt une adresse.'; },
    { timeout: 10000 }
  );
});


// --- Recherches récentes (comme dans les apps de GPS) ---
// Stockées dans le localStorage : elles restent sur le téléphone, le serveur ne les voit jamais (RGPD).
// Ce n'est pas un cookie : rien n'est envoyé avec les requêtes.
const CLE_RECENTS = 'parkangers-recents';

function lireRecents() {
  try {
    return JSON.parse(localStorage.getItem(CLE_RECENTS)) || [];
  } catch (e) {
    return [];   // donnée abîmée ou localStorage bloqué : on fait comme s'il n'y avait rien
  }
}

function ajouterRecent(r) {
  // On retire le doublon éventuel, on met le nouveau en premier, on en garde 4 max
  const recents = [r, ...lireRecents().filter((x) => x.lieu !== r.lieu)].slice(0, 4);
  try { localStorage.setItem(CLE_RECENTS, JSON.stringify(recents)); } catch (e) { /* navigation privée */ }
}

function afficherRecents() {
  const recents = lireRecents();
  const section = document.getElementById('recents');
  section.hidden = recents.length === 0;
  document.getElementById('liste-recents').replaceChildren(...recents.map((r) => {
    const li = document.createElement('li');
    const bouton = document.createElement('button');
    bouton.type = 'button';
    bouton.textContent = r.lieu;               // textContent : anti-XSS
    bouton.addEventListener('click', () => allerAuxResultats(r.lat, r.lon, r.lieu));
    li.append(bouton);
    return li;
  }));
}

document.getElementById('effacer-recents').addEventListener('click', () => {
  localStorage.removeItem(CLE_RECENTS);
  afficherRecents();
  champ.focus();
});

afficherRecents();
