-- =====================================================================
-- 03_donnees.sql : données de test (résultats attendus : docs/VERIFICATION.md)
-- =====================================================================
USE coop_livraison;

INSERT INTO depot (id_depot, nom) VALUES (1,'Ankorondrano'), (2,'Anosizato');
INSERT INTO zone  (id_zone,  nom) VALUES (1,'Analakely'),    (2,'Ivandry'),    (3,'Ambohijatovo'),    (4,'Andrahavoangy');

-- distance (km) d'une tournée complète, selon le couple dépôt / zone
INSERT INTO trajet (id_trajet, id_depot, id_zone, distance_km) VALUES
 (1,1,1,8), (2,1,2,6), (3,2,1,10), (4,2,2,14);

INSERT INTO moto    (id_moto, immatriculation) VALUES (1,'M1'), (2,'M2'), (3,'M3'), (4,'M4');
INSERT INTO livreur (id_livreur, nom)          VALUES (1,'Rakoto'), (2,'Rabe'), (3,'Andry'), (4,'Hanta');

INSERT INTO versement_min (id_moto, date_debut, montant) VALUES
 (1,'2026-12-01',50000), (2,'2026-12-01',40000), (3,'2026-12-01',40000);

-- 25 % / 8 % jusqu'au 4 décembre, puis 30 % / 10 % à partir du 5 décembre
INSERT INTO param_salaire (date_debut, taux_haut, taux_bas) VALUES
 ('2026-01-01',0.25,0.08), ('2026-12-05',0.30,0.10);

INSERT INTO tournee (id_moto,id_livreur,id_trajet,date_debut,date_fin,recette,carburant) VALUES
 (1,1,1,'2026-12-01 08:00','2026-12-01 09:00',30000,5000),   -- T1  M1 Rakoto
 (1,1,2,'2026-12-01 10:00','2026-12-01 11:00',30000,5000),   -- T2  M1 Rakoto (2e tournée du jour)
 (2,2,3,'2026-12-01 08:00','2026-12-01 09:00',30000,6000),   -- T3  M2 Rabe
 (1,2,1,'2026-12-02 08:00','2026-12-02 09:00',40000,5000),   -- T4  M1 Rabe (a changé de moto)
 (2,1,4,'2026-12-02 08:00','2026-12-02 09:30',40000,8000),   -- T5  M2 Rakoto (versement = minimum)
 (1,1,1,'2026-12-05 08:00','2026-12-05 09:00',60000,7000);   -- T6  M1 Rakoto (nouveaux taux)

INSERT INTO panne (id_moto, date_debut, date_fin) VALUES
 (3,'2026-12-02','2026-12-06'),   -- 5 jours -> 20 % de décembre
 (2,'2026-12-10','2026-12-11'),   -- 2 jours ->  8 % de décembre
 (4,'2026-11-28','2026-12-03'); --panne qui chevauche 2 mois
