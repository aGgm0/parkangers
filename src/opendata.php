<?php
// Récupère les places disponibles depuis l'open data d'Angers, avec un CACHE de 5 minutes.
//
// Pourquoi un cache ?
//  - Éco : 1 appel toutes les 5 min au lieu d'1 appel par visiteur.
//  - Fiabilité : si l'API tombe, on garde les dernières données connues (et on affiche leur heure).
//  - Les données sources ne changent que toutes les 5-10 min de toute façon.

require_once __DIR__ . '/config.php';

const FICHIER_CACHE = __DIR__ . '/../storage/cache/dispo.json';

/**
 * Renvoie ['maj' => timestamp, 'parkings' => ['ID_OPENDATA' => places_libres, ...]]
 */
function disponibilites(): array
{
    $ttl = (int) config('CACHE_TTL', '300');
    $cache = lireCache();

    // Cache encore frais => on l'utilise directement
    if ($cache !== null && time() - $cache['maj'] < $ttl) {
        return $cache;
    }

    $frais = telechargerDispo();
    if ($frais !== null) {
        file_put_contents(FICHIER_CACHE, json_encode($frais), LOCK_EX);
        return $frais;
    }

    // API en panne : on renvoie l'ancien cache (même périmé) plutôt que rien
    return $cache ?? ['maj' => null, 'parkings' => []];
}

function lireCache(): ?array
{
    if (!is_file(FICHIER_CACHE)) {
        return null;
    }
    $donnees = json_decode(file_get_contents(FICHIER_CACHE), true);
    return is_array($donnees) ? $donnees : null;
}

function telechargerDispo(): ?array
{
    $contexte = stream_context_create(['http' => ['timeout' => 5]]); // max 5 s, sinon on abandonne
    $brut = @file_get_contents(config('OPENDATA_DISPO_URL'), false, $contexte);
    if ($brut === false) {
        return null;
    }
    $json = json_decode($brut, true);
    if (!is_array($json)) {
        return null;
    }

    // Format vérifié le 14/12 : [{"disponible": 83, "nom": "Bressigny"}, ...] (19 parkings)
    // "nom" correspond à ID_PARKING du jeu "Angers Stationnement" => colonne opendata_id de notre table.
    $parkings = [];
    foreach ($json as $ligne) {
        $id     = $ligne['nom'] ?? null;
        $libres = $ligne['disponible'] ?? null;
        if ($id !== null && is_numeric($libres)) {
            $parkings[(string) $id] = (int) $libres;
        }
    }

    return ['maj' => time(), 'parkings' => $parkings];
}
