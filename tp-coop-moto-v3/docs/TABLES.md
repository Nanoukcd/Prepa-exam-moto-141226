# Les tables expliquées, avec schémas

Ce document décrit **chaque table** de la base `coop_livraison` : son rôle, ses colonnes, ses liens, avec des schémas Mermaid[^mermaid] et des lignes réelles du jeu de test.

- Pour le **MCD et le MLD** (méthode Merise) de ces tables, lis [MCD_MLD.md](MCD_MLD.md).
- Pour le **raisonnement** qui mène à ces tables (la méthode, les pourquoi), lis la partie 2 de [GUIDE_COMPLET.md](GUIDE_COMPLET.md).
- Pour **suivre le sujet pas à pas** avec l'état des tables après chaque événement, lis [SUJET_PAR_ETAPES.md](SUJET_PAR_ETAPES.md).
- Le script exact de création est [`database/01_schema.sql`](../database/01_schema.sql).

> **Comment lire les schémas.** Dans les diagrammes « entité-relation », `||--o{` se lit « un (et un seul) à plusieurs (zéro ou plus) ». Exemple : `moto ||--o{ tournee` = « une moto a zéro, une ou plusieurs tournées ; une tournée a exactement une moto ». `PK` = clé primaire[^pk], `FK` = clé étrangère[^fk], `UK` = valeur unique[^uk].

## 1. Vue d'ensemble

```mermaid
erDiagram
    depot ||--o{ trajet : "est le depart de"
    zone ||--o{ trajet : "est desservie par"
    trajet ||--o{ tournee : "est parcouru lors de"
    moto ||--o{ tournee : "effectue"
    livreur ||--o{ tournee : "conduit"
    moto ||--o{ panne : "subit"
    moto ||--o{ versement_min : "a, au fil du temps"

    depot {
        int id_depot PK
        string nom UK
    }
    zone {
        int id_zone PK
        string nom UK
    }
    trajet {
        int id_trajet PK
        int id_depot FK
        int id_zone FK
        decimal distance_km
    }
    moto {
        int id_moto PK
        string immatriculation UK
    }
    livreur {
        int id_livreur PK
        string nom
    }
    tournee {
        int id_tournee PK
        int id_moto FK
        int id_livreur FK
        int id_trajet FK
        datetime date_debut
        datetime date_fin
        decimal recette
        decimal carburant
    }
    panne {
        int id_panne PK
        int id_moto FK
        date date_debut
        date date_fin "NULL = en cours"
    }
    versement_min {
        int id_moto PK, FK
        date date_debut PK
        decimal montant
    }
    param_salaire {
        date date_debut PK
        decimal taux_haut
        decimal taux_bas
    }
```

`param_salaire` est seule : ce sont des valeurs **globales**, qu'on retrouve par la date, sans clé étrangère.

## 2. Les cinq familles de tables

Toutes les tables n'ont pas le même rôle. Les repérer aide à comprendre pourquoi elles sont construites ainsi.

```mermaid
flowchart TB
    subgraph REF["Tables de référence : les 'choses' stables"]
        depot
        zone
        moto
        livreur
    end
    subgraph LIA["Table de liaison : relie deux références"]
        trajet
    end
    subgraph FAIT["Table de faits : ce qui s'est passé"]
        tournee
        panne
    end
    subgraph HIST["Tables d'historique : valeurs qui changent avec le temps"]
        versement_min
        param_salaire
    end
    subgraph VUES["Vues : calculs enregistres"]
        v["6 vues v_..."]
    end
    depot --> trajet
    zone --> trajet
    trajet --> tournee
    moto --> tournee
    livreur --> tournee
    moto --> panne
    moto --> versement_min
    tournee --> v
    versement_min --> v
    param_salaire --> v
```

| Famille | Tables | Particularité |
| --- | --- | --- |
| Référence | `depot`, `zone`, `moto`, `livreur` | Peu de lignes, rarement modifiées. Une fiche par élément du monde réel |
| Liaison | `trajet` | Ne représente pas une chose mais un **couple** (dépôt, zone) ; porte la distance |
| Faits | `tournee`, `panne` | Grossissent chaque jour. On ne les modifie presque jamais, on **en ajoute** |
| Historique | `versement_min`, `param_salaire` | Chaque ligne est valable **à partir d'une date** ; on ajoute, on n'écrase pas |
| Vues | `v_*` | Ne contiennent aucune donnée : elles recalculent à chaque utilisation |

## 3. Les deux many-to-many, en images

### 3.1 Dépôt ↔ Zone, résolu par `trajet`

