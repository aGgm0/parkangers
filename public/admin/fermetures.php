<?php
// Admin : fermetures exceptionnelles (marché, événement, travaux…).
// Pendant une fermeture, le parking s'affiche "Fermé : <motif>" dans les résultats.

require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/gabarit.php';

exigerAdmin();
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    if (($_POST['action'] ?? '') === 'supprimer') {
        db()->prepare('DELETE FROM fermetures WHERE id = ?')->execute([(int) $_POST['id']]);
        header('Location: /admin/fermetures.php');
        exit;
    }

    $parkingId = filter_input(INPUT_POST, 'parking_id', FILTER_VALIDATE_INT);
    $debut     = (string) ($_POST['debut'] ?? '');
    $fin       = (string) ($_POST['fin'] ?? '');
    $motif     = trim((string) ($_POST['motif'] ?? ''));

    // strtotime renvoie false si la date est invalide
    if (!$parkingId || !strtotime($debut) || !strtotime($fin) || $motif === '') {
        $erreur = 'Tous les champs sont obligatoires.';
    } elseif (strtotime($fin) <= strtotime($debut)) {
        $erreur = 'La fin doit être après le début.';
    } else {
        db()->prepare('INSERT INTO fermetures (parking_id, debut, fin, motif) VALUES (?, ?, ?, ?)')
            ->execute([$parkingId, date('Y-m-d H:i', strtotime($debut)), date('Y-m-d H:i', strtotime($fin)), mb_substr($motif, 0, 255)]);
        header('Location: /admin/fermetures.php');
        exit;
    }
}

$parkings   = db()->query('SELECT id, nom FROM parkings ORDER BY nom')->fetchAll();
$fermetures = db()->query('SELECT f.*, p.nom FROM fermetures f JOIN parkings p ON p.id = f.parking_id
                           WHERE f.fin > NOW() ORDER BY f.debut')->fetchAll();

debutPage('Fermetures exceptionnelles', '/admin/', true);
message($erreur);
?>
        <form method="post" class="formulaire bloc">
            <?= champCsrf() ?>
            <h2 class="titre-parking">Nouvelle fermeture</h2>
            <div class="grille-2">
                <div class="champ">
                    <label for="pk">Parking</label>
                    <select id="pk" name="parking_id" required>
                        <?php foreach ($parkings as $pk): ?>
                            <option value="<?= (int) $pk['id'] ?>"><?= e($pk['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="champ"><label for="motif">Motif</label><input id="motif" name="motif" maxlength="255" required placeholder="Marché du samedi"></div>
                <div class="champ"><label for="debut">Début</label><input id="debut" name="debut" type="datetime-local" required></div>
                <div class="champ"><label for="fin">Fin</label><input id="fin" name="fin" type="datetime-local" required></div>
            </div>
            <button class="bouton-principal">Ajouter la fermeture</button>
        </form>

        <div class="tableau-conteneur">
            <table class="tableau">
                <caption class="texte-petit">Fermetures en cours et à venir</caption>
                <thead><tr><th scope="col">Parking</th><th scope="col">Du</th><th scope="col">Au</th><th scope="col">Motif</th><th scope="col">Action</th></tr></thead>
                <tbody>
                <?php foreach ($fermetures as $f): ?>
                    <tr>
                        <td><?= e($f['nom']) ?></td>
                        <td><?= e(date('d/m H:i', strtotime($f['debut']))) ?></td>
                        <td><?= e(date('d/m H:i', strtotime($f['fin']))) ?></td>
                        <td><?= e($f['motif']) ?></td>
                        <td class="actions">
                            <form method="post">
                                <?= champCsrf() ?>
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                                <button>Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$fermetures): ?><tr><td colspan="5">Aucune fermeture prévue.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
<?php finPage();
