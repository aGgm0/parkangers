<?php
// Génère db/02-parkings.sql, chargé automatiquement par MySQL à l'installation.
// Lancé pendant le développement, DANS Docker (il a besoin d'Internet pour nommer les parkings) :
//   docker compose run --rm -v "$PWD":/app -w /app php php scripts/generer-parkings-sql.php
//
// Sources (à citer dans le dossier) :
//  1. db/angers-stationnement.csv : jeu officiel "Angers Stationnement" (data.angers.fr, ODbL)
//     -> les 18 parkings Alter : nom, adresse, coordonnées, capacité, PMR
//  1b. Tarifs : relevés sur parking-angers.fr le 17/12/2026 (ceux du CSV sont périmés)
//  2. Horaires : relevés sur parking-angers.fr (site de l'exploitant) le 15/12/2026
//  3. db/osm-export.geojson : OpenStreetMap (ODbL) -> parking Château + parkings sans capteur
//  4. Parkings OSM SANS nom (silos, souterrains, parkings payants en surface) : nommés d'après
//     leur rue grâce au géocodage inverse de l'IGN (coordonnées GPS -> adresse)

// --- Nom officiel (CSV) => nom dans le JSON temps réel. Vérifié à la main (adresses + URLs). ---
const TEMPS_REEL = [
    'Parking du Ralliement'               => 'Ralliement',
    'Parking Larrey'                      => 'Larrey',
    'Parking Saint-Serge Patinoire'       => 'Saint Serge Patinoire',
    'Parking Le Quai'                     => 'Quai',
    'Parking St Laud II'                  => 'Saint Laud 2',
    'Parking du Mail'                     => 'Mail',
    'Parking Leclerc'                     => 'Leclerc',
    "Parking Fleur d'Eau Les Halles"      => 'Republique',       // adresse : place de la République
    'Parking Confluences'                 => 'Confluences',
    'Parking Saint-Serge Mitterrand Maine'=> 'Mitterrand Maine',
    'Parking Haras Public'                => 'Haras Public',
    'Parking Molière'                     => 'Moliere',
    'Parking Maternité'                   => 'Maternite',
    'Parking Saint-Serge Cinéma'          => 'Berges De Maine',  // URL : parking-des-berges-du-maine
    'Parking Saint-Serge Mitterrand'      => 'Mitterrand Rennes',// rue de Rennes
    'Parking Bressigny'                   => 'Bressigny',
    'Parking St Laud'                     => 'Saint Laud',
    'Parking Marengo'                     => 'Marengo',
];

// --- Horaires (parking-angers.fr) : [24h, ouverture, fermeture, fermé dimanche, dim ouverture, dim fermeture, info] ---
// Les "enclos" (parkings à barrière en surface) sont accessibles 24h/24, seul le paiement a des horaires.
// Dernière valeur = info « À savoir » : seulement ce que les horaires et les tarifs ne disent pas déjà
const HORAIRES = [
    'Parking du Ralliement'          => [0, '06:00', '00:30', 0, '08:00', '00:30', null],
    'Parking Saint-Serge Patinoire'  => [0, '07:00', '01:00', 0, '09:00', '00:00', null],
    "Parking Fleur d'Eau Les Halles" => [0, '06:00', '00:30', 0, '08:00', '00:30', null],
    'Parking Molière'                => [0, '06:00', '00:00', 1, null, null, null],
    'Parking Leclerc'                => [1, null, null, 0, null, null, 'Stationnement interdit le samedi jusqu\'à 17h (marché).'],
    'Parking St Laud II'             => [0, '04:50', '00:15', 0, null, null, null],
    'Parking St Laud'                => [0, '04:50', '00:15', 0, null, null, null],
    'Parking Saint-Serge Mitterrand' => [1, null, null, 0, null, null, null],
    'Parking Saint-Serge Mitterrand Maine' => [1, null, null, 0, null, null, null],
    'Parking Le Quai'                => [0, '06:45', '00:00', 0, null, null, null],
    'Parking Haras Public'           => [1, null, null, 0, null, null, null],
    'Parking Marengo'                => [1, null, null, 0, null, null, 'Payant 7h-19h.'],
    'Parking du Mail'                => [0, '06:00', '00:30', 0, '08:00', '20:00', null],
    'Parking Saint-Serge Cinéma'     => [0, '06:00', '01:00', 0, '09:00', '01:00', null],
    'Parking Larrey'                 => [1, null, null, 0, null, null, null],
    'Parking Confluences'            => [1, null, null, 0, null, null, null],
    'Parking Maternité'              => [1, null, null, 0, null, null, null],
    // Deux sources officielles se contredisent : on prend la plus prudente (fermeture 15h le dimanche)
    'Parking Bressigny'              => [0, '06:00', '00:30', 0, '06:00', '15:00', null],
];