Chaque flèche est **une ligne** de la table `trajet`. La distance appartient à la flèche, pas aux extrémités.

```mermaid
flowchart LR
    subgraph Depots
        D1["Ankorondrano"]
        D2["Anosizato"]
    end
    subgraph Zones
        Z1["Analakely"]
        Z2["Ivandry"]
    end
    D1 -- "trajet 1 : 8 km" --> Z1
    D1 -- "trajet 2 : 6 km" --> Z2
    D2 -- "trajet 3 : 10 km" --> Z1
    D2 -- "trajet 4 : 14 km" --> Z2
```

Analakely est à 8 km d'Ankorondrano et à 10 km d'Anosizato : impossible de stocker « la » distance de la zone.

### 3.2 Moto ↔ Livreur, résolu par `tournee`

Chaque flèche regroupe des lignes de `tournee`. Les associations changent d'un jour à l'autre.

```mermaid
flowchart LR
    subgraph Livreurs
        L1["Rakoto"]
        L2["Rabe"]
    end
    subgraph Motos
        M1["M1"]
        M2["M2"]
    end
    L1 -- "1 dec. : T1 et T2<br/>5 dec. : T6" --> M1
    L1 -- "2 dec. : T5" --> M2
    L2 -- "1 dec. : T3" --> M2
    L2 -- "2 dec. : T4" --> M1
```

## 4. Fiche de chaque table

Les types : `INT` entier, `DECIMAL(p,s)` décimal (p chiffres dont s après la virgule), `VARCHAR(n)` texte de n caractères maximum, `DATE` jour, `DATETIME` jour et heure.

### 4.1 `depot`

**Rôle :** un lieu de départ et de retour des tournées.

| Colonne | Type | Contraintes | Signification |
| --- | --- | --- | --- |
| `id_depot` | `INT` | clé primaire, numérotation automatique | Identifiant du dépôt |
| `nom` | `VARCHAR(100)` | obligatoire, unique | Nom du dépôt |

| id_depot | nom |
| --- | --- |
| 1 | Ankorondrano |
| 2 | Anosizato |

### 4.2 `zone`

**Rôle :** un quartier de livraison. Mêmes colonnes que `depot` (`id_zone`, `nom`).

| id_zone | nom |
| --- | --- |
| 1 | Analakely |
| 2 | Ivandry |

### 4.3 `trajet`

**Rôle :** un couple (dépôt, zone) avec sa distance. C'est la table de liaison du many-to-many dépôt ↔ zone.

```mermaid
erDiagram
    depot ||--o{ trajet : ""
    zone ||--o{ trajet : ""
    trajet ||--o{ tournee : ""
    trajet {
        int id_trajet PK
        int id_depot FK
        int id_zone FK
        decimal distance_km
    }
```

| Colonne | Type | Contraintes | Signification |
| --- | --- | --- | --- |
| `id_trajet` | `INT` | clé primaire | Identifiant du trajet |
| `id_depot` | `INT` | obligatoire, clé étrangère vers `depot` | Dépôt de départ |
| `id_zone` | `INT` | obligatoire, clé étrangère vers `zone` | Zone livrée |
| `distance_km` | `DECIMAL(6,2)` | obligatoire, `CHECK > 0` | Distance d'une tournée **complète** |
| | | `UNIQUE (id_depot, id_zone)` | Un couple n'existe qu'une fois |

| id_trajet | id_depot | id_zone | distance_km |
| --- | --- | --- | --- |
| 1 | 1 (Ankorondrano) | 1 (Analakely) | 8.00 |
| 2 | 1 (Ankorondrano) | 2 (Ivandry) | 6.00 |
| 3 | 2 (Anosizato) | 1 (Analakely) | 10.00 |
| 4 | 2 (Anosizato) | 2 (Ivandry) | 14.00 |

**Pourquoi `UNIQUE (id_depot, id_zone)` ?** Sans cette contrainte, on pourrait enregistrer deux fois « Ankorondrano → Analakely » avec deux distances différentes, et les kilomètres deviendraient ambigus.

### 4.4 `moto` et `livreur`

**Rôle :** une fiche par moto, une fiche par livreur.

| Table | Colonnes | Contraintes |
| --- | --- | --- |
| `moto` | `id_moto` (clé primaire), `immatriculation` `VARCHAR(20)` | immatriculation obligatoire et **unique** |
| `livreur` | `id_livreur` (clé primaire), `nom` `VARCHAR(100)` | nom obligatoire |

