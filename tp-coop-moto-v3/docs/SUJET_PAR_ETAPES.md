# Le sujet, expliqué étape par étape

Ce document suit le sujet **dans l'ordre où on le comprend**, comme un film : d'abord le décor, puis une tournée, puis une journée entière avec l'état de la base après chaque événement, puis les calculs. À la fin, une matrice relie chaque phrase de l'énoncé à la table, à la requête, à la page et au test qui la couvrent.

- Les raisonnements détaillés sont dans [GUIDE_COMPLET.md](GUIDE_COMPLET.md) (je renvoie vers la partie concernée plutôt que de la recopier).
- Les schémas de chaque table sont dans [TABLES.md](TABLES.md).

## Étape 0 : lire un énoncé avec méthode

Avant d'écrire la moindre ligne, relis l'énoncé en cherchant cinq choses. Surligne-les de cinq couleurs, ou recopie-les dans cinq listes.

| Ce que tu cherches | Question à te poser | Exemples dans ce TP |
| --- | --- | --- |
| **Les acteurs et les objets** | Quelles « choses » existent ? | dépôt, zone, moto, livreur, tournée, panne |
| **Les événements** | Qu'est-ce qui se passe, et quand ? | une tournée a lieu, une moto tombe en panne, un taux change |
| **Les règles** | Qu'est-ce qui est permis, interdit, obligatoire ? | on ne change pas de moto en cours de tournée |
| **Les calculs** | Qu'est-ce qu'on doit pouvoir calculer ? | bénéfice, taux de panne, salaire |
| **Le temps** | Qu'est-ce qui change d'un jour à l'autre ? | les pourcentages, le minimum, les pannes |

Les acteurs deviennent des **tables**. Les événements deviennent des **lignes** ajoutées. Les règles deviennent des **contraintes**. Les calculs deviennent des **requêtes**. Le temps impose un **historique**.

## Étape 1 : le décor

Voici le monde réel de la coopérative, avant toute base de données.

```mermaid
flowchart LR
    subgraph Lieux
        D["Dépôts<br/>Ankorondrano, Anosizato"]
        Z["Zones de livraison<br/>Analakely, Ivandry"]
    end
    subgraph Moyens
        M["Motos<br/>M1, M2, M3"]
        L["Livreurs<br/>Rakoto, Rabe"]
    end
    D -- "distance connue d'avance<br/>selon le couple" --> Z
    L -- "conduit, un jour donné" --> M
    M -- "part du dépôt, livre la zone, revient" --> D
```

Deux informations de ce décor sont déjà des **pièges** (voir la partie 1.4 du guide) :

1. La distance dépend du **couple** dépôt-zone, pas de la zone seule.
2. Le lien livreur-moto **change d'un jour à l'autre**.

## Étape 2 : une tournée, vue de l'intérieur

Une tournée est le fait central du sujet. Voici ce qui se passe réellement, et ce que l'on enregistre.

```mermaid
sequenceDiagram
    participant L as Livreur Rakoto
    participant M as Moto M1
    participant D as Dépôt Ankorondrano
    participant Z as Zone Analakely
    participant B as Base de données

    L->>D: prend la moto M1 à 8 h
    L->>Z: aller (livre les colis)
    Z-->>L: les clients paient les frais : recette 30 000
    L->>D: retour à 9 h, après avoir acheté 5 000 d'essence
    L->>B: enregistre la tournée
    Note over B: moto M1, livreur Rakoto, trajet 1 (8 km),<br/>début 08:00, fin 09:00, recette 30 000, carburant 5 000
```

Remarque : on n'enregistre **ni les km** (ils sont dans le trajet), **ni le bénéfice** (25 000, il se calcule). On enregistre seulement les faits.

## Étape 3 : l'état d'une moto

Une moto est toujours dans l'un de trois états. Les règles du sujet (« disponible », « panne », « pas de changement en cours de tournée ») décrivent des changements d'état.

```mermaid
stateDiagram-v2
    [*] --> Disponible
    state "En tournée" as EnTournee
    state "En panne" as EnPanne
    Disponible --> EnTournee : début d'une tournée
    EnTournee --> Disponible : retour au dépôt
    Disponible --> EnPanne : début d'une panne
    EnPanne --> Disponible : fin de la panne
```