// --- Point d'arrivée corrigé : le CSV donne le centre du parking (au milieu de la place), donc
// Waze ou Maps amenaient à côté. On met l'entrée des voitures, relevée sur OpenStreetMap
// (rampe d'entrée, way 733307786) et vérifiée avec le géocodage IGN, le 17/12/2026.
const ENTREES = [
    'Parking du Mail' => [47.470866, -0.545276],   // rampe avenue du 11 Novembre 1918
    'Parking Fleur d\'Eau Les Halles' => [47.472118, -0.555402],   // entrée voitures rue Millet (OSM node 5654207941)
];

// --- Parkings OSM déjà présents dans le CSV officiel (on ne les ajoute pas en double) ---
const DOUBLONS_OSM = [
    'Parking du Ralliement', 'Parking Leclerc', 'Parking Mitterrand Maine', 'Parking Molière', 'Parking Saint-Laud 1',
    'Parking Saint-Laud 2', 'Parking Haras', 'Parking Marengo', 'Parking du Mail souterrain', 'Parking du Quai',
    'Parking Saint-Serge Patinoire', 'Parking Berges de Maine', "Parking Fleur d'Eau Les Halles", 'Parking Bressigny',
    'Crédit Agricole', // privé
];

function sql($v): string
{
    if ($v === null || $v === '') return 'NULL';
    if (is_int($v) || is_float($v)) return (string) $v;
    return "'" . str_replace(["\\", "'", "\n"], ["\\\\", "''", "\\n"], $v) . "'";   // \n : retour à la ligne (tarifs)
}

// Tarifs : relevés à la main sur parking-angers.fr (site de l'exploitant) le 17/12/2026.
// Les colonnes tarif_1h…tarif_24h du CSV open data sont périmées ou fausses (ex : Molière 2 h = 1,60 € au lieu
// de 2,00 €, 24 h = 0,60 € au lieu de 15,40 €) : on ne les utilise plus.
// Mitterrand Maine : page non relevée, donc pas de tarif affiché plutôt qu'un tarif inventé.
// Format : une ligne par tarif « intitulé : prix », une ligne « # Titre » ouvre une section,
// une ligne sans « : » est une remarque. La fiche (commun.js) en fait un tableau.
const TARIFS = [
    'Parking du Ralliement'            => "Moins de 16 min : 1,00 €\n1re heure : Gratuit\n1 h à 10 h : 2,80 €/h\nForfait nuit : 3 €\n24 h : 28,20 €",
    'Parking Molière'                  => "1re heure : Gratuit\n1 h à 3 h : 2,00 €/h\n3 h à 10 h : 1,20 €/h\nForfait nuit (19h-9h) : 3 €\n24 h : 15,40 €",
    'Parking du Mail'                  => "1re heure : Gratuit\n1 h à 3 h : 2,00 €/h\n3 h à 10 h : 1,20 €/h\nForfait nuit : 3 €\n24 h : 15,40 €",
    'Parking Fleur d\'Eau Les Halles'  => "1re heure : Gratuit\n1 h à 3 h : 2,00 €/h\n3 h à 10 h : 1,20 €/h\nForfait nuit : 3 €\n24 h : 15,40 €",
    'Parking Haras Public'             => "1re heure : Gratuit\n1 h à 3 h : 2,00 €/h\n3 h à 10 h : 1,20 €/h\nForfait nuit : 3 €\n24 h : 15,40 €",
    'Parking Bressigny'                => "1re heure : Gratuit\n1 h à 3 h : 2,00 €/h\n3 h à 10 h : 1,20 €/h\nForfait nuit : 3 €\n24 h : 15,40 €",
    'Parking Château'                  => "1re heure : Gratuit\n1 h à 10 h : 2,50 €/h\nForfait nuit : 3 €\n24 h : 25,50 €",
    'Parking Leclerc'                  => "Payant du lundi au samedi, 9h-12h et 13h-19h\n1re heure : Gratuit\n1 h à 9 h : 2,00 €/h\n24 h : 16,00 €",
    'Parking Saint-Serge Mitterrand'   => "Payant du lundi au samedi, 9h-12h et 13h-19h\n1re heure : Gratuit\n1 h à 9 h : 2,00 €/h\n24 h : 16,00 €",
    'Parking Saint-Serge Patinoire'    => "30 premières minutes : Gratuit\n30 min à 3 h : 2,00 €/h\n3 h à 10 h : 1,20 €/h\nForfait nuit : 3 €\n24 h : 17,40 €",
    'Parking St Laud'                  => "30 premières minutes : Gratuit\n30 min à 3 h : 2,50 €/h\n3 h à 8 h : 1,20 €/h\n8 h à 12 h : 0,80 €/h\nForfait nuit (19h-7h) : 3 €\n24 h : 19,70 €",
    'Parking St Laud II'               => "30 premières minutes : Gratuit\n30 min à 3 h : 2,50 €/h\n3 h à 8 h : 1,20 €/h\n8 h à 12 h : 0,80 €/h\nForfait nuit (19h-7h) : 3 €\n24 h : 19,70 €",
    'Parking Le Quai'                  => "1re heure : Gratuit\n1 h à 10 h : 1,60 €/h\nForfait nuit : 3 €\n24 h : 17,40 €",
    'Parking Marengo'                  => "# Du lundi au vendredi\n30 premières minutes : Gratuit\n30 min à 4 h : 2,50 €/h\n4 h à 12 h : 1,60 €/h\n24 h : 25,80 €\n# Week-end\n1re heure : Gratuit\n1 h à 3 h : 2,00 €/h\n3 h à 12 h : 1,20 €/h\n24 h : 17,80 €\n# Tous les jours\nForfait nuit : 3 €",
    'Parking Saint-Serge Cinéma'       => "0 à 3 h : 2,00 €/h\n3 h à 10 h : 1,20 €/h\nTarif cinéma : 2 € les 3 h\nForfait nuit : 3 €\n24 h : 17,40 €",
    'Parking Larrey'                   => "Payant du lundi au samedi, 9h-12h et 13h-19h\n1re heure : Gratuit\n1 h à 9 h : 1,60 €/h\n24 h : 12,80 €",
    'Parking Confluences'              => "Payant du lundi au samedi, 9h-12h et 13h-19h\n1re heure : Gratuit\n1 h à 9 h : 1,60 €/h\n24 h : 12,80 €",
    'Parking Maternité'                => "Payant du lundi au samedi, 9h-12h et 13h-19h\n1re heure : Gratuit\n1 h à 9 h : 1,60 €/h\n24 h : 12,80 €",
];