| id_moto | immatriculation | | id_livreur | nom |
| --- | --- | --- | --- | --- |
| 1 | M1 | | 1 | Rakoto |
| 2 | M2 | | 2 | Rabe |
| 3 | M3 | | | |

### 4.5 `tournee`

**Rôle :** la table centrale. Une ligne = une course (un aller-retour) : **qui** (livreur), **avec quoi** (moto), **où** (trajet), **quand** (début, fin), **combien** (recette, carburant).

```mermaid
erDiagram
    moto ||--o{ tournee : ""
    livreur ||--o{ tournee : ""
    trajet ||--o{ tournee : ""
    tournee {
        int id_tournee PK
        int id_moto FK
        int id_livreur FK
        int id_trajet FK
        datetime date_debut
        datetime date_fin
        decimal recette
        decimal carburant
    }
```

| Colonne | Type | Contraintes | Signification |
| --- | --- | --- | --- |
| `id_tournee` | `INT` | clé primaire | Numéro de la tournée |
| `id_moto` | `INT` | obligatoire, clé étrangère vers `moto` | Moto utilisée |
| `id_livreur` | `INT` | obligatoire, clé étrangère vers `livreur` | Livreur au guidon |
| `id_trajet` | `INT` | obligatoire, clé étrangère vers `trajet` | Dépôt, zone et distance |
| `date_debut` | `DATETIME` | obligatoire | Départ (jour **et** heure) |
| `date_fin` | `DATETIME` | obligatoire, `CHECK (date_fin > date_debut)` | Retour |
| `recette` | `DECIMAL(12,2)` | obligatoire, `CHECK >= 0` | Frais de livraison encaissés (Ar) |
| `carburant` | `DECIMAL(12,2)` | obligatoire, `CHECK >= 0` | Essence achetée (Ar) |

| id_tournee | moto | livreur | trajet | date_debut | recette | carburant |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | M1 | Rakoto | 1 | 2026-12-01 08:00 | 30 000 | 5 000 |
| 2 | M1 | Rakoto | 2 | 2026-12-01 10:00 | 30 000 | 5 000 |
| 3 | M2 | Rabe | 3 | 2026-12-01 08:00 | 30 000 | 6 000 |
| 4 | M1 | Rabe | 1 | 2026-12-02 08:00 | 40 000 | 5 000 |
| 5 | M2 | Rakoto | 4 | 2026-12-02 08:00 | 40 000 | 8 000 |
| 6 | M1 | Rakoto | 1 | 2026-12-05 08:00 | 60 000 | 7 000 |

**Ce qu'on ne stocke volontairement pas :** les km (ils sont dans `trajet`), le bénéfice et le salaire (ils se calculent). Une correction de saisie se répercute ainsi partout.

**La règle « pas de changement de moto en cours de tournée »** est garantie par la structure : une ligne n'a qu'un `id_moto` et qu'un `id_livreur`.

### 4.6 `panne`

**Rôle :** une période pendant laquelle une moto est inutilisable.

```mermaid
erDiagram
    moto ||--o{ panne : "subit"
    panne {
        int id_panne PK
        int id_moto FK
        date date_debut
        date date_fin "NULL = en cours"
    }
```

| Colonne | Type | Contraintes | Signification |
| --- | --- | --- | --- |
| `id_panne` | `INT` | clé primaire | Numéro de la panne |
| `id_moto` | `INT` | obligatoire, clé étrangère vers `moto` | Moto en panne |
| `date_debut` | `DATE` | obligatoire | Premier jour de panne (inclus) |
| `date_fin` | `DATE` | **peut être `NULL`**, `CHECK (date_fin IS NULL OR date_fin >= date_debut)` | Dernier jour de panne (inclus) ; `NULL` = panne encore en cours |

| id_panne | moto | date_debut | date_fin | Durée |
| --- | --- | --- | --- | --- |
| 1 | M3 | 2026-12-02 | 2026-12-06 | 5 jours |
| 2 | M2 | 2026-12-10 | 2026-12-11 | 2 jours |

**Pourquoi `DATE` et pas `DATETIME` ?** Une panne se raisonne en jours entiers. Avec des heures, une panne commencée le 5 à 8 h ne couvrirait pas « le 5 décembre à 00:00 » pour l'ordinateur, et la moto semblerait libre ce jour-là.

### 4.7 `versement_min`

**Rôle :** le versement minimum d'une moto, avec son **historique**. Chaque ligne signifie « à partir de cette date, le minimum de cette moto est de ce montant ».

