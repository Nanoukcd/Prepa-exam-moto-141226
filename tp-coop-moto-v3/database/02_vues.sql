-- =====================================================================
-- 02_vues.sql : les vues du projet
-- Une vue = une requête enregistrée sous un nom, qu'on réutilise ensuite comme une table.
-- On les utilise pour découper les calculs difficiles en petites étapes lisibles.
-- =====================================================================
USE coop_livraison;

-- ---------------------------------------------------------------------
-- Étape A : bénéfice de chaque tournée, puis meilleur bénéfice de chaque jour
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_benefice_tournee AS
SELECT t.id_tournee, t.id_moto, t.id_livreur,
       DATE(t.date_debut)       AS jour,
       t.recette - t.carburant  AS benefice
FROM tournee t;

CREATE OR REPLACE VIEW v_benefice_max_jour AS
SELECT jour, MAX(benefice) AS benefice_max
FROM v_benefice_tournee
GROUP BY jour;

-- ---------------------------------------------------------------------
-- Étape B : versement = total des recettes par livreur, moto et jour
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_versement_jour AS
SELECT id_livreur, id_moto, DATE(date_debut) AS jour, SUM(recette) AS versement
FROM tournee
GROUP BY id_livreur, id_moto, DATE(date_debut);

-- ---------------------------------------------------------------------
-- Étape C : quelle ligne de versement_min / param_salaire était EN VIGUEUR chaque jour ?
-- Réponse : parmi les lignes dont date_debut <= jour, la plus récente (MAX de date_debut).
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_min_effet AS
SELECT v.id_moto, v.jour, MAX(x.date_debut) AS date_effet
FROM v_versement_jour v
JOIN versement_min x ON x.id_moto = v.id_moto AND x.date_debut <= v.jour
GROUP BY v.id_moto, v.jour;

CREATE OR REPLACE VIEW v_taux_effet AS
SELECT v.jour, MAX(p.date_debut) AS date_effet
FROM v_versement_jour v
JOIN param_salaire p ON p.date_debut <= v.jour
GROUP BY v.jour;

-- ---------------------------------------------------------------------
-- Étape D : le salaire. On retrouve le minimum et les taux en vigueur (LEFT JOIN :
-- si rien n'est défini on garde la ligne, avec NULL), puis CASE WHEN choisit le taux.
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_salaire_jour AS
SELECT v.jour, v.id_livreur, v.id_moto, v.versement,
       vm.montant AS minimum,
       CASE WHEN vm.montant IS NULL OR ps.taux_haut IS NULL THEN NULL
            WHEN v.versement >= vm.montant THEN ps.taux_haut
            ELSE ps.taux_bas END AS taux,
       CASE WHEN vm.montant IS NULL OR ps.taux_haut IS NULL THEN NULL
            WHEN v.versement >= vm.montant THEN v.versement * ps.taux_haut
            ELSE v.versement * ps.taux_bas END AS salaire
FROM v_versement_jour v
LEFT JOIN v_min_effet     me ON me.id_moto = v.id_moto AND me.jour = v.jour
LEFT JOIN versement_min   vm ON vm.id_moto = me.id_moto AND vm.date_debut = me.date_effet
LEFT JOIN v_taux_effet    te ON te.jour = v.jour
LEFT JOIN param_salaire   ps ON ps.date_debut = te.date_effet;