Ce qui n'existe **pas** : aller de « En panne » à « En tournée ». C'est pourquoi l'application refuse une tournée sur une moto en panne ce jour-là.

## Étape 4 : une journée entière, avec l'état de la base

Suivons la base **événement par événement**. Chaque scène montre ce qui s'ajoute.

### Scène 0 : la situation de départ

Les tables de référence sont remplies, avant le premier jour.

| `depot` | `zone` | `moto` | `livreur` |
| --- | --- | --- | --- |
| 1 Ankorondrano | 1 Analakely | 1 M1 | 1 Rakoto |
| 2 Anosizato | 2 Ivandry | 2 M2 | 2 Rabe |
| | | 3 M3 | |

| `trajet` : id | dépôt | zone | km |
| --- | --- | --- | --- |
| 1 | Ankorondrano | Analakely | 8 |
| 2 | Ankorondrano | Ivandry | 6 |
| 3 | Anosizato | Analakely | 10 |
| 4 | Anosizato | Ivandry | 14 |

`versement_min` : M1 = 50 000, M2 = 40 000, M3 = 40 000, depuis le 1ᵉʳ décembre.
`param_salaire` : 25 % / 8 % depuis le 1ᵉʳ janvier.
`tournee` et `panne` sont **vides**.

### Scène 1 : lundi 1ᵉʳ décembre, 8 h : la première tournée

Rakoto part avec M1 vers Analakely depuis Ankorondrano. Au retour, on saisit la tournée.

Avant l'enregistrement, l'application vérifie, dans l'ordre :

1. les dates sont valides et la fin est après le début ✔ ;
2. recette et carburant sont des nombres positifs ✔ ;
3. M1 n'a pas déjà une tournée sur ce créneau ✔ ;
4. Rakoto n'a pas déjà une tournée sur ce créneau ✔ ;
5. M1 n'est pas en panne ce jour-là ✔ ;
6. aucun autre livreur n'a utilisé M1 ce jour-là ✔.

Puis l'`INSERT` : la table `tournee` contient une ligne.

| id | moto | livreur | trajet | début | fin | recette | carburant |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | M1 | Rakoto | 1 | 01/12 08:00 | 01/12 09:00 | 30 000 | 5 000 |

### Scène 2 : 10 h : la deuxième tournée de Rakoto

Rakoto repart avec la **même moto** vers Ivandry (trajet 2). Le contrôle de chevauchement passe : la première tournée a fini à 9 h, la seconde commence à 10 h.

| id | moto | livreur | trajet | début | fin | recette | carburant |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | M1 | Rakoto | 1 | 01/12 08:00 | 01/12 09:00 | 30 000 | 5 000 |
| **2** | M1 | Rakoto | **2** | 01/12 10:00 | 01/12 11:00 | 30 000 | 5 000 |

### Scène 3 : en parallèle, Rabe travaille avec M2

À 8 h, Rabe fait une tournée avec M2 depuis Anosizato vers Analakely (trajet 3). C'est autorisé : autre moto, autre livreur.

| id | moto | livreur | trajet | début | recette | carburant |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | M1 | Rakoto | 1 | 01/12 08:00 | 30 000 | 5 000 |
| 2 | M1 | Rakoto | 2 | 01/12 10:00 | 30 000 | 5 000 |
| **3** | M2 | Rabe | 3 | 01/12 08:00 | 30 000 | 6 000 |

### Scène 3 bis : deux saisies refusées

| Saisie | Réponse de l'application | Règle en jeu |
| --- | --- | --- |
| Rakoto avec M1, de 8 h 30 à 9 h 30 | « Cette moto a déjà une tournée sur ce créneau » | pas de chevauchement |
| Rabe avec M1 à 15 h | « Un autre livreur a déjà utilisé cette moto ce jour-là » | une moto, un livreur par jour |

Dans les deux cas, **rien n'est enregistré** : `tournee` reste inchangée.

### Scène 4 : le soir du 1ᵉʳ décembre, on calcule les salaires

