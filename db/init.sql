-- ParkAngers : schéma de la base de données
-- Exécuté automatiquement par MySQL au tout premier lancement du conteneur.

SET NAMES utf8mb4;

-- Utilisateurs (RGPD : seulement e-mail + mot de passe haché, rien d'autre)
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,              -- résultat de password_hash(), jamais le mot de passe
    role          ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at DATETIME NULL                       -- sert à supprimer les comptes inactifs depuis 2 ans
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tous les parkings : ceux avec capteurs (open data) ET ceux sans (importés d'OSM / ajoutés par l'admin)
CREATE TABLE parkings (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    opendata_id   VARCHAR(100) NULL UNIQUE,           -- lien avec le JSON temps réel ; NULL = pas de capteur
    nom           VARCHAR(150) NOT NULL,
    adresse       VARCHAR(255) NULL,
    latitude      DECIMAL(9,6) NOT NULL,
    longitude     DECIMAL(9,6) NOT NULL,
    capacite      SMALLINT UNSIGNED NULL,             -- nombre total de places si connu
    places_pmr    SMALLINT UNSIGNED NULL,
    ouvert_24h    BOOLEAN NOT NULL DEFAULT FALSE,
    heure_ouverture TIME NULL,                        -- ignoré si ouvert_24h
    heure_fermeture TIME NULL,
    ferme_dimanche  BOOLEAN NOT NULL DEFAULT FALSE,   -- fermé le dimanche
    dim_ouverture   TIME NULL,                        -- horaires du dimanche si différents (NULL = comme la semaine)
    dim_fermeture   TIME NULL,
    gratuit       BOOLEAN NOT NULL DEFAULT FALSE,
    tarifs        VARCHAR(500) NULL,                  -- une ligne par tarif, ex : "1re heure : Gratuit" (NULL = inconnus)
    infos         VARCHAR(500) NULL                   -- ex : "fermé le dimanche à 15h"
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Fermetures exceptionnelles saisies par l'admin (marché, événement…)
CREATE TABLE fermetures (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parking_id  INT UNSIGNED NOT NULL,
    debut       DATETIME NOT NULL,
    fin         DATETIME NOT NULL,
    motif       VARCHAR(255) NOT NULL,
    FOREIGN KEY (parking_id) REFERENCES parkings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Favoris : un utilisateur <-> plusieurs parkings
CREATE TABLE favoris (
    user_id    INT UNSIGNED NOT NULL,
    parking_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, parking_id),
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,   -- compte supprimé => favoris supprimés
    FOREIGN KEY (parking_id) REFERENCES parkings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Journal des connexions (sécurité : détecter le brute force). Conservé 6 mois.
CREATE TABLE login_logs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email_tente VARCHAR(255) NOT NULL,
    ip          VARCHAR(45) NOT NULL,                 -- 45 = taille max d'une IPv6
    succes      BOOLEAN NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Les parkings sont chargés par db/02-parkings.sql (généré depuis OpenStreetMap).
