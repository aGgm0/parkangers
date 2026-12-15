<?php
// Lit la configuration depuis les variables d'environnement (fichier .env chargé par Docker).
// Avantage : aucun mot de passe écrit dans le code.

function config(string $cle, ?string $defaut = null): ?string
{
    $valeur = getenv($cle);
    return $valeur === false ? $defaut : $valeur;
}
