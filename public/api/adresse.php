<?php
// API interne : GET /api/adresse.php?q=loft
// Autocomplétion : on cherche à la fois
//   1. des LIEUX (bars, restos, magasins, cinémas…) via Photon (Komoot), basé sur OpenStreetMap ;
//   2. des ADRESSES via la Géoplateforme de l'IGN (ex "API Adresse").
// Les deux sont gratuits et sans clé.
//
// Pourquoi passer par NOTRE serveur au lieu d'appeler ces services depuis le navigateur ?
//  - RGPD : l'adresse IP du visiteur n'est pas envoyée aux services tiers, seulement celle du serveur.
//  - Sécurité : la CSP du site n'autorise le navigateur à parler qu'à notre propre domaine.
//
// Pourquoi pas Google Places ? Payant au-delà d'un quota, carte bancaire obligatoire,
// les recherches partent chez Google (RGPD) et leurs conditions imposent d'afficher
// les résultats sur une carte Google. Limite assumée : OSM connaît moins de commerces que Google.

require_once __DIR__ . '/../../src/geo.php';

header('Content-Type: application/json; charset=utf-8');

$q = trim((string) filter_input(INPUT_GET, 'q'));
if (mb_strlen($q) < 3 || mb_strlen($q) > 100) {
    echo json_encode([]);   // trop court ou trop long : pas d'appel inutile (éco)
    exit;
}

// Petite fonction : appelle une URL et renvoie le JSON décodé, ou null si le service ne répond pas.
function appelerJson(string $url): ?array
{
    $contexte = stream_context_create(['http' => [
        'timeout'    => 3,
        'user_agent' => 'ParkAngers/1.0 (projet etudiant)',   // Photon demande d'identifier l'appli
    ]]);
    $brut = @file_get_contents($url, false, $contexte);
    $json = $brut ? json_decode($brut, true) : null;
    return isset($json['features']) ? $json : null;
}

// Traduction de quelques types OSM en français, pour l'afficher sous le nom du lieu
const TYPES_LIEUX = [
    'bar' => 'Bar', 'pub' => 'Bar', 'nightclub' => 'Boîte de nuit', 'cafe' => 'Café',
    'restaurant' => 'Restaurant', 'fast_food' => 'Restauration rapide',
    'cinema' => 'Cinéma', 'theatre' => 'Théâtre', 'museum' => 'Musée', 'castle' => 'Château',
    'hotel' => 'Hôtel', 'supermarket' => 'Supermarché', 'pharmacy' => 'Pharmacie',
    'hospital' => 'Hôpital', 'clinic' => 'Clinique', 'school' => 'École',
    'university' => 'Université', 'college' => 'Lycée', 'library' => 'Bibliothèque',
    'townhall' => 'Mairie', 'stadium' => 'Stade', 'sports_centre' => 'Salle de sport',
    'station' => 'Gare', 'park' => 'Parc', 'mall' => 'Centre commercial',
];

$suggestions = [];

// --- 1. Lieux (Photon) ---
// bbox = rectangle autour de l'agglo d'Angers : on ne reçoit que des lieux du coin.
$lieux = appelerJson('https://photon.komoot.io/api/?' . http_build_query([
    'q'     => $q,
    'limit' => 6,
    'lat'   => 47.4712,
    'lon'   => -0.5518,
    'bbox'  => '-0.80,47.30,-0.30,47.65',
]));
foreach ($lieux['features'] ?? [] as $f) {
    $p = $f['properties'];
    // On ne garde que les vrais lieux : les rues, villes, quartiers… sont mieux gérés par l'IGN
    if (in_array($p['osm_key'] ?? '', ['place', 'highway', 'boundary'], true) || empty($p['name'])) {
        continue;
    }
    [$lon, $lat] = $f['geometry']['coordinates'];   // attention : GeoJSON = [longitude, latitude]
    if (!estDansZoneAngers($lat, $lon)) {
        continue;
    }
    $type = TYPES_LIEUX[$p['osm_value'] ?? ''] ?? 'Lieu';
    $rue  = trim(($p['housenumber'] ?? '') . ' ' . ($p['street'] ?? ''));
    $suggestions[] = [
        'nom'    => $p['name'],
        'detail' => implode(' · ', array_filter([$type, $rue, $p['city'] ?? ''])),
        'lat'    => $lat,
        'lon'    => $lon,
    ];
    if (count($suggestions) === 3) {
        break;                                       // 3 lieux max, on laisse de la place aux adresses
    }
}

// --- 2. Adresses (IGN) ---
// lat/lon = centre d'Angers : l'IGN classe en premier les adresses proches
$adresses = appelerJson('https://data.geopf.fr/geocodage/search/?' . http_build_query([
    'q'     => $q,
    'limit' => 8,
    'lat'   => 47.4712,
    'lon'   => -0.5518,
]));
foreach ($adresses['features'] ?? [] as $f) {
    [$lon, $lat] = $f['geometry']['coordinates'];
    if (!estDansZoneAngers($lat, $lon)) {
        continue;                                    // on ne garde que l'agglo d'Angers
    }
    $suggestions[] = [
        'nom'    => $f['properties']['name'] ?? $f['properties']['label'],
        'detail' => trim(($f['properties']['postcode'] ?? '') . ' ' . ($f['properties']['city'] ?? '')),
        'lat'    => $lat,
        'lon'    => $lon,
    ];
}

// Les deux services sont en panne : on le dit au navigateur (il affichera un message)
if ($lieux === null && $adresses === null) {
    http_response_code(502);
    echo json_encode(['erreur' => 'Service de recherche indisponible.']);
    exit;
}

echo json_encode(array_slice($suggestions, 0, 6));
