# MCD et MLD du projet

Ce document donne le **MCD**[^mcd] (Modèle Conceptuel de Données) et le **MLD**[^mld] (Modèle Logique de Données) de la coopérative de livraison, selon la méthode française **Merise**[^merise], avec les règles pour passer de l'un à l'autre. Le MPD[^mpd] (Modèle Physique), lui, est le script [`database/01_schema.sql`](../database/01_schema.sql).

- Pour la **méthode de raisonnement** (comment trouver les tables), voir la partie 2 de [GUIDE_COMPLET.md](GUIDE_COMPLET.md).
- Pour la description de **chaque table** (colonnes, types, exemples), voir [TABLES.md](TABLES.md).
- Pour le **sujet** raconté pas à pas, voir [SUJET_PAR_ETAPES.md](SUJET_PAR_ETAPES.md).

## 1. Les trois niveaux

```mermaid
flowchart LR
    S["Le sujet<br/>(énoncé)"] -->|"on repère les choses<br/>et leurs liens"| MCD["MCD<br/>entités, associations,<br/>cardinalités"]
    MCD -->|"règles de passage"| MLD["MLD<br/>tables, clés primaires,<br/>clés étrangères"]
    MLD -->|"choix du logiciel<br/>et des types"| MPD["MPD<br/>CREATE TABLE<br/>(01_schema.sql)"]
```

| Niveau | Question | Dépend du logiciel (MySQL…) ? | Dans ce projet |
| --- | --- | --- | --- |
| MCD | Quelles choses existent, et comment sont-elles liées ? | Non | Section 2 |
| MLD | Comment cela devient-il des tables ? | Non | Section 3 |
| MPD | Comment l'écrire pour MySQL ? | **Oui** | `01_schema.sql` |

Règle de l'examen : **MCD d'abord, puis MLD, puis SQL**. On ne dessine jamais de clés étrangères dans un MCD.

## 2. Le MCD

### 2.1 Le vocabulaire

| Mot | Sens | Exemple |
| --- | --- | --- |
| **Entité**[^entite] | Une chose dont on garde une fiche | `MOTO`, `LIVREUR` |
| **Attribut**[^attribut] | Une information sur l'entité | `immatriculation` |
| **Identifiant**[^identifiant] | Attribut (ou groupe) qui distingue chaque occurrence | `id_moto` |
| **Association**[^association] | Un lien entre entités, nommé par un **verbe** | `CONDUIRE` |
| **Cardinalité**[^cardinalite] | Le couple (minimum, maximum) de participations | `(1,1)`, `(0,N)` |

**Comment lire une cardinalité (convention Merise).** La cardinalité écrite **du côté d'une entité** décrit **la participation de cette entité** à l'association :

- `(0,1)` : zéro ou une fois ;
- `(1,1)` : exactement une fois ;
- `(0,N)` : zéro, une ou plusieurs fois ;
- `(1,N)` : au moins une fois.

Exemple : `TOURNEE (1,1) — UTILISER — MOTO (0,N)` se lit :

- « une tournée utilise **exactement une** moto » (côté `TOURNEE`) ;
- « une moto est utilisée par **zéro à plusieurs** tournées » (côté `MOTO`).

> **Attention à la convention.** Dans la notation UML et dans les « pattes de corbeau » (comme dans les schémas de [TABLES.md](TABLES.md)), les symboles sont écrits **de l'autre côté** : le même lien s'écrit `moto ||--o{ tournee`. Si ton cours utilise une autre convention, suis celle de ton prof.

### 2.2 La méthode pour construire le MCD

