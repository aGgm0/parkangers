<?php
// Donne le rôle admin à un compte existant. À lancer sur le serveur uniquement :
//   docker compose exec php php scripts/creer-admin.php ton@email.fr
// Il n'y a volontairement AUCUN bouton sur le site pour devenir admin.

if (PHP_SAPI !== 'cli') {
    exit('Ligne de commande uniquement.');
}
require_once __DIR__ . '/../src/db.php';

$email = $argv[1] ?? '';
$req = db()->prepare("UPDATE users SET role = 'admin' WHERE email = ?");
$req->execute([$email]);

echo $req->rowCount() ? "OK : $email est maintenant admin.\n" : "Aucun compte avec cet e-mail. Inscris-toi d'abord sur le site.\n";
