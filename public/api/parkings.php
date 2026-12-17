<?php
// API interne : GET /api/parkings.php?lat=47.47&lon=-0.55&rayon=1000
// Renvoie en JSON les parkings proches, triés du plus près au plus loin.
// C'est le JavaScript de la page d'accueil qui l'appelle.

require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/geo.php';
require_once __DIR__ . '/../../src/opendata.php';

header('Content-Type: application/json; charset=utf-8');

// 1. Valider les paramètres (ne jamais faire confiance à ce qui vient du navigateur)
$lat   = filter_input(INPUT_GET, 'lat', FILTER_VALIDATE_FLOAT);
$lon   = filter_input(INPUT_GET, 'lon', FILTER_VALIDATE_FLOAT);
$rayon = filter_input(INPUT_GET, 'rayon', FILTER_VALIDATE_INT, [
    'options' => ['default' => 1000, 'min_range' => 100, 'max_range' => 5000],
]);

if ($lat === false || $lat === null || $lon === false || $lon === null || !estDansZoneAngers($lat, $lon)) {
    http_response_code(400);
    echo json_encode(['erreur' => 'Position invalide ou hors de la zone d\'Angers.']);
    exit;
}
if ($rayon === false) {
    $rayon = 1000;
}

// Transforme "06:00:00" + "00:30:00" en "6h00 – 0h30" (pour la fiche détaillée)
function plage(?string $debut, ?string $fin): ?string
{
    if (!$debut || !$fin) return null;
    $h = fn($t) => (int) substr($t, 0, 2) . 'h' . substr($t, 3, 2);
    return $h($debut) . ' – ' . $h($fin);
}

// 2. Récupérer les parkings + une éventuelle fermeture exceptionnelle EN COURS
$sql = 'SELECT p.*, f.motif AS fermeture_motif, f.fin AS fermeture_fin
        FROM parkings p
        LEFT JOIN fermetures f ON f.parking_id = p.id AND NOW() BETWEEN f.debut AND f.fin';
$parkings = db()->query($sql)->fetchAll();   // pas de donnée utilisateur dans cette requête => pas besoin de prepare

// 3. Places en temps réel (depuis le cache)
$dispo = disponibilites();

// Favoris de l'utilisateur connecté (liste d'id), vide s'il n'est pas connecté
$mesFavoris = [];
if ($user = utilisateur()) {
    $req = db()->prepare('SELECT parking_id FROM favoris WHERE user_id = ?');
    $req->execute([$user['id']]);
    $mesFavoris = array_map('intval', $req->fetchAll(PDO::FETCH_COLUMN));
}

// 4. Calculer distance + statut, garder ceux dans le rayon
$maintenant = date('H:i:s');
$resultats = [];
foreach ($parkings as $p) {
    $distance = distanceMetres($lat, $lon, (float) $p['latitude'], (float) $p['longitude']);
    if ($distance > $rayon) {
        continue;
    }

    // ouvert = true / false, ou null si on ne connaît pas les horaires (on n'invente rien)
    // Le dimanche, on prend les horaires du dimanche s'ils existent (date('N') = 7 => dimanche)
    $dimanche = date('N') === '7';
    $ouv  = $dimanche && $p['dim_ouverture'] ? $p['dim_ouverture'] : $p['heure_ouverture'];
    $ferm = $dimanche && $p['dim_fermeture'] ? $p['dim_fermeture'] : $p['heure_fermeture'];
    if ($p['fermeture_motif'] !== null || ($dimanche && $p['ferme_dimanche'])) {
        $ouvert = false;
    } elseif ($p['ouvert_24h']) {
        $ouvert = true;
    } elseif ($ouv === null || $ferm === null) {
        $ouvert = null;
    } elseif ($ferm > $ouv) {
        $ouvert = $maintenant >= $ouv && $maintenant < $ferm;      // ex : 07:00 -> 21:00
    } else {
        $ouvert = $maintenant >= $ouv || $maintenant < $ferm;      // ferme après minuit, ex : 07:00 -> 02:00
    }

    $resultats[] = [
        'id'              => (int) $p['id'],
        'nom'             => $p['nom'],
        'adresse'         => $p['adresse'],
        'lat'             => (float) $p['latitude'],
        'lon'             => (float) $p['longitude'],
        'distance'        => $distance,
        'ouvert'          => $ouvert,
        'ouvert_24h'      => (bool) $p['ouvert_24h'],
        'ouverture'       => $ouv ? substr($ouv, 0, 5) : null,          // horaires du jour
        'fermeture'       => $ferm ? substr($ferm, 0, 5) : null,
        'capacite'        => $p['capacite'] !== null ? (int) $p['capacite'] : null,
        'fermeture_exceptionnelle' => $p['fermeture_motif'],
        'gratuit'         => (bool) $p['gratuit'],
        'tarifs'          => $p['tarifs'],
        'infos'           => $p['infos'],
        'favori'          => in_array((int) $p['id'], $mesFavoris, true),
        'horaires_semaine'=> $p['ouvert_24h'] ? '24h/24' : plage($p['heure_ouverture'], $p['heure_fermeture']),
        'horaires_dimanche'=> $p['ouvert_24h'] ? '24h/24' : ($p['ferme_dimanche'] ? 'Fermé'
                              : (plage($p['dim_ouverture'], $p['dim_fermeture']) ?? plage($p['heure_ouverture'], $p['heure_fermeture']))),
        'places_pmr'      => $p['places_pmr'] !== null ? (int) $p['places_pmr'] : null,
        // null = pas de capteur => le front affichera "info non disponible", jamais un faux chiffre
        'places_libres'   => $p['opendata_id'] !== null ? ($dispo['parkings'][$p['opendata_id']] ?? null) : null,
        // heure de la dernière mise à jour des places ("10:42"), seulement pour les parkings avec capteur
        'maj_places'      => $p['opendata_id'] !== null && $dispo['maj'] ? date('H:i', $dispo['maj']) : null,
    ];
}

usort($resultats, fn($a, $b) => $a['distance'] <=> $b['distance']);

echo json_encode([
    'maj'      => $dispo['maj'] ? date('H:i', $dispo['maj']) : null,
    'parkings' => $resultats,
]);