```mermaid
flowchart TD
    A["Versement de la moto pour la journée<br/>= somme des recettes"] --> B{"Versement ≥ minimum de la moto ?"}
    B -- "oui" --> C["Salaire = versement × taux haut"]
    B -- "non" --> D["Salaire = versement × taux bas"]
```

| Livreur | Moto | Versement | Minimum | Comparaison | Taux | Salaire |
| --- | --- | --- | --- | --- | --- | --- |
| Rakoto | M1 | 30 000 + 30 000 = **60 000** | 50 000 | 60 000 ≥ 50 000 | 25 % | **15 000** |
| Rabe | M2 | **30 000** | 40 000 | 30 000 < 40 000 | 8 % | **2 400** |

Le point crucial : pour Rakoto, on **additionne d'abord** les deux tournées, puis on compare. Tournée par tournée, il toucherait 8 % de 30 000 deux fois, soit 4 800 (voir 1.4 du guide).

Le bénéfice du jour : (30 000 − 5 000) + (30 000 − 5 000) + (30 000 − 6 000) = **74 000**. Les tournées les plus rentables : T1 et T2, ex æquo à 25 000.

### Scène 5 : mardi 2 décembre, on change de moto

Rabe prend M1 (T4), Rakoto prend M2 (T5). C'est le many-to-many livreur ↔ moto en action.

| id | moto | livreur | trajet | début | recette | carburant |
| --- | --- | --- | --- | --- | --- | --- |
| 4 | M1 | **Rabe** | 1 | 02/12 08:00 | 40 000 | 5 000 |
| 5 | M2 | **Rakoto** | 4 | 02/12 08:00 | 40 000 | 8 000 |

Salaires du 2 décembre :

| Livreur | Moto | Versement | Minimum | Comparaison | Salaire |
| --- | --- | --- | --- | --- | --- |
| Rabe | M1 | 40 000 | 50 000 | 40 000 < 50 000 → 8 % | **3 200** |
| Rakoto | M2 | 40 000 | 40 000 | 40 000 **=** 40 000 → 25 % | **10 000** |

Le cas de Rakoto est volontaire : l'énoncé dit « supérieur **ou égal** ». Un versement exactement égal au minimum donne le taux haut.

### Scène 6 : le 2 décembre, M3 tombe en panne

On enregistre la panne de M3 du 2 au 6 décembre.

| id | moto | début | fin |
| --- | --- | --- | --- |
| 1 | M3 | 02/12 | 06/12 |

*Quelles motos sont disponibles le 2 décembre ?* M1 et M2 (M3 est couverte par la panne, premier jour inclus). Le 6 décembre : encore M1 et M2 (dernier jour inclus). Le 7 : les trois.

### Scène 7 : le 4 décembre au soir, la direction change les taux

« À partir du 5 décembre, 30 % et 10 % ». L'application accepte, car **aucune tournée n'existe encore à partir du 5 décembre**. On **ajoute** une ligne :

| date_debut | taux_haut | taux_bas |
| --- | --- | --- |
| 2026-01-01 | 0.25 | 0.08 |
| **2026-12-05** | **0.30** | **0.10** |

Si on avait essayé d'ajouter ces taux avec effet **au 3 décembre**, l'application aurait refusé : des tournées existent à partir de cette date et leurs salaires changeraient. C'est la protection du passé.

### Scène 8 : le 5 décembre, une tournée avec les nouveaux taux

T6 : Rakoto, M1, 60 000 de recette. Versement 60 000 ≥ 50 000 → **30 %** → **18 000**. Les salaires du 1ᵉʳ et du 2 décembre n'ont **pas bougé** (15 000, 2 400, 3 200, 10 000).

### Scène 9 : du 10 au 11 décembre, M2 tombe en panne

| id | moto | début | fin |
| --- | --- | --- | --- |
| 1 | M3 | 02/12 | 06/12 |
| 2 | M2 | 10/12 | 11/12 |

Taux de pannes de décembre : M3 = 5 ÷ 25 = **20 %**, M2 = 2 ÷ 25 = **8 %**, M1 = **0 %**.

### Scène 10 : la coopérative pose ses questions

Le matin du 12 décembre, la direction veut savoir… Chaque question est une requête.

