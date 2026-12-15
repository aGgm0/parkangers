<?php
// Mon compte : favoris, export des données, suppression du compte, déconnexion.

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/gabarit.php';

$user   = exigerConnexion();
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'retirer_favori') {
        db()->prepare('DELETE FROM favoris WHERE user_id = ? AND parking_id = ?')
            ->execute([$user['id'], (int) ($_POST['parking_id'] ?? 0)]);
        header('Location: /compte.php');
        exit;
    }

    if ($action === 'deconnexion') {
        session_destroy();
        header('Location: /');
        exit;
    }

    if ($action === 'supprimer') {
        // On redemande le mot de passe : un clic par erreur (ou quelqu'un sur votre tel) ne suffit pas
        $req = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $req->execute([$user['id']]);
        if (password_verify((string) ($_POST['mot_de_passe'] ?? ''), $req->fetchColumn())) {
            // ON DELETE CASCADE supprime aussi les favoris (voir db/init.sql)
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$user['id']]);
            session_destroy();
            header('Location: /?compte=supprime');
            exit;
        }
        $erreur = 'Mot de passe incorrect : le compte n\'a pas été supprimé.';
    }
}

$req = db()->prepare('SELECT p.id, p.nom FROM favoris f JOIN parkings p ON p.id = f.parking_id
                      WHERE f.user_id = ? ORDER BY p.nom');
$req->execute([$user['id']]);
$favoris = $req->fetchAll();

debutPage('Mon compte');
message($erreur);
?>
        <section class="bloc">
            <h2 class="titre-parking">Mes parkings favoris</h2>
            <?php if (!$favoris): ?>
                <p class="texte-secondaire">Aucun favori. Touchez l'étoile d'un parking dans les résultats pour l'ajouter.</p>
            <?php endif; ?>
            <ul class="liste-simple">
                <?php foreach ($favoris as $f): ?>
                    <li>
                        <span><span aria-hidden="true">★</span> <?= e($f['nom']) ?></span>
                        <form method="post">
                            <?= champCsrf() ?>
                            <input type="hidden" name="action" value="retirer_favori">
                            <input type="hidden" name="parking_id" value="<?= (int) $f['id'] ?>">
                            <button class="bouton-icone" aria-label="Retirer <?= e($f['nom']) ?> des favoris">✕</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="bloc">
            <h2 class="titre-parking">Mes identifiants</h2>
            <p class="texte-secondaire"><?= e($user['email']) ?></p>
        </section>

        <section class="bloc">
            <h2 class="titre-parking">Mes données (RGPD)</h2>
            <p class="texte-petit">Vous pouvez récupérer ou effacer vos données à tout moment.</p>
            <a href="/compte-export.php" class="bouton-contour">Télécharger mes données</a>

            <details class="zone-danger">
                <summary class="bouton-danger">Supprimer mon compte</summary>
                <form method="post" class="formulaire">
                    <?= champCsrf() ?>
                    <input type="hidden" name="action" value="supprimer">
                    <p class="texte-petit">Vos favoris seront effacés définitivement. Confirmez avec votre mot de passe.</p>
                    <div class="champ">
                        <label for="mdp-suppr">Mot de passe</label>
                        <input id="mdp-suppr" name="mot_de_passe" type="password" autocomplete="current-password" required>
                    </div>
                    <button class="bouton-danger">Supprimer définitivement</button>
                </form>
            </details>
        </section>

        <form method="post">
            <?= champCsrf() ?>
            <input type="hidden" name="action" value="deconnexion">
            <button class="bouton-secondaire bouton-plein">Se déconnecter</button>
        </form>

        <?php if ($user['role'] === 'admin'): ?>
            <a href="/admin/" class="bouton-principal">Espace administrateur</a>
        <?php endif; ?>
<?php finPage();