1. **Repérer les entités** : les « choses » du sujet qu'on veut retrouver ensuite. Ici : dépôt, zone, moto, livreur, tournée, panne.
2. **Donner à chacune un identifiant** et ses attributs.
3. **Chercher les associations** : pour chaque paire, se demander « un A peut-il avoir plusieurs B ? » puis « un B peut-il avoir plusieurs A ? ».
4. **Écrire les cardinalités** des deux côtés.
5. **Repérer les attributs qui appartiennent à une association** (ex. une distance qui dépend d'un **couple**), et les valeurs qui changent avec le temps.

### 2.3 Les entités du projet

| Entité | Identifiant | Attributs | Remarque |
| --- | --- | --- | --- |
| `DEPOT` | `id_depot` | `nom` | |
| `ZONE` | `id_zone` | `nom` | |
| `TRAJET` | `id_trajet` | `distance_km` | Un couple (dépôt, zone) avec sa distance : voir 2.6 |
| `MOTO` | `id_moto` | `immatriculation` | |
| `LIVREUR` | `id_livreur` | `nom` | |
| `TOURNEE` | `id_tournee` | `date_debut`, `date_fin`, `recette`, `carburant` | Le fait central |
| `PANNE` | `id_panne` | `date_debut`, `date_fin` | `date_fin` peut être vide (panne en cours) |
| `VERSEMENT_MIN` | **identifiant relatif** : `id_moto` + `date_debut` | `montant` | Voir 2.7 |
| `PARAM_SALAIRE` | `date_debut` | `taux_haut`, `taux_bas` | Entité isolée : valeurs globales |

### 2.4 Les associations du projet

| Association | Entités et cardinalités | Se lit |
| --- | --- | --- |
| `DEPART` | `TRAJET (1,1)` — `DEPOT (0,N)` | Un trajet part d'un seul dépôt ; un dépôt est le départ de 0 à N trajets |
| `DESTINATION` | `TRAJET (1,1)` — `ZONE (0,N)` | Un trajet va vers une seule zone ; une zone est la destination de 0 à N trajets |
| `PARCOURIR` | `TOURNEE (1,1)` — `TRAJET (0,N)` | Une tournée parcourt un seul trajet ; un trajet est parcouru par 0 à N tournées |
| `UTILISER` | `TOURNEE (1,1)` — `MOTO (0,N)` | Une tournée utilise une seule moto ; une moto fait 0 à N tournées |
| `CONDUIRE` | `TOURNEE (1,1)` — `LIVREUR (0,N)` | Une tournée est conduite par un seul livreur ; un livreur fait 0 à N tournées |
| `SUBIR` | `PANNE (1,1)` — `MOTO (0,N)` | Une panne concerne une seule moto ; une moto subit 0 à N pannes |
| `FIXER` | `VERSEMENT_MIN (1,1)` — `MOTO (0,N)` | Un minimum concerne une seule moto ; une moto a 0 à N minimums au fil du temps |

Pourquoi `(0,N)` côté `MOTO` et pas `(1,N)` ? Parce qu'une moto **neuve** peut exister sans aucune tournée : on ne force pas un minimum d'une tournée.

### 2.5 Le schéma du MCD

Mermaid ne dessine pas la notation Merise officielle (rectangles à deux compartiments, ovales d'association). Ce schéma l'approche : **rectangles** = entités avec leurs attributs, **hexagones** = associations, **couples** sur les traits = cardinalités.

```mermaid
flowchart LR
    DEPOT["DEPOT<br/>id_depot (identifiant)<br/>nom"]
    ZONE["ZONE<br/>id_zone (identifiant)<br/>nom"]
    TRAJET["TRAJET<br/>id_trajet (identifiant)<br/>distance_km"]
    MOTO["MOTO<br/>id_moto (identifiant)<br/>immatriculation"]
    LIVREUR["LIVREUR<br/>id_livreur (identifiant)<br/>nom"]
    TOURNEE["TOURNEE<br/>id_tournee (identifiant)<br/>date_debut<br/>date_fin<br/>recette<br/>carburant"]
    PANNE["PANNE<br/>id_panne (identifiant)<br/>date_debut<br/>date_fin"]
    VMIN["VERSEMENT_MIN<br/>identifiant relatif :<br/>id_moto + date_debut<br/>montant"]
    PARAM["PARAM_SALAIRE<br/>date_debut (identifiant)<br/>taux_haut<br/>taux_bas"]

    A1{{"DEPART"}}
    A2{{"DESTINATION"}}
    A3{{"PARCOURIR"}}
    A4{{"UTILISER"}}
    A5{{"CONDUIRE"}}
    A6{{"SUBIR"}}
    A7{{"FIXER"}}

    TRAJET -- "(1,1)" --- A1
    A1 -- "(0,N)" --- DEPOT
    TRAJET -- "(1,1)" --- A2
    A2 -- "(0,N)" --- ZONE
    TOURNEE -- "(1,1)" --- A3
    A3 -- "(0,N)" --- TRAJET
    TOURNEE -- "(1,1)" --- A4
    A4 -- "(0,N)" --- MOTO
    TOURNEE -- "(1,1)" --- A5
    A5 -- "(0,N)" --- LIVREUR
    PANNE -- "(1,1)" --- A6
    A6 -- "(0,N)" --- MOTO
    VMIN -- "(1,1)" --- A7
    A7 -- "(0,N)" --- MOTO
```

`PARAM_SALAIRE` n'a aucune association : ce sont des valeurs globales, retrouvées par la date.

### 2.6 Le cas du many-to-many dépôt ↔ zone : deux façons de le modéliser

Un dépôt dessert plusieurs zones, une zone est desservie par plusieurs dépôts, et la distance dépend du **couple**. C'est une association plusieurs-à-plusieurs **porteuse d'un attribut**.

**Variante A (celle du projet) : l'association est promue en entité `TRAJET`.** C'est le schéma de la section 2.5. On la choisit parce qu'une **tournée doit pointer vers un couple précis** : en faisant du couple une entité, la tournée la référence simplement (association `PARCOURIR`).

**Variante B (Merise « pure ») : une association `DESSERVIR` entre `DEPOT` et `ZONE`.**

```mermaid
flowchart LR
    DEPOT["DEPOT<br/>id_depot (identifiant)<br/>nom"]
    ZONE["ZONE<br/>id_zone (identifiant)<br/>nom"]
    TOURNEE["TOURNEE<br/>id_tournee (identifiant)<br/>date_debut, date_fin<br/>recette, carburant"]
    D{{"DESSERVIR<br/>distance_km"}}
    P{{"PARTIR_DE"}}
    L{{"LIVRER"}}

    DEPOT -- "(0,N)" --- D
    D -- "(0,N)" --- ZONE
    TOURNEE -- "(1,1)" --- P
    P -- "(0,N)" --- DEPOT
    TOURNEE -- "(1,1)" --- L
    L -- "(0,N)" --- ZONE
```

Limite de la variante B : ce MCD n'impose **pas** que le couple (dépôt, zone) d'une tournée existe dans `DESSERVIR`. C'est le MLD qui le garantira, avec une **clé étrangère composée** (voir 3.4).

| | Variante A (projet) | Variante B (pure) |
| --- | --- | --- |
| Table de liaison | `trajet` avec son propre `id_trajet` | `desservir` avec la clé composée (`id_depot`, `id_zone`) |
| La tournée référence | `id_trajet` (une colonne) | le couple (`id_depot`, `id_zone`) : deux colonnes, clé étrangère **composée** |
| Avantage | Simple à écrire et à joindre | Fidèle à la méthode, pas de numéro artificiel |

Les deux sont corrects. **Présente celle que ton cours enseigne.**

### 2.7 Le cas de `VERSEMENT_MIN` : l'identifiant relatif

Un minimum n'a pas de sens **sans sa moto** : on ne l'identifie pas par un numéro à lui, mais par le couple (**moto**, **date d'entrée en vigueur**). On parle d'**identifiant relatif**[^relatif] : une partie de l'identifiant vient de l'entité à laquelle on est lié.

Cela traduit l'historique par date d'effet : une moto peut avoir plusieurs lignes, une par date, mais **jamais deux à la même date**.

## 3. Le MLD

### 3.1 Les règles de passage du MCD au MLD

| # | Dans le MCD | Dans le MLD |
| --- | --- | --- |
| R1 | Une **entité** | Une **table**. Son identifiant devient la **clé primaire** |
| R2 | Une association **un-à-plusieurs** (cardinalité `(1,1)` ou `(0,1)` d'un côté, `(0,N)` ou `(1,N)` de l'autre) | **Pas de table.** La **clé étrangère** va dans la table du côté `(1,1)` (le côté « plusieurs ») |
| R3 | Une association **plusieurs-à-plusieurs** (`(0,N)`/`(1,N)` des deux côtés) | Une **table** dont la clé primaire est composée des deux identifiants, et qui reçoit les attributs de l'association |
| R4 | Une association **un-à-un** | Une clé étrangère (unique) dans l'une des deux tables |
| R5 | Un **identifiant relatif** | Une clé primaire **composée** : identifiant de l'entité forte + identifiant propre |
| R6 | Un attribut **multivalué** (plusieurs valeurs pour une occurrence) | Une table à part |

Notation du MLD : clé primaire <u>soulignée</u>, clé étrangère précédée de `#`.

### 3.2 Le passage, élément par élément

| Élément du MCD | Règle | Résultat dans le MLD |
| --- | --- | --- |
| `DEPOT`, `ZONE`, `MOTO`, `LIVREUR` | R1 | Tables `depot`, `zone`, `moto`, `livreur` |
| `TRAJET` | R1 | Table `trajet` |
| `DEPART` et `DESTINATION` (`TRAJET (1,1)` — `(0,N)`) | R2 | `#id_depot` et `#id_zone` dans `trajet` |
| `TOURNEE` | R1 | Table `tournee` |
| `PARCOURIR`, `UTILISER`, `CONDUIRE` | R2 | `#id_trajet`, `#id_moto`, `#id_livreur` dans `tournee` |
| `PANNE` et `SUBIR` | R1 + R2 | Table `panne` avec `#id_moto` |
| `VERSEMENT_MIN` et `FIXER` | R1 + R5 | Table `versement_min`, clé primaire (`#id_moto`, `date_debut`) |
| `PARAM_SALAIRE` | R1 | Table `param_salaire`, clé primaire `date_debut` |

### 3.3 Le MLD du projet (variante A)

| Relation | Clé primaire | Clés étrangères | Autres attributs |
| --- | --- | --- | --- |
| `depot` | <u>id_depot</u> | | nom |
| `zone` | <u>id_zone</u> | | nom |
| `trajet` | <u>id_trajet</u> | #id_depot → `depot`, #id_zone → `zone` | distance_km |
| `moto` | <u>id_moto</u> | | immatriculation |
| `livreur` | <u>id_livreur</u> | | nom |
| `tournee` | <u>id_tournee</u> | #id_moto → `moto`, #id_livreur → `livreur`, #id_trajet → `trajet` | date_debut, date_fin, recette, carburant |
| `panne` | <u>id_panne</u> | #id_moto → `moto` | date_debut, date_fin |
| `versement_min` | <u>#id_moto</u>, <u>date_debut</u> | #id_moto → `moto` | montant |
| `param_salaire` | <u>date_debut</u> | | taux_haut, taux_bas |

Contrainte supplémentaire du MLD : `trajet` est **unique** sur le couple (`id_depot`, `id_zone`), sinon un couple pourrait avoir deux distances.

Le même MLD en notation compacte, souvent demandée à l'examen :

```
depot (id_depot, nom)
zone (id_zone, nom)
trajet (id_trajet, #id_depot, #id_zone, distance_km)
moto (id_moto, immatriculation)
livreur (id_livreur, nom)
tournee (id_tournee, #id_moto, #id_livreur, #id_trajet, date_debut, date_fin, recette, carburant)
panne (id_panne, #id_moto, date_debut, date_fin)
versement_min (#id_moto, date_debut, montant)
param_salaire (date_debut, taux_haut, taux_bas)
```

(À la main, souligne les clés primaires.)

Le schéma correspondant, avec les clés :

```mermaid
erDiagram
    depot ||--o{ trajet : ""
    zone ||--o{ trajet : ""
    trajet ||--o{ tournee : ""
    moto ||--o{ tournee : ""
    livreur ||--o{ tournee : ""
    moto ||--o{ panne : ""
    moto ||--o{ versement_min : ""
    depot {
        int id_depot PK
        string nom
    }
    zone {
        int id_zone PK
        string nom
    }
    trajet {
        int id_trajet PK
        int id_depot FK
        int id_zone FK
        decimal distance_km
    }
    moto {
        int id_moto PK
        string immatriculation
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
    }
    panne {
        int id_panne PK
        int id_moto FK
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

### 3.4 Le MLD de la variante B

La variante B donne **deux tables différentes** :

```
desservir (#id_depot, #id_zone, distance_km)
tournee (id_tournee, #id_moto, #id_livreur, #id_depot, #id_zone, date_debut, date_fin, recette, carburant)
```

- La clé primaire de `desservir` est **composée** des deux identifiants (règle R3).
- Dans `tournee`, `#id_depot` et `#id_zone` forment **ensemble** une **clé étrangère composée** vers `desservir (id_depot, id_zone)`. C'est ce qui garantit qu'une tournée ne peut pas utiliser un couple inexistant.

> **Précision importante.** Les deux colonnes ne sont **pas** deux clés étrangères indépendantes vers `depot` et `zone` : avec elles, on pourrait enregistrer un couple (dépôt, zone) absent de `desservir`, donc sans distance connue.

Équivalent SQL de cette clé composée (à titre d'illustration, non utilisé dans le projet) :

```sql
FOREIGN KEY (id_depot, id_zone) REFERENCES desservir (id_depot, id_zone)
```

## 4. Du MLD au MPD (le SQL)

Le MPD ajoute ce que le MLD ignore : les **types** et les contraintes du logiciel. Exemple pour deux relations :

| MLD | MPD (`01_schema.sql`) |
| --- | --- |
| `trajet (id_trajet, #id_depot, #id_zone, distance_km)` | `id_trajet INT AUTO_INCREMENT PRIMARY KEY`, `id_depot INT NOT NULL`, `id_zone INT NOT NULL`, `distance_km DECIMAL(6,2) NOT NULL CHECK (distance_km > 0)`, `UNIQUE (id_depot, id_zone)`, deux `FOREIGN KEY` |
| `versement_min (#id_moto, date_debut, montant)` | `PRIMARY KEY (id_moto, date_debut)`, `montant DECIMAL(12,2) NOT NULL CHECK (montant >= 0)`, `FOREIGN KEY (id_moto) REFERENCES moto(id_moto)` |

Les décisions typiques du MPD : `DATE` ou `DATETIME` ? `DECIMAL(p,s)` pour l'argent (jamais `FLOAT`, qui arrondit mal) ? `NOT NULL` ou colonne optionnelle ? Voir la lecture ligne par ligne dans la partie 2.7 du guide.

## 5. Dessiner à la main à l'examen

1. Écris la **liste des entités** avec leur identifiant en premier.
2. Pour chaque paire qui semble liée, pose les **deux questions** (« un A a plusieurs B ? », « un B a plusieurs A ? »).
3. Place les **cardinalités des deux côtés**, avec la convention de ton prof.
4. Repère les associations **plusieurs-à-plusieurs** et leurs attributs (une distance, une date, un montant).
5. Applique les **règles de passage** R1 à R6, une entité ou une association à la fois.
6. Souligne les clés primaires, précède les clés étrangères de `#`.
7. **Vérifie** chaque relation avec une ligne d'exemple : peut-elle exister ? Peut-on y répéter une valeur ?

## 6. Les erreurs classiques

| Erreur | Pourquoi c'est faux | Correction |
| --- | --- | --- |
| Écrire des clés étrangères dans le MCD | Le MCD décrit le sujet, pas les tables | Les clés étrangères n'apparaissent qu'au MLD |
| Lire une cardinalité dans le mauvais sens | Selon la convention, le nombre se lit d'un côté ou de l'autre | Vérifier la convention du cours, puis relire en français |
| Mettre la distance dans `ZONE` ou `DEPOT` | Elle dépend du couple | Table de liaison (attribut de l'association) |
| Laisser une association N:N sans table | Une case ne peut pas contenir plusieurs valeurs | R3 : une table à clé primaire composée |
| Oublier la date dans la clé d'une association répétable | Le même couple ne pourrait avoir qu'une ligne | Inclure la date dans l'identifiant (voir exercice 3) |
| Un attribut qui a plusieurs valeurs | Interdit dans une relation | R6 : une table à part |

## 7. Exercices corrigés

**Exercice 1.** Chaque moto a une marque (Yamaha, Honda…). Une marque a plusieurs motos. Écris les cardinalités et le passage au MLD.

*Solution.* Entité `MARQUE` (identifiant `id_marque`, attribut `nom`). Association `PORTER` : `MOTO (1,1)` — `MARQUE (0,N)` (une moto a une seule marque ; une marque peut n'avoir aucune moto enregistrée). Règle R2 : la clé étrangère va côté `(1,1)`, donc `moto (id_moto, immatriculation, #id_marque)` et `marque (id_marque, nom)`.

**Exercice 2.** Un livreur peut avoir plusieurs numéros de téléphone. Comment le modéliser ?

*Solution.* « Plusieurs valeurs » : c'est un attribut **multivalué**, interdit. Règle R6 : une entité `TELEPHONE` (identifiant `id_telephone`, attribut `numero`), association `POSSEDER` : `TELEPHONE (1,1)` — `LIVREUR (0,N)`. MLD : `telephone (id_telephone, numero, #id_livreur)`.

**Exercice 3.** Des garages entretiennent des motos : un garage entretient plusieurs motos, une moto passe par plusieurs garages, et chaque entretien a une date et un coût. Quel MLD ?

*Solution.* Association `ENTRETENIR` **plusieurs-à-plusieurs** entre `MOTO` et `GARAGE` (`(0,N)` des deux côtés), avec les attributs `date_entretien` et `cout`. Règle R3 : `entretien (#id_moto, #id_garage, date_entretien, cout)`. **Piège :** la clé primaire doit contenir la date : (`id_moto`, `id_garage`, `date_entretien`). Sinon, une moto ne pourrait passer qu'**une seule fois** dans un même garage.

**Exercice 4.** Lis en français : `PANNE (1,1) — SUBIR — MOTO (0,N)`.

*Solution.* « Une panne concerne exactement une moto ; une moto peut subir zéro, une ou plusieurs pannes. »

## Où aller ensuite

| Pour… | Lire |
| --- | --- |
| Comprendre le raisonnement derrière ces tables | [GUIDE_COMPLET.md](GUIDE_COMPLET.md), partie 2 |
| Voir chaque table avec ses colonnes et ses lignes | [TABLES.md](TABLES.md) |
| Suivre la base événement par événement | [SUJET_PAR_ETAPES.md](SUJET_PAR_ETAPES.md) |

[^mcd]: **MCD** (Modèle Conceptuel de Données) : description du sujet en entités, associations et cardinalités, indépendante de tout logiciel.
[^mld]: **MLD** (Modèle Logique de Données) : traduction du MCD en tables (appelées relations), avec clés primaires et clés étrangères, toujours indépendante du logiciel.
[^merise]: **Merise** : méthode française de conception de systèmes d'information et de bases de données.
[^mpd]: **MPD** (Modèle Physique de Données) : le MLD écrit pour un logiciel précis (types, moteur) ; ici, le script SQL.
[^entite]: **Entité** : une chose du monde réel dont on garde une fiche, avec un identifiant.
[^attribut]: **Attribut** : une information portée par une entité ou une association (nom, date, montant).
[^identifiant]: **Identifiant** : attribut (ou groupe d'attributs) dont la valeur distingue chaque occurrence d'une entité ; il devient la clé primaire.
[^association]: **Association** : lien entre entités, nommé par un verbe ; elle peut porter des attributs.
[^cardinalite]: **Cardinalité** : couple (minimum, maximum) qui dit combien de fois une entité peut participer à une association.
[^relatif]: **Identifiant relatif** : identifiant d'une entité qui n'a de sens que rattachée à une autre ; il se compose de l'identifiant de cette autre entité et d'un identifiant propre (ici la date d'effet).
