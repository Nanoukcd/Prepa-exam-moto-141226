# Runbook : présenter le projet (démonstration et soutenance)

À utiliser **juste avant et pendant** la présentation du projet au prof. Durée visée : **10 minutes**.

- Pour comprendre les notions derrière chaque étape, renvois vers [GUIDE_COMPLET.md](GUIDE_COMPLET.md).
- Pour les questions types de l'examen, voir la partie 7 du guide.

## 1. Avant de commencer

### Prérequis

- [ ] MAMP est ouvert, **Apache et MySQL au vert**.
- [ ] La base a été importée **dans l'ordre** : `01_schema.sql`, `02_vues.sql`, `03_donnees.sql` (phpMyAdmin → *Importer*, sans base sélectionnée).
- [ ] Dans `app/config/config.php`, le port (`8889` par défaut) et le mot de passe (`root` par défaut) correspondent à MAMP.
- [ ] L'application est lancée : <http://localhost:8080> (serveur PHP de MAMP, voir la partie 5 du guide) ou <http://localhost:8888/tp-coop-moto/public/> (Apache de MAMP).
- [ ] Onglets prêts : l'application, phpMyAdmin, et ton éditeur de code ouvert sur le dossier du projet.
- [ ] Les schémas de [TABLES.md](TABLES.md) sont ouverts (Obsidian les affiche).

### Vérification de 30 secondes

Ouvre l'accueil : tu dois voir la liste du **5 décembre 2026** (M1, Rakoto, 8 km, recette 60 000). Si oui, tout est prêt. Sinon, voir la section 4.

## 2. Le déroulé, étape par étape

| # | Durée | Action | Tu dois voir | Ce que tu dis |
| --- | --- | --- | --- | --- |
| 1 | 1 min | Accueil, choisir le jour **2026-12-01** | M1 / Rakoto / 14 km / 60 000 / 10 000 ; M2 / Rabe / 10 km / 30 000 / 6 000 | « Les deux tournées de Rakoto sont regroupées : 8 + 6 = 14 km. C'est un `GROUP BY` sur le jour, la moto et le livreur. » |
| 2 | 1 min | Page **Bénéfices** | M1 138 000 ; M2 56 000 ; **M3 0** ; par jour 74 000 / 67 000 / 53 000 ; plus rentables du 1ᵉʳ déc. : T1 **et** T2 | « M3 apparaît avec 0 grâce au `LEFT JOIN`. Les deux tournées ex æquo sortent car je compare au maximum du jour. » |
| 3 | 1 min | Page **Pannes**, date **2026-12-02**, puis **2026-12-06**, puis **2026-12-07** | M1, M2 ; M1, M2 ; M1, M2, M3 | « Les bornes de la panne sont incluses : M3 est indisponible du 2 au 6. » |
| 4 | 30 s | Même page, mois **2026-12** | M1 0 % ; M2 8 % ; M3 20 % | « Jours de panne divisés par 25 : 5 ÷ 25 = 20 %. » |
| 5 | 1 min | Page **Salaires** | 15 000 ; 2 400 ; 3 200 ; 10 000 ; 18 000 | « Rakoto : 60 000 en deux tournées, comparé au minimum 50 000 : 25 %. Le 2 décembre, 40 000 égale le minimum, donc 25 % : l'énoncé dit ≥. » |
| 6 | 1 min | Page **+ Tournée** : Rakoto, M1, trajet 1, du **2026-12-01 08:30** au **09:30**, recette 1000, carburant 100 | Bandeau rouge « Cette moto a déjà une tournée sur ce créneau » | « Le contrôle de chevauchement est dans `TourneeModel::ajouter`. La base ne peut pas le faire seule, car il compare plusieurs lignes. » |
| 7 | 1 min | Même formulaire : Rakoto, M1, trajet 1, du **2026-12-08 08:00** au **09:00**, recette **45000**, carburant **5000** | Retour à l'accueil, bandeau vert « Tournée enregistrée » | « Je n'ai saisi que des faits : pas de km, pas de bénéfice, tout se calcule. » |
| 8 | 1 min | Page **Salaires** : nouveaux pourcentages à partir du **2026-12-03** (40 / 20) | Bandeau rouge « des tournées existent déjà à partir de cette date » | « Je refuse de toucher au passé : sinon des salaires déjà calculés changeraient. » |
| 9 | 1 min | Mêmes pourcentages, à partir du **2026-12-20** | Bandeau vert ; **les salaires du 1ᵉʳ, 2, 5 et 8 déc. n'ont pas changé** (la ligne du 8 déc. : 45 000 < 50 000, taux 10 %, salaire 4 500) | « J'ajoute une ligne datée au lieu d'écraser. Pour un jour donné, je prends la ligne la plus récente qui reste avant ce jour. » |
| 10 | 1 min | Page **Pannes** : panne de M1 à partir du **2026-12-12**, sans date de fin, puis la terminer au **2026-12-14** | « Panne enregistrée », puis « Panne terminée » ; taux de décembre M1 = **12 %** (3 jours) | « Une panne sans fin est en cours. Elle compte jusqu'à aujourd'hui tant qu'on ne la termine pas. » |

