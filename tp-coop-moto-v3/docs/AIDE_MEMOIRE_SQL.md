# Aide-mémoire SQL du projet : les motifs à reconnaître

Une page pour **reconnaître quel outil SQL utiliser** devant un besoin. Tous les motifs ci-dessous sont utilisés dans le projet, avec des résultats vérifiés sur les données de test.

- Les explications complètes (pas à pas, pièges) sont dans la partie 3 de [GUIDE_COMPLET.md](GUIDE_COMPLET.md).
- Les requêtes exécutables sont dans [`database/04_requetes.sql`](../database/04_requetes.sql).

## 1. Quel motif choisir ?

```mermaid
flowchart TD
    Q{"Que veut-on ?"}
    Q -->|"un total, un nombre, une moyenne par catégorie"| P1["Motif 1 : GROUP BY + SUM / COUNT"]
    Q -->|"garder aussi ce qui n'a rien (une moto sans tournée)"| P2["Motif 2 : LEFT JOIN + COALESCE"]
    Q -->|"ceux qui n'ont jamais / pas à cette date"| P3["Motif 3 : LEFT JOIN + IS NULL"]
    Q -->|"la ou les lignes qui ont le maximum de leur groupe"| P4["Motif 4 : vue du MAX + jointure"]
    Q -->|"la valeur valable à une date donnée"| P5["Motif 5 : MAX(date_debut) ≤ jour"]
    Q -->|"compter des jours d'une période dans un mois"| P6["Motif 6 : GREATEST / LEAST / DATEDIFF + 1"]
    Q -->|"un résultat qui dépend d'une condition"| P7["Motif 7 : CASE WHEN"]
    Q -->|"un calcul trop long pour une requête"| P8["Motif 8 : découper en vues"]
```

## 2. L'ordre d'écriture d'une requête

```sql
SELECT   colonnes ou calculs à afficher
FROM     table de départ
JOIN     autre_table  ON condition de liaison
WHERE    filtre sur les LIGNES (avant regroupement)
GROUP BY colonnes qui forment un groupe
HAVING   filtre sur les GROUPES (après regroupement)
ORDER BY tri
```

**Règle d'or :** toute colonne du `SELECT` qui n'est pas dans une fonction d'agrégat doit être dans le `GROUP BY`.

## 3. Les huit motifs

### Motif 1 : un total par catégorie

**Besoin :** bénéfice par jour.

```sql
SELECT DATE(date_debut) AS jour, SUM(recette - carburant) AS benefice
FROM tournee
GROUP BY DATE(date_debut);
```

Squelette : `SELECT catégorie, SUM(valeur) FROM table GROUP BY catégorie`.
Résultat : 1ᵉʳ déc. 74 000 · 2 déc. 67 000 · 5 déc. 53 000.
Piège : oublier `DATE()` crée un groupe par heure.

### Motif 2 : garder les éléments sans correspondance

**Besoin :** bénéfice par moto, M3 comprise.

```sql
SELECT m.immatriculation, COALESCE(SUM(t.recette - t.carburant), 0) AS benefice
FROM moto m
LEFT JOIN tournee t ON t.id_moto = m.id_moto
GROUP BY m.id_moto, m.immatriculation;
```

Squelette : `table_principale LEFT JOIN table_liée ON ...` puis `COALESCE(agrégat, 0)`.
Résultat : M1 138 000 · M2 56 000 · **M3 0**.
Piège : un `JOIN` simple fait disparaître M3.

| Jointure | Garde | M3 (aucune tournée) |
| --- | --- | --- |
| `JOIN` (INNER) | Seulement les lignes avec correspondance des deux côtés | Disparaît |
| `LEFT JOIN` | Toutes les lignes de la table de gauche | Présente, avec `NULL` à droite |

### Motif 3 : chercher ce qui n'existe pas

**Besoin :** motos disponibles le 2 décembre (aucune panne ne couvre ce jour).

