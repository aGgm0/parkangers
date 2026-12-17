<?php
// Lit la configuration depuis les variables d'environnement (fichier .env chargé par Docker).
// Avantage : aucun mot de passe écrit dans le code.

function config(string $cle, ?string $defaut = null): ?string
{
    $valeur = getenv($cle);
    return $valeur === false ? $defaut : $valeur;
}

// Ajoute la date de modification du fichier à son URL : /assets/css/style.css?v=1734256800
// Le navigateur garde CSS/JS en cache 7 jours (éco : moins de téléchargements),
// mais dès qu'on modifie un fichier, l'URL change et il retélécharge la nouvelle version.
function asset(string $chemin): string
{
    $fichier = __DIR__ . '/../public' . $chemin;
    return $chemin . (is_file($fichier) ? '?v=' . filemtime($fichier) : '');
}

// Balises du <head> qui font que le site se comporte comme une appli sur téléphone (PWA) :
// manifeste (nom, icône, plein écran), couleur de la barre du navigateur, icône iPhone.
function metaApp(): void
{ ?>
    <meta name="description" content="Trouvez une place de parking libre près de votre destination à Angers : places en temps réel, horaires, tarifs et itinéraire.">
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#FBFAF8">
    <link rel="apple-touch-icon" href="/assets/img/icone-180.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="ParkAngers">
<?php }