> Les étapes 7, 9 et 10 **modifient** la base. Après la démonstration, remets-la à zéro (section 3).

## 3. Après la démonstration : remise à zéro (rollback)

Pour retrouver l'état initial, réimporte dans phpMyAdmin, **dans l'ordre** : `01_schema.sql` (qui supprime et recrée la base), `02_vues.sql`, `03_donnees.sql`.

Vérification : la table `tournee` contient **6** lignes et la table `panne` **2** lignes.

## 4. Si ça ne marche pas

| Symptôme | Cause probable | Action immédiate |
| --- | --- | --- |
| `Connection refused` | MySQL de MAMP éteint, ou mauvais port | Voyant MySQL au vert ? Port de `config.php` = port de MAMP ? |
| `Access denied` | Mauvais mot de passe | Corriger `db_pass` dans `config.php` |
| `Unknown database` | Base non importée | Importer `01`, `02`, `03` dans l'ordre |
| `Table ... doesn't exist` | Import incomplet | Refaire l'import complet |
| Page blanche | Erreur PHP masquée | Ajouter `ini_set('display_errors', '1');` en haut de `public/index.php` |
| Pages autres que l'accueil : « Not Found » (Apache de MAMP) | `.htaccess` non pris en compte | Lancer avec le serveur PHP (partie 5 du guide, option A) |
| Les chiffres ne ressemblent pas à ce runbook | Base modifiée par une démo précédente | Remise à zéro (section 3) |

**Escalade :** relire [GUIDE_COMPLET.md](GUIDE_COMPLET.md), partie 6.6 (déboguer) ; demander à ton binôme ; en dernier, noter le **message d'erreur exact** avant de demander de l'aide au prof.

## 5. Montrer le code (2 minutes)

Si on te demande « où est-ce fait ? », suis **un seul parcours** sans te perdre. Exemple pour la page Bénéfices :

1. `app/config/routes.php` : « la route `GET /benefices` appelle `TourneeController::benefices` ».
2. `app/Controllers/TourneeController.php` : « le contrôleur crée le modèle et demande les données ; il n'écrit pas de SQL ».
3. `app/Models/TourneeModel.php` : « ici se trouve la requête, avec le `LEFT JOIN` et le `GROUP BY` ».
4. `app/views/benefices.php` : « la vue affiche les données, et `e()` protège l'affichage ».

Le schéma de ce parcours est dans [FLUX_APPLICATION.md](FLUX_APPLICATION.md), section 4.

## 6. Montrer le schéma (1 minute)

Ouvre le schéma de la section 1 de [TABLES.md](TABLES.md) et dis :

1. « `tournee` est la table centrale : une ligne = qui, avec quelle moto, quel trajet, quand, combien. »
2. « `trajet` est une table de liaison : la distance dépend du couple dépôt-zone. C'est un many-to-many. »
3. « `tournee` joue aussi le rôle de table de liaison entre moto et livreur. »
4. « `versement_min` et `param_salaire` gardent l'historique par date d'effet. »

## 7. Questions probables : où trouver la réponse

| Question | Réponse courte | Où la retrouver |
| --- | --- | --- |
| Pourquoi une table `trajet` ? | La distance dépend du couple dépôt-zone | Guide 2.4, [TABLES.md](TABLES.md) 3.1 |
| Pourquoi pas de table `moto_livreur` ? | `tournee` contient déjà le lien | Guide 2.4 |
| Comment gardez-vous les anciens salaires ? | Historique par date d'effet, jamais d'écrasement | Guide 2.5 et 3.7 |
| `JOIN` ou `LEFT JOIN` ? | `LEFT JOIN` garde la table de gauche, ex. M3 sans tournée | Guide 3.2 |
| `WHERE` ou `HAVING` ? | Avant ou après le regroupement | Guide 6.7 (exercice 4) |
| Pourquoi les requêtes préparées ? | Contre l'injection SQL | Guide 4.7 |
| Où est la règle « pas de chevauchement » ? | `TourneeModel::ajouter` | [FLUX_APPLICATION.md](FLUX_APPLICATION.md) 5.2 |
| Que se passe-t-il si le prof change l'énoncé ? | Voir le tableau « où modifier » | Guide 7.2 |
