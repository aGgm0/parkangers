<?php require_once __DIR__ . '/../src/auth.php'; ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php metaApp(); ?>
    <title>Carte des parkings : ParkAngers</title>
    <!-- Leaflet est hébergé chez nous (pas de CDN) : aucune requête vers un tiers, CSP stricte possible -->
    <link rel="stylesheet" href="<?= asset('/assets/vendor/leaflet/leaflet.css') ?>">
    <link rel="stylesheet" href="<?= asset('/assets/css/style.css') ?>">
    <!-- Jeton CSRF lu par le JS pour les favoris (étoile dans la fiche) -->
    <?php if (utilisateur()): ?><meta name="csrf" content="<?= e(jetonCsrf()) ?>"><?php endif; /* jeton seulement si connecté (favoris) : pas de session pour un visiteur */ ?>
</head>
<body class="page-carte" data-connecte="<?= utilisateur() ? '1' : '0' ?>">
    <header class="entete-resultats">
        <div class="ligne">
            <a href="/" class="bouton-icone" aria-label="Retour à la recherche">
                <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M15 5l-7 7 7 7"/></svg>
            </a>
            <div>
                <div class="texte-petit">Carte des parkings</div>
                <h1 id="lieu" class="titre-parking">Choisissez votre destination</h1>
            </div>
        </div>
        <nav class="onglets-resultats" aria-label="Affichage">
            <a href="#" id="onglet-liste" class="onglet-res">Liste</a>
            <a href="#" class="onglet-res" aria-current="page">Carte</a>
        </nav>
    </header>

    <!-- La carte n'est pas utilisable au lecteur d'écran : la liste reste le mode principal -->
    <div class="zone-carte">
        <p id="statut" class="aide-carte" role="status" aria-live="polite">
            Appui long sur la carte là où vous allez (clic droit sur ordinateur).
        </p>
        <div id="carte" class="carte-leaflet" role="region" aria-label="Carte interactive des parkings. Utilisez plutôt la liste ou la recherche d'adresse si vous naviguez au clavier."></div>
    </div>

    <button type="button" id="ici" class="bouton-principal bouton-flottant">Chercher au centre de la carte</button>

    <!-- Fiche détaillée d'un parking -->
    <dialog id="fiche" class="feuille" aria-labelledby="fiche-nom">
        <div class="poignee" aria-hidden="true"></div>
        <div id="fiche-contenu" class="fiche"></div>
    </dialog>

    <dialog id="choix-gps" class="feuille" aria-labelledby="titre-gps">
        <div class="poignee" aria-hidden="true"></div>
        <h2 id="titre-gps" class="titre-section">Ouvrir l'itinéraire avec</h2>
        <p class="texte-petit">Vous quittez ParkAngers pour une application externe.</p>
        <a id="gps-waze" class="bouton-secondaire" rel="noopener">Waze</a>
        <a id="gps-google" class="bouton-secondaire" rel="noopener">Google Maps</a>
        <a id="gps-apple" class="bouton-secondaire" rel="noopener">Plans (iPhone)</a>
        <form method="dialog"><button class="bouton-lien">Annuler</button></form>
    </dialog>

    <script src="<?= asset('/assets/vendor/leaflet/leaflet.js') ?>"></script>
    <script src="<?= asset('/assets/js/commun.js') ?>"></script>
    <script src="<?= asset('/assets/js/carte.js') ?>"></script>
</body>
</html>
