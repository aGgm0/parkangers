<?php
// Applique les durées de conservation du registre RGPD. À lancer chaque nuit (cron, voir doc de déploiement) :
//   docker compose exec -T php php scripts/purge-rgpd.php

if (PHP_SAPI !== 'cli') {
    exit('Ligne de commande uniquement.');
}
require_once __DIR__ . '/../src/db.php';

// Journaux de connexion : 6 mois
$logs = db()->exec('DELETE FROM login_logs WHERE created_at < NOW() - INTERVAL 6 MONTH');

// Comptes utilisateurs inactifs depuis 2 ans (jamais les admins)
$comptes = db()->exec("DELETE FROM users WHERE role = 'user'
                       AND COALESCE(last_login_at, created_at) < NOW() - INTERVAL 2 YEAR");

// Fermetures exceptionnelles terminées depuis plus d'un mois
$fermetures = db()->exec('DELETE FROM fermetures WHERE fin < NOW() - INTERVAL 1 MONTH');

echo date('c') . " purge : $logs logs, $comptes comptes, $fermetures fermetures supprimés\n";