function ligne(array $p): string
{
    return '(' . implode(', ', array_map('sql', $p)) . ')';
}

$lignes = [];

// 1. Parkings officiels (CSV séparé par des ;)
$csv = fopen(__DIR__ . '/../db/angers-stationnement.csv', 'r');
$entetes = fgetcsv($csv, 0, ';', '"', '');
while (($valeurs = fgetcsv($csv, 0, ';', '"', '')) !== false) {
    if (count($valeurs) !== count($entetes)) continue;    // ligne vide
    $r = array_combine($entetes, $valeurs);
    $nom = $r['nom'];
    [$h24, $ouv, $ferm, $fermeDim, $dOuv, $dFerm, $info] = HORAIRES[$nom] ?? [0, null, null, 0, null, null, null];

    $lignes[] = ligne([
        TEMPS_REEL[$nom] ?? null, $nom, mb_convert_case($r['adresse'], MB_CASE_TITLE),
        ENTREES[$nom][0] ?? round((float) $r['Ylat'], 6), ENTREES[$nom][1] ?? round((float) $r['Xlong'], 6),
        $r['nb_places'] !== '' ? (int) $r['nb_places'] : null,
        $r['nb_pmr'] !== '' ? (int) $r['nb_pmr'] : null,
        $h24, $ouv, $ferm, $fermeDim, $dOuv, $dFerm,
        // Le CSV marque Le Quai comme gratuit : faux, il est payant (parking-angers.fr, 17/12/2026)
        ($r['gratuit'] === 'VRAI' && $nom !== 'Parking Le Quai') ? 1 : 0,
        TARIFS[$nom] ?? null,
        $info,
    ]);
}

// 2. OpenStreetMap : Château (absent du CSV) + parkings publics sans capteur
$osm = json_decode(file_get_contents(__DIR__ . '/../db/osm-export.geojson'), true);
$vus = [];
foreach ($osm['features'] as $f) {
    $p = $f['properties'];
    $nom = $p['name'] ?? null;
    if (!$nom || in_array($nom, DOUBLONS_OSM, true) || isset($vus[$nom])) continue;
    $vus[$nom] = true;
    [$lon, $lat] = $f['geometry']['coordinates'];
    $h24 = in_array($p['opening_hours'] ?? '', ['24/7'], true) ? 1 : 0;

    if ($nom === 'Parking Château') {   // horaires relevés sur parking-angers.fr
        $lignes[] = ligne(['Chateau', $nom, 'Rue de Quatrebarbes', round($lat, 6), round($lon, 6), 300, 6,
                           0, '06:00', '23:00', 0, null, null, 0, TARIFS[$nom], null]);
        continue;
    }
    $lignes[] = ligne([
        null, $nom, null, round($lat, 6), round($lon, 6),
        isset($p['capacity']) && ctype_digit($p['capacity']) ? (int) $p['capacity'] : null,
        isset($p['capacity:disabled']) && ctype_digit($p['capacity:disabled']) ? (int) $p['capacity:disabled'] : null,
        $h24, null, null, 0, null, null, ($p['fee'] ?? '') === 'no' ? 1 : 0, null, null,
    ]);
}