```mermaid
erDiagram
    moto ||--o{ versement_min : "a, au fil du temps"
    versement_min {
        int id_moto PK, FK
        date date_debut PK
        decimal montant
    }
```

| Colonne | Type | Contraintes | Signification |
| --- | --- | --- | --- |
| `id_moto` | `INT` | clé primaire (1ʳᵉ partie), clé étrangère vers `moto` | La moto concernée |
| `date_debut` | `DATE` | clé primaire (2ᵉ partie) | Date à partir de laquelle ce montant s'applique |
| `montant` | `DECIMAL(12,2)` | obligatoire, `CHECK >= 0` | Versement minimum (Ar) |

La **clé primaire est composée** de deux colonnes : une moto ne peut pas avoir deux minimums à la même date, mais elle peut en avoir plusieurs à des dates différentes.

| id_moto | date_debut | montant |
| --- | --- | --- |
| 1 (M1) | 2026-12-01 | 50 000 |
| 2 (M2) | 2026-12-01 | 40 000 |
| 3 (M3) | 2026-12-01 | 40 000 |

### 4.8 `param_salaire`

**Rôle :** les deux pourcentages de salaire, avec historique. Pas de clé étrangère : valeurs globales.

| Colonne | Type | Contraintes | Signification |
| --- | --- | --- | --- |
| `date_debut` | `DATE` | clé primaire | Date à partir de laquelle ces taux s'appliquent |
| `taux_haut` | `DECIMAL(5,4)` | obligatoire | Taux si versement ≥ minimum (0.2500 = 25 %) |
| `taux_bas` | `DECIMAL(5,4)` | obligatoire | Taux si versement < minimum (0.0800 = 8 %) |

| date_debut | taux_haut | taux_bas |
| --- | --- | --- |
| 2026-01-01 | 0.2500 | 0.0800 |
| 2026-12-05 | 0.3000 | 0.1000 |

## 5. L'historique dans le temps

Pour un jour J, la valeur en vigueur est la ligne de `date_debut` **la plus récente parmi celles ≤ J**.

```mermaid
gantt
    title Valeurs en vigueur en décembre 2026
    dateFormat YYYY-MM-DD
    axisFormat %d
    section Taux de salaire
    25 pour cent et 8 pour cent (ligne du 01-01) :t1, 2026-12-01, 4d
    30 pour cent et 10 pour cent (ligne du 12-05) :t2, 2026-12-05, 27d
    section Minimum de M1
    50 000 Ar (ligne du 12-01) :m1, 2026-12-01, 31d
```

Le 4 décembre, la dernière ligne ≤ 4 déc. est celle du 1ᵉʳ janvier : 25 %. Le 5 décembre, c'est celle du 5 décembre : 30 %. Ajouter une ligne ne modifie donc jamais le passé.

Les pannes et les tournées sur le même calendrier :

```mermaid
gantt
    title Pannes et tournées, décembre 2026
    dateFormat YYYY-MM-DD
    axisFormat %d
    section Pannes
    M3 en panne (5 jours) :crit, p1, 2026-12-02, 5d
    M2 en panne (2 jours) :crit, p2, 2026-12-10, 2d
    section Tournées
    T1 T2 T3 (1 dec.) :a1, 2026-12-01, 1d
    T4 T5 (2 dec.) :a2, 2026-12-02, 1d
    T6 (5 dec.) :a3, 2026-12-05, 1d
```

## 6. Les vues

Les vues ne contiennent **aucune donnée** : ce sont des requêtes enregistrées, qui s'empilent comme des briques.

```mermaid
flowchart BT
    tournee --> v_benefice_tournee
    v_benefice_tournee --> v_benefice_max_jour
    tournee --> v_versement_jour
    v_versement_jour --> v_min_effet
    versement_min --> v_min_effet
    v_versement_jour --> v_taux_effet
    param_salaire --> v_taux_effet
    v_versement_jour --> v_salaire_jour
    v_min_effet --> v_salaire_jour
    v_taux_effet --> v_salaire_jour
    versement_min --> v_salaire_jour
    param_salaire --> v_salaire_jour
```

| Vue | Ce qu'elle renvoie | Exemple de ligne | Utilisée par |
| --- | --- | --- | --- |
| `v_benefice_tournee` | Bénéfice de chaque tournée | tournée 1, 1ᵉʳ déc., 25 000 | Q4 |
| `v_benefice_max_jour` | Meilleur bénéfice de chaque jour | 1ᵉʳ déc., 25 000 | Q4 |
| `v_versement_jour` | Total des recettes par livreur, moto, jour | Rakoto, M1, 1ᵉʳ déc., 60 000 | Q7 |
| `v_min_effet` | Date d'effet du minimum en vigueur | M1, 1ᵉʳ déc. → ligne du 1ᵉʳ déc. | Q7 |
| `v_taux_effet` | Date d'effet des taux en vigueur | 5 déc. → ligne du 5 déc. | Q7 |
| `v_salaire_jour` | Minimum, taux et salaire | Rakoto, M1, 1ᵉʳ déc. → 15 000 | Q7 |

