<?php
// Admin : tableau de bord + liste des parkings (ajout, modification, suppression).
// exigerAdmin() en PREMIÈRE ligne utile : sans le rôle admin, rien d'autre n'est exécuté.

require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/gabarit.php';
require_once __DIR__ . '/../../src/opendata.php';

exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'supprimer') {
    verifierCsrf();
    db()->prepare('DELETE FROM parkings WHERE id = ?')->execute([(int) $_POST['id']]);
    header('Location: /admin/?ok=supprime');
    exit;
}

$parkings     = db()->query('SELECT * FROM parkings ORDER BY nom')->fetchAll();
$nbUsers      = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$nbFermetures = (int) db()->query('SELECT COUNT(*) FROM fermetures WHERE fin > NOW()')->fetchColumn();
$dispo        = disponibilites();

debutPage('Administration', '/compte.php', true);
if (isset($_GET['ok'])) message('Modification enregistrée.', 'succes');
?>
        <div class="grille-2">
            <section class="bloc"><span class="texte-petit">Parkings</span><span class="chiffre"><?= count($parkings) ?></span></section>
            <section class="bloc"><span class="texte-petit">Utilisateurs</span><span class="chiffre"><?= $nbUsers ?></span></section>
            <section class="bloc"><span class="texte-petit">Fermetures à venir</span><span class="chiffre"><?= $nbFermetures ?></span></section>
            <section class="bloc">
                <span class="texte-petit">Données temps réel</span>
                <span class="chiffre"><?= $dispo['maj'] ? '✓ ' . date('H:i', $dispo['maj']) : '✕ Indisponible' ?></span>
            </section>
        </div>

        <div class="actions">
            <a href="/admin/parking.php" class="bouton-principal">+ Ajouter un parking</a>
            <a href="/admin/fermetures.php" class="bouton-contour">Fermetures exceptionnelles</a>
        </div>

        <div class="tableau-conteneur">
            <table class="tableau">
                <caption class="texte-petit">Liste des parkings</caption>
                <thead>
                    <tr><th scope="col">Nom</th><th scope="col">Temps réel</th><th scope="col">Horaires</th><th scope="col">Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($parkings as $p): ?>
                    <tr>
                        <td><?= e($p['nom']) ?></td>
                        <td><?= $p['opendata_id'] ? 'Oui (' . e($p['opendata_id']) . ')' : 'Non' ?></td>
                        <td><?= $p['ouvert_24h'] ? '24h/24' : e(substr((string) $p['heure_ouverture'], 0, 5) . ' – ' . substr((string) $p['heure_fermeture'], 0, 5)) ?></td>
                        <td class="actions">
                            <a href="/admin/parking.php?id=<?= (int) $p['id'] ?>">Modifier</a>
                            <form method="post">
                                <?= champCsrf() ?>
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <button aria-label="Supprimer <?= e($p['nom']) ?>">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
<?php finPage();