// 3. OpenStreetMap : parkings publics SANS nom.
// On ne garde que ceux qui sont sûrement de vrais parkings publics (pas les places le long des rues) :
//  - silos (multi-storey) et souterrains (underground) ;
//  - parkings en surface payants (fee=yes) : un parking payant est un vrai parking géré.
// On écarte les privés et ceux de moins de 20 places quand la capacité est connue.
require_once __DIR__ . '/../src/geo.php';

// Coordonnées des parkings déjà ajoutés, pour éviter les doublons (ex : 4 entrées d'un même souterrain)
$dejaPlaces = [];
foreach ($lignes as $l) {
    preg_match('/, (47\.\d+), (-0\.\d+),/', $l, $m);
    if ($m) $dejaPlaces[] = [(float) $m[1], (float) $m[2]];
}

// Géocodage inverse IGN : GPS -> rue. Renvoie null si le service ne répond pas.
function adresseDepuisGps(float $lat, float $lon): ?array
{
    $url = 'https://data.geopf.fr/geocodage/reverse?' . http_build_query(['lat' => $lat, 'lon' => $lon, 'index' => 'address', 'limit' => 1]);
    $brut = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 5]]));
    $p = $brut ? (json_decode($brut, true)['features'][0]['properties'] ?? null) : null;
    if (!$p) return null;
    usleep(200000);   // 5 requêtes par seconde max : on reste poli avec le service public
    return ['rue' => $p['street'] ?? $p['name'] ?? null, 'adresse' => $p['label'] ?? null];
}

$ajoutsOsm = 0;
foreach ($osm['features'] as $f) {
    $p = $f['properties'];
    if (($p['amenity'] ?? '') !== 'parking' || !empty($p['name'])) continue;
    if (!in_array($p['access'] ?? 'yes', ['yes'], true)) continue;                 // privé, clients…
    $type = $p['parking'] ?? '';
    $structure = in_array($type, ['multi-storey', 'underground'], true);
    $payantSurface = $type === 'surface' && ($p['fee'] ?? '') === 'yes';
    if (!$structure && !$payantSurface) continue;
    $capacite = isset($p['capacity']) && ctype_digit($p['capacity']) ? (int) $p['capacity'] : null;
    if ($capacite !== null && $capacite < 20) continue;

    [$lon, $lat] = $f['geometry']['coordinates'];
    if (!estDansZoneAngers($lat, $lon)) continue;
    foreach ($dejaPlaces as [$la, $lo]) {
        if (distanceMetres($lat, $lon, $la, $lo) < 80) continue 2;                  // doublon à moins de 80 m
    }
    $dejaPlaces[] = [$lat, $lon];

    $adr = adresseDepuisGps($lat, $lon);
    $libelleType = $type === 'underground' ? 'souterrain' : ($type === 'multi-storey' ? 'silo' : 'payant');
    $nom = $adr && $adr['rue'] ? "Parking {$libelleType}, {$adr['rue']}" : "Parking {$libelleType} (sans nom)";

    $lignes[] = ligne([
        null, $nom, $adr['adresse'] ?? null, round($lat, 6), round($lon, 6), $capacite,
        isset($p['capacity:disabled']) && ctype_digit($p['capacity:disabled']) ? (int) $p['capacity:disabled'] : null,
        0, null, null, 0, null, null, 0, null, null,
    ]);
    $ajoutsOsm++;
}
echo "$ajoutsOsm parkings OSM sans nom ajoutés\n";

$sortie = "-- Généré par scripts/generer-parkings-sql.php. Ne pas modifier à la main.\n"
        . "-- Sources : data.angers.fr (ODbL), parking-angers.fr, OpenStreetMap (ODbL).\n"
        . "SET NAMES utf8mb4;\n"
        . "-- On vide la table avant de la remplir : le fichier peut être rechargé sans créer de doublons\n"
        . "DELETE FROM parkings;\n"
        . "INSERT INTO parkings (opendata_id, nom, adresse, latitude, longitude, capacite, places_pmr, ouvert_24h, "
        . "heure_ouverture, heure_fermeture, ferme_dimanche, dim_ouverture, dim_fermeture, gratuit, tarifs, infos) VALUES\n"
        . implode(",\n", $lignes) . ";\n";

file_put_contents(__DIR__ . '/../db/02-parkings.sql', $sortie);
echo count($lignes) . " parkings écrits dans db/02-parkings.sql\n";