```sql
SELECT m.immatriculation
FROM moto m
LEFT JOIN panne p ON p.id_moto = m.id_moto
                 AND p.date_debut <= '2026-12-02'
                 AND (p.date_fin IS NULL OR p.date_fin >= '2026-12-02')
WHERE p.id_panne IS NULL;
```

Squelette : `A LEFT JOIN B ON (lien + conditions sur B) WHERE B.clé IS NULL`.
Résultat : M1, M2.
**Piège n°1 :** les conditions sur `B` vont dans le `ON`, pas dans le `WHERE`. Dans le `WHERE`, les lignes avec `NULL` seraient supprimées.

### Motif 4 : les lignes qui ont le maximum de leur groupe

**Besoin :** la tournée la plus rentable de chaque jour, ex æquo compris.

```sql
-- vue 1 : bénéfice par tournée      (v_benefice_tournee)
-- vue 2 : MAX(benefice) par jour    (v_benefice_max_jour)
SELECT b.jour, b.id_tournee, b.benefice
FROM v_benefice_tournee b
JOIN v_benefice_max_jour mx ON mx.jour = b.jour AND mx.benefice_max = b.benefice;
```

Squelette : calculer le `MAX` par groupe, puis joindre sur `groupe = groupe AND valeur = max`.
Résultat : 1ᵉʳ déc. T1 et T2 · 2 déc. T4 · 5 déc. T6.
Piège : `MAX()` seul donne la valeur, pas la ligne.

### Motif 5 : la valeur en vigueur à une date

**Besoin :** quel taux s'appliquait un jour donné ?

```sql
SELECT v.jour, MAX(p.date_debut) AS date_effet
FROM v_versement_jour v
JOIN param_salaire p ON p.date_debut <= v.jour
GROUP BY v.jour;
```

Squelette : `JOIN historique ON historique.date_debut <= jour`, puis `MAX(historique.date_debut)` par jour, puis on rejoint l'historique sur cette date.
Résultat : 1ᵉʳ et 2 déc. → ligne du 1ᵉʳ janvier · 5 déc. → ligne du 5 décembre.
Piège : sans `<= jour`, on utiliserait des valeurs du futur.

### Motif 6 : compter les jours d'une période dans un mois

**Besoin :** jours de panne en décembre pour une panne qui peut commencer ou finir hors du mois.

```sql
DATEDIFF(LEAST(COALESCE(p.date_fin, CURDATE()), @fin_mois),
         GREATEST(p.date_debut, @debut_mois)) + 1
```

Squelette : `DATEDIFF(LEAST(fin, fin_du_mois), GREATEST(début, début_du_mois)) + 1`.
Exemple : panne du 28 nov. au 3 déc., mois de décembre : début utile 1ᵉʳ déc., fin utile 3 déc., `DATEDIFF = 2`, donc **3 jours**.
Pièges : oublier le `+ 1` (une borne perdue) ; oublier `COALESCE` pour une panne en cours ; oublier le plafond `LEAST(100, ...)` du taux.

### Motif 7 : choisir selon une condition

**Besoin :** 25 % si le versement atteint le minimum, sinon 8 %.

```sql
CASE WHEN minimum IS NULL        THEN NULL
     WHEN versement >= minimum   THEN versement * taux_haut
     ELSE                             versement * taux_bas
END
```

Squelette : `CASE WHEN condition1 THEN valeur1 WHEN condition2 THEN valeur2 ELSE valeur3 END`. La **première** condition vraie gagne.
Piège : comparer avec `NULL` donne « inconnu », jamais « vrai » : sans le test `IS NULL` en premier, le `ELSE` appliquerait 8 % en silence.

### Motif 8 : découper un calcul en vues

**Besoin :** un calcul trop long (le salaire) pour une seule requête.

