<?php
// Haut et bas de page communs aux pages simples (connexion, compte, légal, admin).
// Évite de copier-coller le même HTML partout.

function debutPage(string $titre, string $retour = '/', bool $large = false): void
{ ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php metaApp(); ?>
    <title><?= e($titre) ?> : ParkAngers</title>
    <link rel="stylesheet" href="<?= asset('/assets/css/style.css') ?>">
</head>
<body class="page-simple<?= $large ? ' page-large' : '' ?>">
    <header class="entete-simple">
        <a href="<?= e($retour) ?>" class="bouton-icone" aria-label="Retour">
            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M15 5l-7 7 7 7"/></svg>
        </a>
        <h1 class="titre-section"><?= e($titre) ?></h1>
    </header>
    <main class="contenu">
<?php }

function finPage(): void
{ ?>
    </main>
    <footer class="pied">
        <a href="/legal.php">Mentions légales</a> · <a href="/legal.php#confidentialite">Confidentialité</a> · <a href="/legal.php#accessibilite">Accessibilité</a>
    </footer>
</body>
</html>
<?php }

// Message d'erreur ou de succès, annoncé aux lecteurs d'écran
function message(?string $texte, string $type = 'erreur'): void
{
    if ($texte) {
        echo '<p class="message message-' . e($type) . '" role="alert">' . e($texte) . '</p>';
    }
}
