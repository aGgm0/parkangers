<?php
// Connexion et inscription sur la même page (?mode=inscription pour l'onglet Inscription).

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/gabarit.php';

// Session démarrée AVANT tout affichage : le formulaire a besoin du jeton CSRF, et le cookie de session
// ne peut plus être envoyé une fois que le HTML a commencé (en-têtes HTTP déjà partis).
demarrerSession();

if (utilisateur()) {
    header('Location: /compte.php');
    exit;
}

$mode   = ($_GET['mode'] ?? '') === 'inscription' ? 'inscription' : 'connexion';
$erreur = null;
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $mdp   = (string) ($_POST['mot_de_passe'] ?? '');
    $ip    = $_SERVER['REMOTE_ADDR'];

    if ($mode === 'connexion') {
        if (tropDeTentatives($ip)) {
            $erreur = 'Trop de tentatives. Réessayez dans 15 minutes.';
        } else {
            $req = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
            $req->execute([$email]);
            $user = $req->fetch();

            // password_verify compare avec le hash. Même message que l'e-mail existe ou non :
            // un pirate ne peut pas savoir quels e-mails ont un compte.
            if ($user && password_verify($mdp, $user['password_hash'])) {
                noterTentative($email, $ip, true);
                connecter((int) $user['id']);
                header('Location: /compte.php');
                exit;
            }
            noterTentative($email, $ip, false);
            $erreur = 'E-mail ou mot de passe incorrect.';
        }
    } else {
        $erreursMdp = erreursMotDePasse($mdp);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
            $erreur = 'Adresse e-mail invalide.';
        } elseif ($erreursMdp) {
            $erreur = 'Le mot de passe doit contenir : ' . implode(', ', $erreursMdp) . '.';
        } elseif (empty($_POST['consentement'])) {
            $erreur = 'Vous devez accepter la politique de confidentialité.';
        } else {
            try {
                // password_hash : bcrypt avec "sel" aléatoire. Le mot de passe n'est JAMAIS stocké.
                db()->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)')
                    ->execute([$email, password_hash($mdp, PASSWORD_DEFAULT)]);
                connecter((int) db()->lastInsertId());
                header('Location: /compte.php');
                exit;
            } catch (PDOException $ex) {
                $erreur = 'Impossible de créer ce compte. Avez-vous déjà un compte avec cet e-mail ?';
            }
        }
    }
}

debutPage($mode === 'inscription' ? 'Créer un compte' : 'Connexion');
?>
        <nav class="onglets" aria-label="Choix">
            <a href="/connexion.php" class="onglet" <?= $mode === 'connexion' ? 'aria-current="page"' : '' ?>>Connexion</a>
            <a href="/connexion.php?mode=inscription" class="onglet" <?= $mode === 'inscription' ? 'aria-current="page"' : '' ?>>Inscription</a>
        </nav>

        <p class="texte-secondaire">Facultatif : seulement pour garder vos parkings favoris.</p>

        <?php message($erreur); ?>

        <form method="post" class="formulaire" novalidate>
            <?= champCsrf() ?>
            <div class="champ">
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>">
            </div>
            <div class="champ">
                <label for="mdp">Mot de passe</label>
                <input id="mdp" name="mot_de_passe" type="password" required
                       autocomplete="<?= $mode === 'inscription' ? 'new-password' : 'current-password' ?>"
                       <?= $mode === 'inscription' ? 'aria-describedby="regles-mdp"' : '' ?>>
                <?php if ($mode === 'inscription'): ?>
                    <p id="regles-mdp" class="texte-petit">Au moins 12 caractères, avec une majuscule, une minuscule et un chiffre.</p>
                <?php endif; ?>
            </div>

            <?php if ($mode === 'inscription'): ?>
                <label class="case">
                    <input type="checkbox" name="consentement" value="1">
                    <span>J'accepte la <a href="/legal.php#confidentialite">politique de confidentialité</a></span>
                </label>
            <?php endif; ?>

            <button type="submit" class="bouton-principal">
                <?= $mode === 'inscription' ? 'Créer mon compte' : 'Se connecter' ?>
            </button>
        </form>
<?php finPage();
