<?php require_once __DIR__ . '/../src/auth.php'; ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php metaApp(); ?>
    <title>Parkings proches : ParkAngers</title>
    <!-- Leaflet (hébergé chez nous) pour la mini-carte de la fiche -->
    <link rel="stylesheet" href="<?= asset('/assets/vendor/leaflet/leaflet.css') ?>">
    <link rel="stylesheet" href="<?= asset('/assets/css/style.css') ?>">
    <!-- Jeton CSRF lu par le JS pour les favoris -->
    <?php if (utilisateur()): ?><meta name="csrf" content="<?= e(jetonCsrf()) ?>"><?php endif; /* jeton seulement si connecté (favoris) : pas de session pour un visiteur */ ?>
</head>
<body data-connecte="<?= utilisateur() ? '1' : '0' ?>">
    <header class="entete-resultats">
        <div class="ligne">
            <a href="/" class="bouton-icone" aria-label="Retour à la recherche">
                <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M15 5l-7 7 7 7"/></svg>
            </a>
            <div>
                <div class="texte-petit">Parkings proches de</div>
                <h1 id="lieu" class="titre-parking">…</h1>
            </div>
        </div>
        <nav class="onglets-resultats" aria-label="Affichage">
            <a href="#" class="onglet-res" aria-current="page">Liste</a>
            <a href="#" id="onglet-carte" class="onglet-res">Carte</a>
        </nav>
    </header>

    <div class="filtres" role="group" aria-label="Filtres">
        <!-- aria-pressed : le lecteur d'écran annonce "activé / désactivé" -->
        <button type="button" class="puce" data-filtre="ouvert" aria-pressed="false">Ouvert maintenant</button>
        <button type="button" class="puce" data-filtre="pmr" aria-pressed="false">Place PMR</button>
        <button type="button" class="puce" data-filtre="tempsreel" aria-pressed="false">Temps réel</button>
    </div>

    <p id="statut" class="texte-petit marge" role="status" aria-live="polite">Chargement…</p>

    <ul id="liste" class="liste-parkings"></ul>

    <!-- Choix du GPS : <dialog> natif = gestion du focus et touche Échap déjà accessibles -->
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
    <script src="<?= asset('/assets/js/resultats.js') ?>"></script>
</body>
</html>
