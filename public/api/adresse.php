<?php
// API interne : GET /api/adresse.php?q=chateau
// Autocomplétion d'adresse via l'API Géoplateforme de l'IGN (ex "API Adresse", gratuite, sans clé).
//
// Pourquoi passer par NOTRE serveur au lieu d'appeler l'IGN depuis le navigateur ?
//  - RGPD : l'adresse IP du visiteur n'est pas envoyée à un service tiers, seulement celle du serveur.
//  - Sécurité : la CSP du site n'autorise le navigateur à parler qu'à notre propre domaine.

require_once __DIR__ . '/../../src/geo.php';

header('Content-Type: application/json; charset=utf-8');

$q = trim((string) filter_input(INPUT_GET, 'q'));
if (mb_strlen($q) < 3 || mb_strlen($q) > 100) {
    echo json_encode([]);   // trop court ou trop long : pas d'appel inutile (éco)
    exit;
}

// lat/lon = centre d'Angers : l'IGN classe en premier les adresses proches
$url = 'https://data.geopf.fr/geocodage/search/?' . http_build_query([
    'q'     => $q,
    'limit' => 8,
    'lat'   => 47.4712,
    'lon'   => -0.5518,
]);

$contexte = stream_context_create(['http' => ['timeout' => 4]]);
$brut = @file_get_contents($url, false, $contexte);
$json = $brut ? json_decode($brut, true) : null;

if (!isset($json['features'])) {
    http_response_code(502);
    echo json_encode(['erreur' => 'Service d\'adresses indisponible.']);
    exit;
}

$suggestions = [];
foreach ($json['features'] as $f) {
    [$lon, $lat] = $f['geometry']['coordinates'];   // attention : GeoJSON = [longitude, latitude]
    if (!estDansZoneAngers($lat, $lon)) {
        continue;                                    // on ne garde que l'agglo d'Angers
    }
    $suggestions[] = [
        'nom'   => $f['properties']['name'] ?? $f['properties']['label'],
        'detail'=> trim(($f['properties']['postcode'] ?? '') . ' ' . ($f['properties']['city'] ?? '')),
        'lat'   => $lat,
        'lon'   => $lon,
    ];
}

echo json_encode(array_slice($suggestions, 0, 5));
