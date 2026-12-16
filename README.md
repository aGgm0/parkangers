# ParkAngers : squelette du code

## Lancer en local (sur ton PC, avec Docker Desktop)
```bash
cp .env.example .env        # puis change les mots de passe dans .env
docker compose up -d --build
```
Ouvre http://localhost : bouton « Autour de moi ». Si t'es pas à Angers, ça renverra « hors zone ». C'est normal, on ajoutera la recherche par adresse.
Pour tout remettre à zéro (base comprise) : `docker compose down -v`

## À quoi sert chaque fichier

| Fichier | Rôle | Ce qu'il faut savoir expliquer au jury |
|---|---|---|
| `docker-compose.yml` | Lance 3 conteneurs : nginx, PHP, MySQL | Pourquoi MySQL n'a pas de `ports:` (invisible de l'extérieur) |
| `.env.example` → `.env` | Mots de passe et réglages | Pourquoi les secrets ne sont jamais dans le code ni sur GitHub |
| `docker/nginx/default.conf` | Serveur web | Seul `public/` est accessible ; en-têtes de sécurité (CSP, X-Frame-Options) ; gzip + cache = éco |
| `docker/php/Dockerfile` + `php.ini` | Image PHP | Erreurs cachées aux visiteurs, cookies de session protégés |
| `db/init.sql` | Crée les tables | Mot de passe **haché** ; `ON DELETE CASCADE` = suppression de compte propre (RGPD) |
| `src/config.php` | Lit le `.env` | |
| `src/db.php` | Connexion PDO | Requêtes préparées = anti-injection SQL |
| `src/geo.php` | Distance Haversine | Pourquoi pas Pythagore (la Terre est ronde) |
| `src/opendata.php` | Places en temps réel + cache 5 min | Éco (1 appel / 5 min au lieu d'1 par visiteur) + résilience si l'API tombe |
| `public/api/parkings.php` | API interne JSON | Validation des entrées, tri par distance, `null` = pas de capteur (jamais de faux chiffre) |
| `public/manifest.webmanifest` + `metaApp()` (src/config.php) | Rend le site installable sur l'écran d'accueil (PWA) | Nom, icône, couleurs, `display: standalone` = plein écran sans barre du navigateur. Pas de service worker (pas de mode hors-ligne) : piste d'amélioration |
| `public/assets/js/fond-accueil.js` | Fond de l'accueil : vraie carte (Plan IGN) décolorée en CSS, centrée sur vous | Demande la position à l'arrivée (choix d'Alexandre) ; si refus, centre-ville. Position jamais envoyée au serveur. Coût éco : ~12 tuiles au chargement (mises en cache 7 j par le navigateur) |
| `public/api/adresse.php` | Autocomplétion : lieux (Photon/OSM) + adresses (IGN) via notre serveur | L'IP du visiteur n'est pas envoyée aux tiers (RGPD) ; filtre zone Angers ; pourquoi pas Google Places (payant, RGPD) |
| `public/index.php` + `assets/js/accueil.js` | Accueil : recherche + « Autour de moi » | *Debounce* 300 ms (éco) ; combobox ARIA ; `textContent` = anti-XSS |
| `public/resultats.php` + `assets/js/resultats.js` | Liste des parkings, filtres, choix du GPS | Pastilles couleur + symbole + mot ; `<dialog>` natif accessible ; liens Waze/Maps/Plans sans API |
| `public/carte.php` + `assets/js/carte.js` | Carte : appui long / clic droit = destination, pastilles des parkings | Leaflet auto-hébergé (pas de CDN) ; bouton « Chercher au centre » pour qui ne peut pas faire d'appui long ; la liste reste le mode accessible |
| `public/assets/js/commun.js` | Fonctions partagées liste/carte | Pas de copier-coller : une seule fonction pour les pastilles et le GPS |
| `public/assets/vendor/leaflet/` | Leaflet 1.9.4 (licence BSD-2) | Bibliothèque tierce : à citer dans les sources |
| `public/assets/css/style.css` | Toute la charte (variables de la maquette) | Aucun style inline (bloqué par la CSP) ; contrastes ≥ 4,5:1 ; zones tactiles ≥ 44 px |

| `src/auth.php` | Session, CSRF, connexion, rôles, anti brute force | `password_hash`/`password_verify` ; `session_regenerate_id` ; jeton CSRF + `hash_equals` ; 5 échecs / 15 min par IP |
| `src/gabarit.php` | Haut/bas de page communs | `e()` = `htmlspecialchars` partout = anti-XSS |
| `public/connexion.php` | Connexion + inscription | Même message d'erreur si l'e-mail existe ou non ; règles du mot de passe ; consentement |
| `public/compte.php` + `compte-export.php` | Favoris, export JSON, suppression, déconnexion | Droits RGPD (accès, portabilité, effacement) ; mot de passe redemandé avant suppression |
| `public/api/favori.php` | Ajoute/retire un favori (étoile) | POST + jeton CSRF en en-tête ; 401 si pas connecté |
| `public/admin/*.php` | Tableau de bord, parkings, fermetures | `exigerAdmin()` en 1re ligne ; validation de chaque champ |
| `public/legal.php` | Mentions, confidentialité, accessibilité | Remplir les [CROCHETS] |
| `scripts/creer-admin.php` | Donne le rôle admin (ligne de commande) | Aucun moyen de devenir admin depuis le site |
| `scripts/generer-parkings-sql.php` → `db/02-parkings.sql` | Import : 18 parkings officiels (`db/angers-stationnement.csv`, data.angers.fr) + Château et 21 parkings nommés (OSM) + 20 parkings OSM sans nom (silos, souterrains, payants en surface) nommés via le géocodage inverse IGN + horaires de parking-angers.fr | 19/19 parkings temps réel reliés ; doublons écartés à moins de 80 m ; à lancer dans Docker : `docker compose run --rm -v "$PWD":/app -w /app php php scripts/generer-parkings-sql.php` |
| `scripts/purge-rgpd.php` | Applique les durées de conservation | À lancer chaque nuit (cron) |

## Commandes utiles
```bash
docker compose exec php php scripts/creer-admin.php ton@email.fr   # après t'être inscrit sur le site
docker compose exec php php scripts/purge-rgpd.php
```

## Reste à faire
- [x] Adapter `src/opendata.php` au vrai format du JSON
- [x] Importer les vrais parkings : 40, dont les 19 en temps réel, avec horaires (y compris dimanche)
- [ ] Jours fériés non gérés (à citer en amélioration)
- [x] Recherche par adresse + autocomplétion
- [x] Accueil, résultats, choix GPS
- [x] Onglet Carte (Leaflet) avec appui long
- [ ] Fiche parking détaillée (coupé : les infos sont dans la carte/bulle)
- [ ] En production : utiliser un fournisseur de tuiles (la politique d'OSM interdit un usage intensif de ses serveurs)
- [x] Polices en woff2 allégées (Latin seulement ; Roundex réduit aux lettres de « ParkAngers »)
- [x] Comptes : inscription, connexion (+ limite de tentatives), favoris, export, suppression
- [x] Admin : parkings, fermetures exceptionnelles
- [x] Pages légales
- [ ] Modifier e-mail / mot de passe (coupé faute de temps : à citer en amélioration)
- [x] PWA : manifeste + icônes (fait) ; [ ] service worker pour le hors-ligne (bonus)
- [ ] HTTPS + `session.cookie_secure` (étape déploiement). ⚠ Sans HTTPS, « Autour de moi » ne marche que sur localhost : les navigateurs bloquent la géolocalisation en HTTP.