| Question de la direction | Requête | Page | Réponse |
| --- | --- | --- | --- |
| Qui a roulé le 1ᵉʳ décembre, combien de km, quelle recette ? | Q1 | `/` | M1 Rakoto 14 km 60 000 ; M2 Rabe 10 km 30 000 |
| Combien chaque moto a-t-elle rapporté ? | Q2 | `/benefices` | M1 138 000 ; M2 56 000 ; M3 0 |
| Combien a-t-on gagné chaque jour ? | Q3 | `/benefices` | 74 000 ; 67 000 ; 53 000 |
| Quelle tournée a été la plus rentable chaque jour ? | Q4 | `/benefices` | T1 et T2 ; T4 ; T6 |
| Quelles motos sont libres le 2 décembre ? | Q5 | `/pannes` | M1, M2 |
| Quel taux de panne en décembre ? | Q6 | `/pannes` | 0 % ; 8 % ; 20 % |
| Combien doit-on à chaque livreur, chaque jour ? | Q7 | `/salaires` | voir scènes 4, 5 et 8 |

## Étape 5 : le temps, ou pourquoi l'historique

Tout ce qui change dans le temps suit la même technique : **une ligne par période, valable à partir d'une date**. Pour un jour J, on prend la ligne de date la plus récente qui reste ≤ J.

```mermaid
flowchart LR
    A["1er janvier<br/>25 % et 8 %"] --> B["5 décembre<br/>30 % et 10 %"]
    B --> C["à venir..."]
    X1(["1er déc."]) -. "dernière date ≤ 1er déc." .-> A
    X2(["4 déc."]) -. "dernière date ≤ 4 déc." .-> A
    X3(["5 déc."]) -. "dernière date ≤ 5 déc." .-> B
    X4(["20 déc."]) -. "dernière date ≤ 20 déc." .-> B
```

Détails et requête : partie 2.5 et partie 3.7 du guide.

## Étape 6 : de chaque règle à sa garantie

| Règle (énoncé ou bon sens) | Qui la garantit | Où |
| --- | --- | --- |
| Pas de changement de moto en cours de tournée | La structure : une ligne = une moto, un livreur | table `tournee` |
| Montants positifs | `CHECK` + contrôle PHP | `tournee`, `TourneeModel` |
| Une tournée finit après avoir commencé | `CHECK` + contrôle PHP | `tournee`, `TourneeModel` |
| Une moto ne fait pas deux tournées en même temps | Contrôle PHP | `TourneeModel::ajouter` |
| Un livreur ne fait pas deux tournées en même temps | Contrôle PHP | `TourneeModel::ajouter` |
| Pas de tournée pendant une panne | Contrôle PHP | `TourneeModel::ajouter` |
| Une moto = un livreur par jour (hypothèse) | Contrôle PHP | `TourneeModel::ajouter` |
| Pas deux pannes qui se chevauchent | Contrôle PHP | `PanneModel::ajouter` |
| Un couple dépôt-zone n'a qu'une distance | `UNIQUE (id_depot, id_zone)` | table `trajet` |
| Les anciens salaires ne changent pas | Historique par date + refus des dates qui touchent le passé | `param_salaire`, `versement_min`, `SalaireModel` |

## Étape 7 : la matrice de traçabilité

Pour chaque exigence du sujet : où elle est couverte, et comment la vérifier. Si l'examinateur demande « où as-tu fait… ? », tu as la réponse.

