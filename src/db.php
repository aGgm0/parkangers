<?php
// Connexion unique à MySQL avec PDO.
// On utilisera TOUJOURS des requêtes préparées ($pdo->prepare + execute) => protège des injections SQL.

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;               // "static" : on ne se connecte qu'une fois par requête
    if ($pdo === null) {
        $dsn = 'mysql:host=' . config('DB_HOST', 'db')
             . ';dbname=' . config('MYSQL_DATABASE')
             . ';charset=utf8mb4';
        $pdo = new PDO($dsn, config('MYSQL_USER'), config('MYSQL_PASSWORD'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // une erreur SQL = une exception
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // résultats en tableaux ['nom' => ...]
            PDO::ATTR_EMULATE_PREPARES   => false,                   // vraies requêtes préparées côté MySQL
        ]);
    }
    return $pdo;
}