Squelette : une vue par étape, chaque vue utilisant la précédente. Dans ce projet : versement → minimum en vigueur → taux en vigueur → salaire (voir le schéma de [TABLES.md](TABLES.md), section 6).
Avantage : chaque étape se vérifie seule avec un simple `SELECT * FROM v_...`.

## 4. Les fonctions utilisées

| Fonction | Ce qu'elle fait | Exemple | Résultat |
| --- | --- | --- | --- |
| `SUM(x)` | Somme par groupe | `SUM(recette)` | 90 000 le 1ᵉʳ déc. |
| `COUNT(col)` | Nombre de lignes où `col` n'est pas `NULL` | `COUNT(t.id_tournee)` | 0 pour M3 |
| `MAX(x)` / `MIN(x)` | Plus grand / plus petit | `MAX(benefice)` | 25 000 le 1ᵉʳ déc. |
| `DATE(x)` | Garde le jour d'un `DATETIME` | `DATE('2026-12-01 10:00:00')` | 2026-12-01 |
| `YEAR(x)` / `MONTH(x)` | Année / mois d'une date | `MONTH('2026-12-05')` | 12 |
| `LAST_DAY(x)` | Dernier jour du mois | `LAST_DAY('2026-12-15')` | 2026-12-31 |
| `CURDATE()` | Date du jour | | |
| `DATEDIFF(a, b)` | Nombre de jours `a − b` | `DATEDIFF('2026-12-06','2026-12-02')` | 4 |
| `GREATEST(a, b)` / `LEAST(a, b)` | Le plus grand / petit de deux valeurs | `GREATEST(3, 8)` | 8 |
| `COALESCE(a, b)` | `a`, ou `b` si `a` est `NULL` | `COALESCE(NULL, 0)` | 0 |
| `x BETWEEN a AND b` | `x` entre `a` et `b`, bornes incluses | | |
| `x IS NULL` | `x` n'a pas de valeur | | |

## 5. `WHERE` ou `HAVING` ?

| | `WHERE` | `HAVING` |
| --- | --- | --- |
| Filtre | Les **lignes** | Les **groupes** |
| S'exécute | **Avant** `GROUP BY` | **Après** `GROUP BY` |
| Peut utiliser `SUM(...)` ? | Non | Oui |
| Exemple | `WHERE DATE(date_debut) = '2026-12-02'` | `HAVING SUM(recette - carburant) > 100000` |

## 6. Lire un message d'erreur SQL

| Message | Cause | Remède |
| --- | --- | --- |
| `Expression ... is not in GROUP BY clause` | Colonne non agrégée absente du `GROUP BY` | L'ajouter au `GROUP BY` |
| `Unknown column 'x'` | Faute de frappe, mauvaise table, ou alias utilisé trop tôt | Vérifier le nom et l'alias |
| `Column 'x' in field list is ambiguous` | Deux tables ont une colonne du même nom | Préfixer : `m.id_moto` |
| `Table '...' doesn't exist` | Mauvaise base ou import incomplet | Réimporter les scripts dans l'ordre |
| `Duplicate entry` | Une clé primaire ou `UNIQUE` existe déjà | Changer la valeur, ou vérifier la ligne existante |
| `Cannot add or update a child row` | Clé étrangère vers une ligne inexistante | Créer d'abord la ligne référencée |
| `Check constraint ... is violated` | Une règle `CHECK` est violée | Corriger la valeur |

## 7. Checklist avant d'exécuter une requête

1. Je sais dire **en français** ce que la requête doit renvoyer.
2. J'ai calculé le résultat **à la main** sur les données de test.
3. Chaque colonne non agrégée du `SELECT` est dans le `GROUP BY`.
4. Pour un `LEFT JOIN`, les conditions sur la table de droite sont dans le `ON`.
5. Je teste `IS NULL`, jamais `= NULL`.
6. Pour compter des jours entre deux dates, j'ai ajouté `+ 1`.
7. J'ai vérifié le cas limite : ligne sans correspondance, date de borne, valeur égale au seuil.
