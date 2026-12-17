<?php
// Tout ce qui concerne la sécurité des comptes : session, CSRF, connexion, rôles, anti brute force.

require_once __DIR__ . '/db.php';

// --- Session ---
// HTTPS ? Soit directement, soit derrière un proxy/tunnel (Cloudflare) qui l'indique dans X-Forwarded-Proto.
// En http (VM de démo, 192.168.64.x) on reste à false, sinon le navigateur n'enverrait plus le cookie.
function enHttps(): bool
{
    return config('APP_HTTPS') === '1'
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
}

// Cookie de session : HttpOnly (illisible en JS), SameSite=Lax, Secure (envoyé seulement en HTTPS) quand on est en HTTPS
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => enHttps(),
]);

// Pas de session (donc pas de cookie) pour un simple visiteur : on la démarre seulement
// s'il en a déjà une (déjà connecté) ou quand on en a besoin (formulaire, connexion).
function demarrerSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}
if (isset($_COOKIE[session_name()])) {
    demarrerSession();
}

// Échappe le texte avant de l'afficher dans le HTML (anti-XSS). À utiliser PARTOUT : < ?= e($x) ? >
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

// --- CSRF ---
// Un jeton secret par session, mis dans chaque formulaire. Un site pirate ne peut pas le deviner,
// donc il ne peut pas faire envoyer un formulaire à notre place (ex : "supprimer mon compte").
function jetonCsrf(): string
{
    demarrerSession();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function champCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(jetonCsrf()) . '">';
}

function verifierCsrf(): void
{
    $recu = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    // hash_equals : comparaison en temps constant (évite les attaques par mesure du temps)
    if (!is_string($recu) || !hash_equals(jetonCsrf(), $recu)) {
        http_response_code(403);
        exit('Requête refusée (jeton de sécurité invalide). Rechargez la page.');
    }
}

// --- Utilisateur connecté ---
function utilisateur(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $req = db()->prepare('SELECT id, email, role FROM users WHERE id = ?');
            $req->execute([$_SESSION['user_id']]);
            $user = $req->fetch() ?: null;
        }
    }
    return $user;
}

function exigerConnexion(): array
{
    $user = utilisateur();
    if ($user === null) {
        header('Location: /connexion.php');
        exit;
    }
    return $user;
}

function exigerAdmin(): array
{
    $user = exigerConnexion();
    if ($user['role'] !== 'admin') {
        http_response_code(403);    // connecté mais pas admin : accès refusé
        exit('Accès réservé aux administrateurs.');
    }
    return $user;
}

function connecter(int $userId): void
{
    demarrerSession();
    session_regenerate_id(true);    // nouvel identifiant de session : empêche la "fixation de session"
    $_SESSION['user_id'] = $userId;
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$userId]);
}

// --- Anti brute force ---
// Max 5 échecs en 15 minutes par adresse IP. Les tentatives sont notées dans login_logs.
const MAX_ECHECS = 5;

function tropDeTentatives(string $ip): bool
{
    $req = db()->prepare('SELECT COUNT(*) FROM login_logs
                          WHERE ip = ? AND succes = 0 AND created_at > NOW() - INTERVAL 15 MINUTE');
    $req->execute([$ip]);
    return (int) $req->fetchColumn() >= MAX_ECHECS;
}

function noterTentative(string $email, string $ip, bool $succes): void
{
    db()->prepare('INSERT INTO login_logs (email_tente, ip, succes) VALUES (?, ?, ?)')
        ->execute([mb_substr($email, 0, 255), $ip, (int) $succes]);
}

// --- Règles du mot de passe (les mêmes que celles affichées sous le champ) ---
function erreursMotDePasse(string $mdp): array
{
    $erreurs = [];
    if (mb_strlen($mdp) < 12)          $erreurs[] = 'au moins 12 caractères';
    if (!preg_match('/[A-Z]/', $mdp)) $erreurs[] = 'une majuscule';
    if (!preg_match('/[a-z]/', $mdp)) $erreurs[] = 'une minuscule';
    if (!preg_match('/\d/', $mdp))    $erreurs[] = 'un chiffre';
    return $erreurs;
}