## 7. Les contraintes : ce qui est refusé, et par qui

| Contrainte | Table | Ce qu'elle empêche | Message de la base (ordre d'idée) |
| --- | --- | --- | --- |
| Clé primaire | toutes | Deux lignes avec le même identifiant | `Duplicate entry` |
| `UNIQUE (id_depot, id_zone)` | `trajet` | Deux fois le même couple | `Duplicate entry` |
| `UNIQUE` sur `nom` / `immatriculation` | `depot`, `zone`, `moto` | Deux fois le même nom | `Duplicate entry` |
| Clé étrangère | `trajet`, `tournee`, `panne`, `versement_min` | Référencer un dépôt, une moto… qui n'existe pas | `Cannot add or update a child row` |
| `NOT NULL` | presque toutes les colonnes | Oublier une valeur obligatoire | `cannot be null` |
| `CHECK (distance_km > 0)` | `trajet` | Distance nulle ou négative | `Check constraint ... is violated` |
| `CHECK (date_fin > date_debut)` | `tournee` | Tournée qui finit avant de commencer | idem |
| `CHECK (recette >= 0)` et carburant | `tournee` | Montant négatif | idem |
| `CHECK (date_fin IS NULL OR date_fin >= date_debut)` | `panne` | Panne qui finit avant de commencer | idem |
| `CHECK (montant >= 0)` | `versement_min` | Minimum négatif | idem |

Les `CHECK` ne sont appliqués qu'à partir de MySQL 8.0.16. Avant, ils sont ignorés : l'application PHP refait donc les mêmes contrôles (voir [FLUX_APPLICATION.md](FLUX_APPLICATION.md)).

**Ce que les contraintes de la base ne savent pas faire** (donc faits dans l'application) : empêcher deux tournées de se chevaucher, interdire une tournée pendant une panne, limiter une moto à un livreur par jour, refuser une valeur datée du passé. Ces règles comparent **plusieurs lignes entre elles**.

## 8. Quelle page écrit dans quelle table ?

Flèche pleine : la page **écrit**. Flèche pointillée : la page **lit**.

```mermaid
flowchart LR
    subgraph Pages
        P1["/saisie"]
        P2["/pannes"]
        P3["/salaires"]
        P4["/ (liste du jour)"]
        P5["/benefices"]
    end
    P1 --> tournee
    P2 --> panne
    P3 --> versement_min
    P3 --> param_salaire
    P4 -.-> tournee
    P4 -.-> moto
    P4 -.-> livreur
    P4 -.-> trajet
    P5 -.-> v_benefice_tournee
    P5 -.-> v_benefice_max_jour
    P2 -.-> panne
    P3 -.-> v_salaire_jour
```

Les tables `depot`, `zone`, `moto`, `livreur` et `trajet` n'ont **pas de formulaire** : on les remplit en SQL (voir la recette 5 de la partie 6 du guide).

## 9. Pour vérifier que tu as compris

1. Dessine de mémoire le schéma de la section 1, sans regarder.
2. Pourquoi la clé primaire de `versement_min` a-t-elle deux colonnes ?
3. Quelle ligne de `param_salaire` s'applique au 4 décembre ? Au 20 décembre ?
4. Pourquoi `panne.date_fin` peut-elle être `NULL`, et pas `tournee.date_fin` ?
5. Qu'est-ce qui empêche d'avoir deux distances pour Ankorondrano → Analakely ?
6. Quelle règle l'application vérifie-t-elle, que la base ne peut pas vérifier ?

[^mermaid]: **Mermaid** : langage de description de schémas en texte. Obsidian, GitHub et de nombreux éditeurs Markdown l'affichent en image.
[^pk]: **Clé primaire** (*primary key*) : colonne dont la valeur identifie une ligne de façon unique.
[^fk]: **Clé étrangère** (*foreign key*) : colonne qui contient la clé primaire d'une autre table ; la base refuse une valeur qui n'y existe pas.
[^uk]: **Valeur unique** (*unique*) : contrainte qui interdit deux lignes avec la même valeur dans cette colonne.
