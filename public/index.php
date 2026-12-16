<?php require_once __DIR__ . '/../src/config.php'; ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php metaApp(); ?>
    <meta name="description" content="Trouvez une place de parking libre près de votre destination à Angers.">
    <title>ParkAngers : trouver une place à Angers</title>
    <link rel="stylesheet" href="<?= asset('/assets/vendor/leaflet/leaflet.css') ?>">
    <link rel="stylesheet" href="<?= asset('/assets/css/style.css') ?>">
</head>
<body class="page-accueil">
    <!-- Fond : vraie carte autour de vous, décolorée aux couleurs de ParkAngers. Décorative : cachée aux lecteurs d'écran -->
    <div id="fond-carte" class="fond-carte" aria-hidden="true"></div>
    <div class="fond-voile" aria-hidden="true"></div>
    <header class="entete">
        <a href="/" class="logo">
            <img src="/assets/img/logo.svg" alt="" width="54" height="54">
            <span>ParkAngers</span>
        </a>
        <a href="/connexion.php" class="bouton-rond" aria-label="Connexion / Mon compte">
            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
        </a>
    </header>

    <main class="accueil">
        <div class="accueil-titre">
            <label for="dest" class="titre-xl">Où allez-vous ?</label>
        </div>

        <div class="recherche">
            <div class="champ-recherche">
                <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#4B5563" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                <!-- Attributs ARIA "combobox" : le lecteur d'écran annonce qu'il y a des suggestions -->
                <input id="dest" type="text" autocomplete="off" placeholder="Ex : Ralliement, un bar, un ciné…"
                       role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="suggestions">
            </div>
            <ul id="suggestions" class="suggestions" aria-label="Suggestions de lieux et d'adresses" hidden></ul>
            <p id="statut" class="texte-secondaire" role="status" aria-live="polite"></p>
        </div>

        <!-- Recherches récentes : gardées uniquement sur le téléphone (localStorage), jamais envoyées au serveur -->
        <section id="recents" class="recents" aria-labelledby="titre-recents" hidden>
            <div class="recents-titre">
                <h2 id="titre-recents">Récents</h2>
                <button type="button" id="effacer-recents">Effacer</button>
            </div>
            <ul id="liste-recents"></ul>
        </section>
    </main>

    <footer class="accueil-bas">
        <p class="note-securite">
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v.01M11 12h1v5h1"/></svg>
            À consulter avant de partir ou par un passager.
        </p>
        <button type="button" id="autour" class="bouton-principal">
            <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
            Autour de moi
        </button>
        <a href="/carte.php" class="bouton-secondaire">Choisir sur la carte</a>
        <p class="credit-carte">Fond de carte : Plan IGN © IGN / Géoplateforme</p>
    </footer>

    <script src="<?= asset('/assets/vendor/leaflet/leaflet.js') ?>"></script>
    <script src="<?= asset('/assets/js/accueil.js') ?>"></script>
    <script src="<?= asset('/assets/js/fond-accueil.js') ?>"></script>
</body>
</html>
