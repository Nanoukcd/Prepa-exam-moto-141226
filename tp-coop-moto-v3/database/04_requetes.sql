-- =====================================================================
-- 04_requetes.sql : toutes les requêtes demandées par le TP
-- (à exécuter après 01_schema, 02_vues et 03_donnees)
-- Les variables @jour et @debut_mois se changent en tête de fichier.
-- =====================================================================
USE coop_livraison;
SET @jour       = '2026-12-02';
SET @debut_mois = '2026-12-01';
SET @fin_mois   = LAST_DAY(@debut_mois);

-- ---------------------------------------------------------------------
-- Q1. Liste par jour : moto, livreur, km, recette, carburant
-- ---------------------------------------------------------------------
SELECT DATE(t.date_debut)  AS jour,
       m.immatriculation   AS moto,
       l.nom               AS livreur,
       SUM(tr.distance_km) AS km_effectues,
       SUM(t.recette)      AS recette,
       SUM(t.carburant)    AS carburant
FROM tournee t
JOIN moto    m  ON m.id_moto    = t.id_moto
JOIN livreur l  ON l.id_livreur = t.id_livreur
JOIN trajet  tr ON tr.id_trajet = t.id_trajet
GROUP BY DATE(t.date_debut), m.id_moto, m.immatriculation, l.id_livreur, l.nom
ORDER BY jour, moto;

-- ---------------------------------------------------------------------
-- Q2. Bénéfice total par moto (LEFT JOIN : une moto sans tournée apparaît avec 0)
-- ---------------------------------------------------------------------
SELECT m.immatriculation AS moto,
       COALESCE(SUM(t.recette - t.carburant), 0) AS benefice
FROM moto m
LEFT JOIN tournee t ON t.id_moto = m.id_moto
GROUP BY m.id_moto, m.immatriculation
ORDER BY m.immatriculation;

-- ---------------------------------------------------------------------
-- Q3. Bénéfice total par jour
-- ---------------------------------------------------------------------
SELECT DATE(date_debut) AS jour, SUM(recette - carburant) AS benefice
FROM tournee
GROUP BY DATE(date_debut)
ORDER BY jour;

-- ---------------------------------------------------------------------
-- Q4. Tournées les plus rentables de chaque jour (ex æquo conservés)
--     On garde les tournées dont le bénéfice = le maximum du jour (vues de 02_vues.sql).
-- ---------------------------------------------------------------------
SELECT b.jour, b.id_tournee, m.immatriculation AS moto, l.nom AS livreur, b.benefice
FROM v_benefice_tournee b
JOIN v_benefice_max_jour mx ON mx.jour = b.jour AND mx.benefice_max = b.benefice
JOIN moto    m ON m.id_moto    = b.id_moto
JOIN livreur l ON l.id_livreur = b.id_livreur
ORDER BY b.jour, b.id_tournee;

-- ---------------------------------------------------------------------
-- Q5. Motos disponibles à une date
--     On cherche les pannes qui couvrent la date (LEFT JOIN), puis on garde les motos
--     pour lesquelles on n'en a trouvé AUCUNE (p.id_panne IS NULL).
--     date_fin NULL = panne toujours en cours.
-- ---------------------------------------------------------------------
SELECT m.immatriculation AS moto_disponible
FROM moto m
LEFT JOIN panne p
       ON p.id_moto = m.id_moto
      AND p.date_debut <= @jour
      AND (p.date_fin IS NULL OR p.date_fin >= @jour)
WHERE p.id_panne IS NULL
ORDER BY m.immatriculation;

-- ---------------------------------------------------------------------
-- Q6. Taux de pannes du mois, en % (25 jours de travail par mois)
--     jours de panne dans le mois = DATEDIFF(fin utile, début utile) + 1
--     début utile = GREATEST(début de panne, début du mois)
--     fin utile   = LEAST(fin de panne ou aujourd'hui si en cours, fin du mois)
-- ---------------------------------------------------------------------
SELECT m.immatriculation AS moto,
       LEAST(100, COALESCE(SUM(
           DATEDIFF(LEAST(COALESCE(p.date_fin, CURDATE()), @fin_mois),
                    GREATEST(p.date_debut, @debut_mois)) + 1
       ), 0) / 25 * 100) AS taux_panne_pct
FROM moto m
LEFT JOIN panne p
       ON p.id_moto = m.id_moto
      AND p.date_debut <= @fin_mois
      AND COALESCE(p.date_fin, CURDATE()) >= @debut_mois
GROUP BY m.id_moto, m.immatriculation
ORDER BY m.immatriculation;

-- ---------------------------------------------------------------------
-- Q7. Salaire journalier de chaque livreur (tout le travail est fait par les vues)
-- ---------------------------------------------------------------------
SELECT s.jour, l.nom AS livreur, m.immatriculation AS moto,
       s.versement, s.minimum, s.taux, s.salaire
FROM v_salaire_jour s
JOIN livreur l ON l.id_livreur = s.id_livreur
JOIN moto    m ON m.id_moto    = s.id_moto
ORDER BY s.jour, l.nom;
