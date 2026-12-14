-- =====================================================================
-- 01_schema.sql : création de la base et des tables
-- Compatible MySQL 8.0.16+ (les CHECK sont ignorés avant) et MariaDB 10.5+
-- =====================================================================
DROP DATABASE IF EXISTS coop_livraison;
CREATE DATABASE coop_livraison CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE coop_livraison;

-- Lieux de départ et de livraison
CREATE TABLE depot (
    id_depot INT AUTO_INCREMENT PRIMARY KEY,
    nom      VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE zone (
    id_zone INT AUTO_INCREMENT PRIMARY KEY,
    nom     VARCHAR(100) NOT NULL UNIQUE
);

-- TABLE DE LIAISON many-to-many depot <-> zone.
-- La distance dépend du COUPLE (dépôt, zone) : elle ne peut être ni dans depot, ni dans zone.
CREATE TABLE trajet (
    id_trajet   INT AUTO_INCREMENT PRIMARY KEY,
    id_depot    INT NOT NULL,
    id_zone     INT NOT NULL,
    distance_km DECIMAL(6,2) NOT NULL CHECK (distance_km > 0),  -- distance d'une tournée complète (aller + retour)
    UNIQUE (id_depot, id_zone),                                  -- un couple n'existe qu'une fois
    FOREIGN KEY (id_depot) REFERENCES depot(id_depot),
    FOREIGN KEY (id_zone)  REFERENCES zone(id_zone)
);

CREATE TABLE moto (
    id_moto         INT AUTO_INCREMENT PRIMARY KEY,
    immatriculation VARCHAR(20) NOT NULL UNIQUE
);

CREATE TABLE livreur (
    id_livreur INT AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL
);

-- TABLE CENTRALE : une ligne = une tournée.
-- Elle relie une moto, un livreur et un trajet : c'est ici que se matérialise le
-- many-to-many moto <-> livreur (un livreur change de moto d'un jour à l'autre).
CREATE TABLE tournee (
    id_tournee INT AUTO_INCREMENT PRIMARY KEY,
    id_moto    INT NOT NULL,
    id_livreur INT NOT NULL,
    id_trajet  INT NOT NULL,
    date_debut DATETIME NOT NULL,
    date_fin   DATETIME NOT NULL,
    recette    DECIMAL(12,2) NOT NULL CHECK (recette >= 0),
    carburant  DECIMAL(12,2) NOT NULL CHECK (carburant >= 0),
    CHECK (date_fin > date_debut),
    FOREIGN KEY (id_moto)    REFERENCES moto(id_moto),
    FOREIGN KEY (id_livreur) REFERENCES livreur(id_livreur),
    FOREIGN KEY (id_trajet)  REFERENCES trajet(id_trajet)
);

-- Périodes d'indisponibilité. date_fin NULL = panne en cours.
-- Type DATE (pas DATETIME) : on raisonne en jours entiers.
CREATE TABLE panne (
    id_panne   INT AUTO_INCREMENT PRIMARY KEY,
    id_moto    INT NOT NULL,
    date_debut DATE NOT NULL,
    date_fin   DATE NULL,
    CHECK (date_fin IS NULL OR date_fin >= date_debut),
    FOREIGN KEY (id_moto) REFERENCES moto(id_moto)
);

-- Versement minimum par moto, avec historique : on AJOUTE une ligne pour changer la valeur.
-- La valeur applicable un jour J = la ligne de date_debut la plus récente <= J.
CREATE TABLE versement_min (
    id_moto    INT NOT NULL,
    date_debut DATE NOT NULL,
    montant    DECIMAL(12,2) NOT NULL CHECK (montant >= 0),
    PRIMARY KEY (id_moto, date_debut),
    FOREIGN KEY (id_moto) REFERENCES moto(id_moto)
);

-- Pourcentages du salaire (25 % / 8 %), avec historique, même principe.
CREATE TABLE param_salaire (
    date_debut DATE PRIMARY KEY,
    taux_haut  DECIMAL(5,4) NOT NULL,   -- si versement >= minimum (ex. 0.2500)
    taux_bas   DECIMAL(5,4) NOT NULL    -- si versement <  minimum (ex. 0.0800)
);
