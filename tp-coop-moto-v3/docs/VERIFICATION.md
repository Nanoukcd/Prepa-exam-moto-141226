# Vérification : jeu de test et résultats attendus

Principe : **calculer à la main avant d'exécuter**, puis comparer. Résultats vérifiés sur MariaDB 10.11 ; les mêmes requêtes sont exécutées par l'application.

## Jeu de test (`database/03_donnees.sql`)

| Élément | Contenu |
| --- | --- |
| Trajets (km) | Ankorondrano→Analakely 8, Ankorondrano→Ivandry 6, Anosizato→Analakely 10, Anosizato→Ivandry 14 |
| Minimums (depuis le 1er déc.) | M1 50 000, M2 40 000, M3 40 000 |
| Taux | 25 % / 8 % depuis le 1er janv. ; 30 % / 10 % depuis le 5 déc. |
| Pannes | M3 du 2 au 6 déc. ; M2 du 10 au 11 déc. |

| Tournée | Jour | Moto | Livreur | Trajet | Recette | Carburant | Ce qu'elle teste |
| --- | --- | --- | --- | --- | --- | --- | --- |
| T1 | 1 déc. | M1 | Rakoto | 1 (8 km) | 30 000 | 5 000 | deux tournées le même jour |
| T2 | 1 déc. | M1 | Rakoto | 2 (6 km) | 30 000 | 5 000 | idem, ex æquo avec T1 |
| T3 | 1 déc. | M2 | Rabe | 3 (10 km) | 30 000 | 6 000 | versement sous le minimum |
| T4 | 2 déc. | M1 | Rabe | 1 (8 km) | 40 000 | 5 000 | Rabe change de moto |
| T5 | 2 déc. | M2 | Rakoto | 4 (14 km) | 40 000 | 8 000 | versement **égal** au minimum |
| T6 | 5 déc. | M1 | Rakoto | 1 (8 km) | 60 000 | 7 000 | nouveaux taux |

## Résultats attendus

**Q1 : liste par jour**

| Jour | Moto | Livreur | Km | Recette | Carburant |
| --- | --- | --- | --- | --- | --- |
| 1 déc. | M1 | Rakoto | 14 | 60 000 | 10 000 |
| 1 déc. | M2 | Rabe | 10 | 30 000 | 6 000 |
| 2 déc. | M1 | Rabe | 8 | 40 000 | 5 000 |
| 2 déc. | M2 | Rakoto | 14 | 40 000 | 8 000 |
| 5 déc. | M1 | Rakoto | 8 | 60 000 | 7 000 |

**Q2 : bénéfice par moto** : M1 138 000 · M2 56 000 · M3 0

**Q3 : bénéfice par jour** : 1 déc. 74 000 · 2 déc. 67 000 · 5 déc. 53 000

**Q4 : plus rentables** : 1 déc. T1 et T2 (25 000, ex æquo) · 2 déc. T4 (35 000) · 5 déc. T6 (53 000)

**Q5 : disponibles** : le 2 déc. M1 et M2 · le 6 déc. M1 et M2 · le 7 déc. M1, M2 et M3

**Q6 : taux de pannes de décembre 2026** : M1 0 % · M2 8 % · M3 20 %

**Q7 : salaires**

| Jour | Livreur | Moto | Versement | Minimum | Taux | Salaire |
| --- | --- | --- | --- | --- | --- | --- |
| 1 déc. | Rabe | M2 | 30 000 | 40 000 | 8 % | 2 400 |
| 1 déc. | Rakoto | M1 | 60 000 | 50 000 | 25 % | 15 000 |
| 2 déc. | Rabe | M1 | 40 000 | 50 000 | 8 % | 3 200 |
| 2 déc. | Rakoto | M2 | 40 000 | 40 000 | 25 % | 10 000 |
| 5 déc. | Rakoto | M1 | 60 000 | 50 000 | 30 % | 18 000 |

## Scénarios à rejouer dans l'application

| # | Action | Résultat attendu |
| --- | --- | --- |
| 1 | Tournée M1 / Rakoto le 1er déc. de 8 h 30 à 9 h 30 | Refus : la moto a déjà une tournée sur ce créneau |
| 2 | Tournée sur M3 le 3 déc. | Refus : moto en panne |
| 3 | Tournée M1 avec Rabe le 1er déc. à 15 h | Refus : un autre livreur a déjà utilisé cette moto ce jour-là |
| 4 | Tournée dont la fin précède le début | Refus |
| 5 | Taux 40 % / 20 % à partir du 3 déc. | Refus : des tournées existent déjà à partir de cette date |
| 6 | Taux 40 % / 20 % à partir du 20 déc. | Accepté ; **les salaires du 1er au 5 déc. ne changent pas** |
| 7 | Minimum 99 999 sur M1 à partir du 3 déc. | Refus ; accepté à partir du 20 déc. |
| 8 | Panne de M3 à partir du 5 déc. | Refus : chevauche la panne existante |
| 9 | Panne de M1 à partir du 12 déc., sans fin, puis « Terminer » au 14 déc. | Accepté ; la panne apparaît d'abord « en cours » |
| 10 | Tournée M2 / Rakoto le 21 déc., recette 80 000 | Salaire calculé à 40 % (nouveau taux), minimum 40 000 : 32 000 |

Ces dix scénarios ont été exécutés sur l'application avant livraison avec ces résultats.

## Cas limites à vérifier en examen

- Moto **sans tournée** (M3) : apparaît avec 0 dans le bénéfice.
- Moto **sans panne** (M1) : apparaît avec 0 % dans le taux.
- **Premier et dernier jour** d'une panne : moto indisponible.
- Panne **à cheval sur deux mois** : seuls les jours du mois comptent.
- Versement **égal** au minimum : taux haut (≥).
- **Minimum absent** : « minimum non défini », pas de 8 % silencieux.
