// Page d'accueil : autocomplétion d'adresse + bouton "Autour de moi".
// Dans les deux cas, on finit par aller sur resultats.php avec lat, lon et le nom du lieu.

const champ = document.getElementById('dest');
const listeSuggestions = document.getElementById('suggestions');
const statut = document.getElementById('statut');

function allerAuxResultats(lat, lon, lieu) {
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
    statut.textContent = "La recherche d'adresse ne répond pas. Essayez « Autour de moi ».";
  }
}

function afficherSuggestions(suggestions) {
  if (suggestions.length === 0) {
    fermerSuggestions();
    statut.textContent = 'Aucune adresse trouvée à Angers.';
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