| # | Exigence | Table(s) | Requête | Page | Test |
| --- | --- | --- | --- | --- | --- |
| 1 | Saisir une tournée (dates, heures, recette, carburant) | `tournee` | `INSERT` dans `TourneeModel::ajouter` | `/saisie` | Scénarios 1 à 4 de [VERIFICATION.md](VERIFICATION.md) |
| 2 | Distance connue d'avance selon dépôt et zone | `trajet` | jointure dans Q1 | `/saisie` (liste des trajets) | Q1 : 14 km pour M1/Rakoto le 1ᵉʳ déc. |
| 3 | Liste par jour : moto, livreur, km, recette, carburant | `tournee`, `moto`, `livreur`, `trajet` | Q1 | `/` | Tableau Q1 |
| 4 | Bénéfice par moto | `tournee`, `moto` | Q2 | `/benefices` | M1 138 000 ; M3 0 |
| 5 | Bénéfice par jour | `tournee` | Q3 | `/benefices` | 74 000 ; 67 000 ; 53 000 |
| 6 | Tournées les plus rentables par jour | vues `v_benefice_*` | Q4 | `/benefices` | T1 et T2 ex æquo le 1ᵉʳ déc. |
| 7 | Saisir les périodes de panne | `panne` | `INSERT` dans `PanneModel::ajouter` | `/pannes` | Scénarios 8 et 9 |
| 8 | Motos disponibles à une date | `panne`, `moto` | Q5 | `/pannes` | 2 déc. : M1, M2 |
| 9 | Taux de pannes par mois et par moto | `panne`, `moto` | Q6 | `/pannes` | M3 20 % ; M2 8 % |
| 10 | Saisir le versement minimum par moto | `versement_min` | `INSERT` dans `SalaireModel` | `/salaires` | Scénario 7 |
| 11 | Salaire = 25 % ou 8 % du versement de la journée | vues `v_versement_jour`, `v_salaire_jour` | Q7 | `/salaires` | 15 000 ; 2 400 ; 3 200 ; 10 000 |
| 12 | Pourcentages modifiables | `param_salaire` | `INSERT` dans `SalaireModel` | `/salaires` | Scénario 6 |
| 13 | Anciens salaires inchangés | `param_salaire`, `versement_min` | `MAX(date_debut) ≤ jour` (vues `v_*_effet`) | `/salaires` | Scénarios 5, 6 et 10 |
| 14 | Changer de moto d'un jour à l'autre, pas en cours de tournée | `tournee` | structure | `/saisie` | T4 et T5 le 2 décembre |

## Étape 8 : les erreurs de compréhension les plus courantes

| Erreur | Pourquoi c'est faux | Correction |
| --- | --- | --- |
| « La distance est une propriété de la zone » | Elle dépend aussi du dépôt de départ | Table `trajet` |
| « Le salaire est calculé tournée par tournée » | Le seuil porte sur le versement de la journée | Additionner d'abord (Q7) |
| « Je change le taux dans la ligne existante » | Le passé serait faussé | Ajouter une ligne datée |
| « Le bénéfice est une colonne » | Il se déduit de la recette et du carburant | Le calculer à la demande |
| « Une moto en panne le 6 est disponible le 6 » | Le dernier jour de panne est inclus | `date_fin >= jour` |
| « Du 2 au 6, ça fait 4 jours » | Les deux bornes comptent : 5 jours | `DATEDIFF + 1` |
| « Une moto sans tournée n'a pas besoin d'apparaître » | Elle doit apparaître avec 0 | `LEFT JOIN` |
| « Un versement égal au minimum donne 8 % » | « Supérieur ou égal » donne le taux haut | `>=` |

## Étape 9 : raconter le sujet en deux minutes

Entraîne-toi à dire ceci, avec tes mots, sans regarder :

1. « Une coopérative a des motos, des livreurs, des dépôts et des zones. »
2. « Une tournée est un aller-retour d'un dépôt vers une zone. La distance dépend du couple dépôt-zone, donc j'ai une table `trajet`. »
3. « Je ne stocke que les faits : pour chaque tournée, la moto, le livreur, le trajet, les dates, la recette et le carburant. »
4. « Le bénéfice, les km totaux, le taux de panne et le salaire se calculent par des requêtes. »
5. « Le salaire dépend du versement de la moto pour la journée : je l'additionne, je le compare au minimum de la moto, puis j'applique 25 % ou 8 %. »
6. « Les pourcentages et les minimums changent : je ne les écrase jamais, j'ajoute une ligne datée, et pour un jour donné je prends la plus récente avant ce jour. Ainsi, les anciens salaires restent justes. »
7. « Les pannes sont des périodes ; une panne sans fin est en cours. Une moto est disponible si aucune panne ne couvre la date. »
8. « L'application PHP respecte le MVC : le modèle contient le SQL, le contrôleur coordonne, la vue affiche. »
