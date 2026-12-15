<?php
// API interne : POST /api/favori.php  (parking_id=12)
// Ajoute ou retire un favori. Appelée par l'étoile des résultats.

require_once __DIR__ . '/../../src/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['erreur' => 'Méthode non autorisée.']));
}
verifierCsrf();   // le jeton arrive dans l'en-tête X-CSRF-Token

$user = utilisateur();
if (!$user) {
    http_response_code(401);
    exit(json_encode(['erreur' => 'Connectez-vous pour enregistrer des favoris.']));
}

$parkingId = filter_input(INPUT_POST, 'parking_id', FILTER_VALIDATE_INT);
if (!$parkingId) {
    http_response_code(400);
    exit(json_encode(['erreur' => 'Parking invalide.']));
}

$suppr = db()->prepare('DELETE FROM favoris WHERE user_id = ? AND parking_id = ?');
$suppr->execute([$user['id'], $parkingId]);

if ($suppr->rowCount() > 0) {
    echo json_encode(['favori' => false]);   // il existait : on vient de le retirer
} else {
    db()->prepare('INSERT INTO favoris (user_id, parking_id) VALUES (?, ?)')->execute([$user['id'], $parkingId]);
    echo json_encode(['favori' => true]);
}
