<?php
// Admin : ajouter (sans ?id) ou modifier (?id=12) un parking.

require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/gabarit.php';
require_once __DIR__ . '/../../src/geo.php';

exigerAdmin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: null;
$erreur = null;

// Valeurs par défaut (nouveau parking) ou valeurs actuelles (modification)
$p = ['nom' => '', 'adresse' => '', 'latitude' => '', 'longitude' => '', 'capacite' => '', 'places_pmr' => '',
      'ouvert_24h' => 0, 'heure_ouverture' => '', 'heure_fermeture' => '', 'ferme_dimanche' => 0, 'dim_ouverture' => '', 'dim_fermeture' => '', 'gratuit' => 0, 'tarifs' => '', 'infos' => '', 'opendata_id' => ''];
if ($id) {
    $req = db()->prepare('SELECT * FROM parkings WHERE id = ?');
    $req->execute([$id]);
    $p = $req->fetch() ?: exit('Parking introuvable.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    // On récupère et nettoie chaque champ du formulaire
    $p = [
        'nom'             => trim((string) ($_POST['nom'] ?? '')),
        'adresse'         => trim((string) ($_POST['adresse'] ?? '')),
        'latitude'        => filter_input(INPUT_POST, 'latitude', FILTER_VALIDATE_FLOAT),
        'longitude'       => filter_input(INPUT_POST, 'longitude', FILTER_VALIDATE_FLOAT),
        'capacite'        => filter_input(INPUT_POST, 'capacite', FILTER_VALIDATE_INT) ?: null,
        'places_pmr'      => filter_input(INPUT_POST, 'places_pmr', FILTER_VALIDATE_INT) ?: null,
        'ouvert_24h'      => isset($_POST['ouvert_24h']) ? 1 : 0,
        'heure_ouverture' => ($_POST['heure_ouverture'] ?? '') ?: null,
        'heure_fermeture' => ($_POST['heure_fermeture'] ?? '') ?: null,
        'ferme_dimanche'  => isset($_POST['ferme_dimanche']) ? 1 : 0,
        'dim_ouverture'   => ($_POST['dim_ouverture'] ?? '') ?: null,
        'dim_fermeture'   => ($_POST['dim_fermeture'] ?? '') ?: null,
        'gratuit'         => isset($_POST['gratuit']) ? 1 : 0,
        'tarifs'          => mb_substr(str_replace("\r", '', trim((string) ($_POST['tarifs'] ?? ''))), 0, 500) ?: null,
        'infos'           => trim((string) ($_POST['infos'] ?? '')) ?: null,
        'opendata_id'     => trim((string) ($_POST['opendata_id'] ?? '')) ?: null,
    ];

    if ($p['nom'] === '' || mb_strlen($p['nom']) > 150) {
        $erreur = 'Le nom est obligatoire (150 caractères max).';
    } elseif (!is_float($p['latitude']) || !is_float($p['longitude']) || !estDansZoneAngers($p['latitude'], $p['longitude'])) {
        $erreur = 'Coordonnées GPS invalides ou hors d\'Angers.';
    } elseif (!$p['ouvert_24h'] && (bool) $p['heure_ouverture'] !== (bool) $p['heure_fermeture']) {
        $erreur = 'Indiquez l\'ouverture ET la fermeture (ou aucune des deux si inconnues).';
    } else {
        $colonnes = array_keys($p);
        if ($id) {
            $set = implode(', ', array_map(fn($c) => "$c = :$c", $colonnes));
            db()->prepare("UPDATE parkings SET $set WHERE id = :id")->execute($p + ['id' => $id]);
        } else {
            $cols = implode(', ', $colonnes);
            $vals = implode(', ', array_map(fn($c) => ":$c", $colonnes));
            db()->prepare("INSERT INTO parkings ($cols) VALUES ($vals)")->execute($p);
        }
        // Les noms de colonnes viennent de NOTRE tableau $p, jamais de l'utilisateur : pas d'injection possible.
        header('Location: /admin/?ok=1');
        exit;
    }
}

debutPage($id ? 'Modifier un parking' : 'Ajouter un parking', '/admin/', true);
message($erreur);
?>
        <form method="post" class="formulaire bloc">
            <?= champCsrf() ?>
            <div class="champ"><label for="nom">Nom *</label><input id="nom" name="nom" required maxlength="150" value="<?= e($p['nom']) ?>"></div>
            <div class="champ"><label for="adresse">Adresse</label><input id="adresse" name="adresse" maxlength="255" value="<?= e($p['adresse']) ?>"></div>
            <div class="grille-2">
                <div class="champ"><label for="lat">Latitude *</label><input id="lat" name="latitude" inputmode="decimal" required value="<?= e((string) $p['latitude']) ?>"></div>
                <div class="champ"><label for="lon">Longitude *</label><input id="lon" name="longitude" inputmode="decimal" required value="<?= e((string) $p['longitude']) ?>"></div>
                <div class="champ"><label for="cap">Capacité (places)</label><input id="cap" name="capacite" type="number" min="0" value="<?= e((string) $p['capacite']) ?>"></div>
                <div class="champ"><label for="pmr">Places PMR</label><input id="pmr" name="places_pmr" type="number" min="0" value="<?= e((string) $p['places_pmr']) ?>"></div>
                <div class="champ"><label for="ouv">Ouverture</label><input id="ouv" name="heure_ouverture" type="time" value="<?= e(substr((string) $p['heure_ouverture'], 0, 5)) ?>"></div>
                <div class="champ"><label for="ferm">Fermeture</label><input id="ferm" name="heure_fermeture" type="time" value="<?= e(substr((string) $p['heure_fermeture'], 0, 5)) ?>"></div>
                <div class="champ"><label for="douv">Ouverture le dimanche (si différente)</label><input id="douv" name="dim_ouverture" type="time" value="<?= e(substr((string) $p['dim_ouverture'], 0, 5)) ?>"></div>
                <div class="champ"><label for="dferm">Fermeture le dimanche (si différente)</label><input id="dferm" name="dim_fermeture" type="time" value="<?= e(substr((string) $p['dim_fermeture'], 0, 5)) ?>"></div>
            </div>
            <label class="case"><input type="checkbox" name="ouvert_24h" value="1" <?= $p['ouvert_24h'] ? 'checked' : '' ?>><span>Ouvert 24h/24</span></label>
            <label class="case"><input type="checkbox" name="ferme_dimanche" value="1" <?= $p['ferme_dimanche'] ? 'checked' : '' ?>><span>Fermé le dimanche</span></label>
            <label class="case"><input type="checkbox" name="gratuit" value="1" <?= $p['gratuit'] ? 'checked' : '' ?>><span>Gratuit</span></label>
            <div class="champ"><label for="tarifs">Tarifs : une ligne par tarif « intitulé : prix » (ex : 1re heure : Gratuit). « # Week-end » ouvre une section.</label><textarea id="tarifs" name="tarifs" maxlength="500" rows="6"><?= e($p['tarifs']) ?></textarea></div>
            <div class="champ"><label for="infos">Infos (ex : fermé le dimanche à 15h)</label><textarea id="infos" name="infos" maxlength="500" rows="3"><?= e($p['infos']) ?></textarea></div>
            <div class="champ">
                <label for="od">Identifiant open data (laisser vide si pas de capteur)</label>
                <input id="od" name="opendata_id" maxlength="100" value="<?= e($p['opendata_id']) ?>" aria-describedby="od-aide">
                <p id="od-aide" class="texte-petit">Exactement le « nom » du JSON temps réel, ex : Ralliement</p>
            </div>
            <button class="bouton-principal">Enregistrer</button>
        </form>
<?php finPage();
