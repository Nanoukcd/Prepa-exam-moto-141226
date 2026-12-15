# Architecture

## Contexte et objectifs

La coopérative a plusieurs motos et plusieurs livreurs. Un livreur change de moto d'un jour à l'autre, jamais en cours de tournée. Une tournée est un aller d'un dépôt vers une zone, puis le retour. La base doit permettre de calculer : liste journalière, bénéfices, tournées les plus rentables, disponibilité et taux de panne des motos, salaires, avec des pourcentages modifiables sans fausser le passé.

Principe directeur : **on stocke les faits, on calcule le reste**. Les km, bénéfices, taux de panne et salaires ne sont jamais enregistrés : ils se déduisent des tables par requête. Une correction de saisie se répercute donc partout.

## Schéma de la base

```mermaid
erDiagram
    depot   ||--o{ trajet  : "part de"
    zone    ||--o{ trajet  : "dessert"
    trajet  ||--o{ tournee : "parcouru par"
    moto    ||--o{ tournee : "effectue"
    livreur ||--o{ tournee : "conduit"
    moto    ||--o{ panne   : "subit"
    moto    ||--o{ versement_min : "a un minimum"

    depot   { int id_depot PK  string nom }
    zone    { int id_zone PK  string nom }
    trajet  { int id_trajet PK  int id_depot FK  int id_zone FK  decimal distance_km }
    moto    { int id_moto PK  string immatriculation }
    livreur { int id_livreur PK  string nom }
    tournee { int id_tournee PK  int id_moto FK  int id_livreur FK  int id_trajet FK  datetime date_debut  datetime date_fin  decimal recette  decimal carburant }
    panne   { int id_panne PK  int id_moto FK  date date_debut  date date_fin }
    versement_min { int id_moto PK  date date_debut PK  decimal montant }
    param_salaire { date date_debut PK  decimal taux_haut  decimal taux_bas }
```

`param_salaire` n'a aucune clé étrangère : ce sont des paramètres globaux, retrouvés par la date.

## Les relations et pourquoi

### Many-to-many[^mn] : dépôt ↔ zone, résolu par `trajet`

Un dépôt dessert plusieurs zones, et une zone peut être desservie depuis plusieurs dépôts. La distance dépend **du couple** : Ankorondrano → Analakely (8 km) n'est pas Anosizato → Analakely (10 km). Elle ne peut donc être ni dans `depot` ni dans `zone`. Une table de liaison[^liaison] `trajet(id_depot, id_zone, distance_km)` la porte, avec `UNIQUE (id_depot, id_zone)` pour qu'un couple n'existe qu'une fois. La tournée pointe vers `id_trajet` : un seul champ donne dépôt, zone et distance.

### Many-to-many : moto ↔ livreur, porté par `tournee`

Dans le temps, un livreur utilise plusieurs motos et une moto passe entre plusieurs livreurs. `tournee` joue déjà le rôle de table de liaison, et elle a ses propres données (dates, recette, carburant). Ajouter une table `moto_livreur` répéterait l'information et pourrait la contredire.

La contrainte « pas de changement de moto en cours de tournée » vient du modèle : une ligne de `tournee` a un seul `id_moto` et un seul `id_livreur`.

### Many-to-one et one-to-many

- `tournee` → `moto`, `livreur`, `trajet` : chaque tournée a exactement une moto, un livreur, un trajet (many-to-one).
- `moto` → `panne`, `moto` → `versement_min` : une moto a plusieurs pannes et plusieurs minimums successifs (one-to-many).

## Décisions et compromis

| Décision | Raison | Alternative écartée |
| --- | --- | --- |
| Distance dans `trajet` | Dépend du couple dépôt / zone | Dans `zone` : faux dès qu'un deuxième dépôt existe |
| Pas de table `moto_livreur` | `tournee` contient déjà le lien | Doublon et risque d'incohérence |
| Tout est calculé, rien de dérivé n'est stocké | Une correction se propage seule | Colonnes `benefice`, `salaire` : à resynchroniser |
| Historique par `date_debut` (minimums et taux) | On ajoute une ligne, l'ancienne reste ; valeur applicable = la plus récente ≤ jour | Écraser la valeur : les anciens salaires changeraient |
| `panne.date_fin` nullable | Une panne peut être en cours | Date obligatoire : impossible de saisir une panne ouverte |
| `panne` en `DATE`, `tournee` en `DATETIME` | Les pannes se raisonnent en jours ; les tournées ont une heure | `DATETIME` partout : une panne commencée à 8 h laisserait la moto « disponible » ce jour-là |
| Pas de colonne `statut` sur `moto` | La table `panne` est la source de vérité | Elle pourrait contredire `panne` |

Compromis assumé : le salaire est recalculé à chaque affichage à partir de l'historique. C'est simple et toujours cohérent. Pour une vraie paie, on enregistrerait chaque salaire payé ; le TP ne le demande pas.

### Les vues : des calculs en petites étapes

Les calculs difficiles (meilleure tournée du jour, versement, minimum et taux en vigueur, salaire) sont découpés en **six vues** (`database/02_vues.sql`) qui s'empilent. Chaque vue se vérifie seule, et le code n'utilise que des jointures, des agrégats, des vues et `CASE WHEN`. Le détail est dans la partie 3 de [GUIDE_COMPLET.md](GUIDE_COMPLET.md).

### Protection de l'historique

Un taux ou un minimum ne s'applique qu'à partir de sa `date_debut`. Pour empêcher qu'une saisie modifie des salaires déjà vus, l'application **refuse** d'ajouter une valeur dont la date est antérieure ou égale à une tournée existante (voir `app/Models/SalaireModel.php`).

### Contraintes dans la base et dans l'application

| Dans la base (`CHECK`, `UNIQUE`, clés étrangères) | Dans l'application (`app/Models/`) |
| --- | --- |
| Montants positifs, fin après début, distance > 0, couple dépôt/zone unique, références existantes | Pas de chevauchement de tournées (moto, livreur), pas de tournée pendant une panne, un seul livreur par moto et par jour, pas de pannes qui se chevauchent |

Les `CHECK` ne sont appliqués qu'à partir de MySQL 8.0.16. Les règles de chevauchement ne s'expriment pas simplement en `CHECK` ; elles sont donc dans le code.

## Flux de données

```mermaid
flowchart LR
    N[Navigateur] -->|"GET /benefices"| R["public/index.php<br/>+ app/config/routes.php"]
    R --> C["Contrôleur<br/>TourneeController"]
    C --> M["Modèles<br/>TourneeModel, PanneModel, SalaireModel"]
    M -->|"requêtes préparées"| D[(MySQL<br/>coop_livraison)]
    D --> M
    M --> C
    C -->|"données"| V["Vues<br/>layout + page"]
    V -->|HTML| N
```

Pour une saisie (POST), le contrôleur appelle le modèle, qui valide puis insère ; le contrôleur redirige ensuite vers la page avec un message (`?msg=` ou `?err=`).

[^mn]: **Many-to-many** : plusieurs éléments d'un côté sont liés à plusieurs de l'autre. **One-to-many** et **many-to-one** : « un vers plusieurs », lu dans un sens ou dans l'autre.
[^liaison]: **Table de liaison** : table intermédiaire dont les colonnes sont des clés étrangères (colonnes qui pointent vers la clé primaire, l'identifiant unique, d'une autre table) vers les deux tables à relier.
