# Aide-mémoire des requêtes

Ce document est un **résumé**. Les explications complètes (construction étape par étape, résultats intermédiaires, pièges) sont dans la **partie 3 de [GUIDE_COMPLET.md](GUIDE_COMPLET.md)**. Les requêtes exécutables sont dans [`database/04_requetes.sql`](../database/04_requetes.sql), et dans `app/Models/` pour l'application. Résultats attendus : [VERIFICATION.md](VERIFICATION.md).

## Rappel : l'ordre d'écriture d'une requête

```
SELECT   colonnes à afficher
FROM     table de départ
JOIN     tables à relier  ON condition
WHERE    filtre sur les LIGNES, avant le regroupement
GROUP BY colonnes qui forment un groupe
HAVING   filtre sur les GROUPES, après le regroupement
ORDER BY tri
```

Règle d'or de `GROUP BY` : toute colonne du `SELECT` qui n'est pas dans une fonction d'agrégat doit être dans le `GROUP BY`.

## Les sept requêtes en une ligne

| # | Question | Idée | Où |
| --- | --- | --- | --- |
| Q1 | Liste par jour (moto, livreur, km, recette, carburant) | 3 `JOIN` + `GROUP BY` jour, moto, livreur + `SUM` | `TourneeModel::listeDuJour` |
| Q2 | Bénéfice par moto | `LEFT JOIN` + `SUM(recette - carburant)` + `COALESCE(…, 0)` | `TourneeModel::beneficeParMoto` |
| Q3 | Bénéfice par jour | `GROUP BY DATE(date_debut)` | `TourneeModel::beneficeParJour` |
| Q4 | Tournées les plus rentables par jour | Vue « bénéfice max du jour » + jointure sur l'égalité (ex æquo conservés) | `TourneeModel::plusRentables` |
| Q5 | Motos disponibles à une date | `LEFT JOIN` des pannes qui couvrent la date, puis `WHERE p.id_panne IS NULL` | `PanneModel::disponibles` |
| Q6 | Taux de pannes du mois | Couper chaque panne au mois (`GREATEST` / `LEAST`), `DATEDIFF + 1`, ÷ 25 × 100, plafond 100 | `PanneModel::tauxMensuel` |
| Q7 | Salaire journalier | Quatre vues empilées, puis `CASE WHEN` | `SalaireModel::salaires` |

## Les vues (`database/02_vues.sql`)

| Vue | Contenu |
| --- | --- |
| `v_benefice_tournee` | Bénéfice de chaque tournée |
| `v_benefice_max_jour` | Meilleur bénéfice de chaque jour |
| `v_versement_jour` | Total des recettes par livreur, moto et jour |
| `v_min_effet` | Date d'effet du minimum en vigueur, par moto et jour |
| `v_taux_effet` | Date d'effet des taux en vigueur, par jour |
| `v_salaire_jour` | Minimum, taux et salaire de chaque livreur et jour |

## Notions à retenir

- **`LEFT JOIN`** garde toute la table de gauche ; les conditions sur la table de droite vont dans le `ON`.
- **`IS NULL`** (jamais `= NULL`) teste l'absence de valeur ; `COALESCE(a, b)` remplace `NULL` par `b`.
- **Historique par date d'effet** : la valeur en vigueur un jour J est la ligne de `date_debut` la plus récente parmi celles ≤ J, soit `MAX(date_debut)` avec `date_debut <= J`.
- **Bornes incluses** : `DATEDIFF(fin, début) + 1` pour compter les deux jours extrêmes.
