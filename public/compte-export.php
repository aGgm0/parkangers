<?php
// Droit d'accès et de portabilité (RGPD art. 15 et 20) : l'utilisateur télécharge TOUTES ses données en JSON.

require_once __DIR__ . '/../src/auth.php';

$user = exigerConnexion();

$req = db()->prepare('SELECT email, role, created_at, last_login_at FROM users WHERE id = ?');
$req->execute([$user['id']]);
$compte = $req->fetch();

$req = db()->prepare('SELECT p.nom FROM favoris f JOIN parkings p ON p.id = f.parking_id WHERE f.user_id = ?');
$req->execute([$user['id']]);

$export = [
    'export_genere_le' => date('c'),
    'compte'           => $compte,          // pas de mot de passe : on ne l'a pas (seulement son hash)
    'favoris'          => $req->fetchAll(PDO::FETCH_COLUMN),
];

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="mes-donnees-parkangers.json"');
echo json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
