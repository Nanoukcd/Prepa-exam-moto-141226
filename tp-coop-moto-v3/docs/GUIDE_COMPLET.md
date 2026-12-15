# Guide complet du TP : comprendre, construire, reprendre le contrôle

> **Pour qui ?** Pour toi, comme si tu débutais complètement. Rien n'est supposé connu : chaque mot technique est expliqué la première fois qu'il apparaît, avec une note de bas de page numérotée (les définitions sont toutes en fin de document).
>
> **Pourquoi ce guide ?** Pour que le projet ne soit plus une « boîte noire ». À la fin, tu dois pouvoir : expliquer chaque table et chaque requête avec tes mots, refaire le projet de zéro, et le modifier sans avoir peur de tout casser.
>
> **Comment le lire ?** Dans l'ordre la première fois. Ensuite, chaque partie se relit seule.

## Plan

1. Partie 1 : comprendre le sujet en profondeur
2. Partie 2 : concevoir la base de données, pas à pas
3. Partie 3 : les requêtes SQL, une par une
4. Partie 4 : l'application PHP, comment ça marche vraiment
5. Partie 5 : installer et lancer sur Mac avec MAMP
6. Partie 6 : prendre le contrôle, modifier le projet
7. Partie 7 : préparer l'examen
8. Annexe : les requêtes « avancées » que tu croiseras
9. Glossaire

### Repère : ce que tu sais déjà et ce qui est nouveau

Tu m'as dit connaître : les requêtes simples, les jointures, les vues, les agrégats (`SUM`, `COUNT`…) et `CASE WHEN`. J'ai donc **refait le SQL du projet** pour qu'il repose presque uniquement là-dessus (jointures, agrégats, vues, `CASE WHEN`). Les quelques notions nouvelles sont marquées 🆕 et expliquées de zéro dans la partie 3. L'annexe explique les autres requêtes que tu as pu voir dans mon premier document (`RANK() OVER`, `WITH`, `EXISTS`…) et que le projet n'utilise plus.

---

# Partie 1 : comprendre le sujet en profondeur

## 1.1 L'histoire, racontée simplement

Une **coopérative** (une association de livreurs qui partagent leurs moyens) d'Antananarivo possède plusieurs **motos**. Des **livreurs** conduisent ces motos pour livrer des colis.

Voici une journée type :

1. Rakoto prend la moto M1 au **dépôt** d'Ankorondrano (le lieu où sont stockés les colis).
2. Il livre dans la **zone** d'Analakely, puis revient au dépôt. Cet aller-retour s'appelle une **tournée**.
3. Pendant la tournée, il encaisse de l'argent : les frais de livraison. On appelle cela la **recette**. Il met aussi de l'essence : c'est le **carburant**.
4. L'après-midi, il fait une autre tournée avec la même moto vers Ivandry.
5. Le soir, la coopérative additionne les recettes de la moto pour la journée : c'est le **versement**. Rakoto reçoit un **salaire** qui dépend de ce versement.

Le lendemain, un autre livreur peut utiliser M1, et Rakoto peut prendre M2. Mais personne ne change de moto **pendant** une tournée.

Parfois une moto tombe en **panne** pendant quelques jours : elle ne peut pas travailler.

**Ton travail** : construire un programme qui enregistre tout cela et qui répond à des questions comme « combien la coopérative a-t-elle gagné hier ? », « quelle moto est libre jeudi ? », « combien doit-on payer Rakoto pour lundi ? ».

## 1.2 Le vocabulaire du sujet

| Mot | Sens | Exemple |
| --- | --- | --- |
| Dépôt | Lieu de départ et de retour | Ankorondrano |
| Zone | Quartier de livraison | Analakely, Ivandry |
| Tournée | Départ d'un dépôt vers une zone, puis retour | Lundi 8 h–9 h, Ankorondrano → Analakely |
| Recette | Argent encaissé pendant une tournée (frais de livraison) | 30 000 Ar |
| Carburant | Argent dépensé en essence pour la tournée | 5 000 Ar |
| Bénéfice | Ce qu'il reste : **recette − carburant** | 25 000 Ar |
| Versement | Total des recettes **d'une moto sur une journée** | 60 000 Ar |
| Versement minimum | Seuil propre à chaque moto, fixé par la coopérative | 50 000 Ar |
| Taux de salaire | Pourcentage du versement donné au livreur : 25 % si le seuil est atteint, 8 % sinon | 25 % |
| Panne | Période pendant laquelle une moto est inutilisable | du 2 au 6 décembre |
| Taux de pannes | Part du mois perdue à cause des pannes : jours de panne ÷ 25 jours de travail | 5 ÷ 25 = 20 % |

L'unité d'argent est l'Ariary (Ar).

## 1.3 Ce que l'énoncé demande, traduit en « questions pour la base »

Une règle utile : **chaque phrase de l'énoncé devient une question que la base doit savoir poser, ou une information qu'elle doit savoir garder.** Voici la traduction.

### Bloc A : ce qu'il faut **saisir** (les faits)

| L'énoncé dit… | La base doit garder… |
| --- | --- |
| On saisit les tournées avec dates et heures de début et fin | Pour chaque tournée : début, fin (date **et** heure) |
| Recette et carburant par tournée | Deux montants par tournée |
| La distance d'une tournée est connue d'avance selon le dépôt et la zone | Une liste des distances pour chaque couple (dépôt, zone) |
| Une moto a un versement minimum, qu'on saisit | Un montant par moto |
| On note les périodes de panne | Pour chaque panne : moto, début, fin |
| Les pourcentages (25 % / 8 %) sont modifiables | Les deux taux, qu'on peut changer |

### Bloc B : ce qu'il faut **afficher**

| Demande | En clair |
| --- | --- |
| Liste par jour des motos et du livreur, avec km, recette, carburant | Pour un jour donné, un tableau « moto / livreur / km / recette / carburant » |
| Bénéfice par moto | Pour chaque moto, la somme de (recette − carburant) |
| Bénéfice par jour | Pour chaque jour, la somme de (recette − carburant) |
| Tournées les plus rentables par jour | Pour chaque jour, la ou les tournées au plus grand bénéfice |
| Motos disponibles à une date | Les motos sans panne ce jour-là |
| Taux de pannes par mois et par moto | Pour chaque moto, jours de panne du mois ÷ 25 |

### Bloc C : ce qu'il faut **calculer** (le plus difficile)

| Demande | En clair |
| --- | --- |
| Salaire du livreur par jour | Additionner les recettes de la moto ce jour-là, comparer au minimum, appliquer 25 % ou 8 % |
| Modifier les pourcentages | Pouvoir changer 25 % en 30 % |
| Les anciens salaires restent corrects | **Changer les taux ne doit pas modifier les salaires déjà calculés pour le passé** |

## 1.4 Les quatre pièges cachés du sujet

Un bon étudiant ne fait pas que lire : il repère ce qui complique. Voici les quatre pièges. Chacun a une conséquence directe sur la conception.

**Piège 1 : la distance dépend du couple (dépôt, zone).**
« Selon le dépôt et la zone » signifie que la distance d'Analakely n'est pas la même si on part d'Ankorondrano (8 km) ou d'Anosizato (10 km). On ne peut donc pas ranger la distance dans la fiche « zone » (elle ne peut pas avoir deux valeurs), ni dans la fiche « dépôt ». Il faut une table pour les **couples**. C'est le premier *many-to-many*[^mn] du projet (voir 2.4).

**Piège 2 : un livreur change de moto selon les jours.**
Donc on ne peut pas écrire « Rakoto conduit M1 » une fois pour toutes dans la fiche de Rakoto. L'association « qui a conduit quelle moto » doit être enregistrée **à chaque tournée**. C'est le deuxième *many-to-many*.

**Piège 3 : les valeurs changent dans le temps, mais le passé doit rester vrai.**
Si la coopérative passe un jour de 25 % à 30 %, le salaire du 1er décembre doit rester calculé à 25 %. Si on écrase simplement 25 par 30, le salaire du passé changerait. Il faut **garder l'historique**. Idem pour le versement minimum, même si l'énoncé en parle moins : si le minimum change, les anciens salaires changeraient aussi.

**Piège 4 : le versement concerne la moto et la journée, pas une tournée.**
Si Rakoto fait deux tournées de 30 000 Ar avec M1 dans la journée et que le minimum est 50 000, le versement est 60 000 (≥ 50 000) : il touche **25 % de 60 000 = 15 000**. Si on appliquait la règle tournée par tournée, on obtiendrait 8 % de 30 000 deux fois = 4 800. Le résultat est complètement différent. Il faut d'abord **additionner**, puis comparer.

## 1.5 Les hypothèses (ce que l'énoncé ne dit pas)

Un énoncé laisse toujours des zones floues. Plutôt que de les ignorer, on les écrit. Voici les choix faits dans ce projet. **Demande au prof de les confirmer.**

| Question floue | Choix retenu | Si le prof répond autre chose |
| --- | --- | --- |
| La distance donnée est-elle l'aller seul ou l'aller-retour ? | Distance de la **tournée complète** | Si c'est l'aller seul, multiplier par 2 dans la requête Q1 (voir 6.3) |
| Le bénéfice est-il avant ou après le salaire ? | Bénéfice = recette − carburant (le salaire n'est pas retiré) | Il faudrait soustraire le salaire dans les vues |
| Une moto peut-elle être conduite par deux livreurs le même jour ? | Non (l'application le refuse) | Il faudrait préciser à qui va le versement |
| Un mois compte combien de jours de travail ? | 25 jours (donné par l'énoncé) ; les jours de panne sont comptés en jours calendaires | Adapter la formule |
| Que faire si un mois entier est en panne (31 jours > 25) ? | Plafonner à 100 % | — |

---

# Partie 2 : concevoir la base de données, pas à pas

## 2.1 Les trois mots de base

Une **base de données**[^bdd] est un classeur géant et très organisé. Elle contient des **tables**[^table].

Une table, c'est un tableau : chaque **colonne** est une information (nom, date…), chaque **ligne** est un enregistrement (une moto, une tournée…).

Voici la table `moto` :

| id_moto | immatriculation |
| --- | --- |
| 1 | M1 |
| 2 | M2 |
| 3 | M3 |

- **Clé primaire**[^cle-primaire] (*primary key*) : une colonne dont la valeur est **unique** pour chaque ligne et qui permet de l'identifier sans ambiguïté. Ici `id_moto`. Comme un numéro de carte d'identité.
- **Clé étrangère**[^cle-etrangere] (*foreign key*) : une colonne qui contient la clé primaire d'une **autre** table, pour y faire référence. Dans la table `tournee`, la colonne `id_moto` vaut `1` : « cette tournée a été faite par la moto numéro 1 ». On n'écrit pas « M1 » partout : on écrit un numéro, et on retrouve la fiche avec une jointure.

Pourquoi faire ainsi ? Si on recopiait « M1 » dans chaque tournée, une faute de frappe (« Ml », « M-1 ») créerait une moto fantôme et les totaux seraient faux. Avec un numéro qui renvoie vers **une seule fiche**, chaque information est écrite **une seule fois**. C'est le principe fondamental de la conception d'une base.

## 2.2 La méthode pour trouver les tables

On ne devine pas, on suit une méthode en trois étapes.

**Étape 1 : repérer les « choses » du sujet.** Prends l'énoncé et souligne les noms qui désignent des choses dont on veut garder une fiche : dépôt, zone, moto, livreur, tournée, panne. Ces choses deviennent des tables. (« Recette » et « carburant » ne sont pas des choses : ce sont des informations *sur* une tournée, donc des colonnes.)

**Étape 2 : trouver les liens entre elles.** Pour chaque paire de choses, pose **deux questions** :

> 1. Un A peut-il être lié à plusieurs B ?
> 2. Un B peut-il être lié à plusieurs A ?

| Paire | Question 1 | Question 2 | Type |
| --- | --- | --- | --- |
| Moto → Tournée | Une moto fait plusieurs tournées ? **Oui** | Une tournée a plusieurs motos ? **Non** | « un-à-plusieurs » (1:N) |
| Livreur → Tournée | Oui | Non | 1:N |
| Moto → Panne | Une moto a plusieurs pannes ? **Oui** | Une panne concerne plusieurs motos ? **Non** | 1:N |
| Dépôt ↔ Zone | Un dépôt dessert plusieurs zones ? **Oui** | Une zone est desservie par plusieurs dépôts ? **Oui** | **plusieurs-à-plusieurs (N:N)** |
| Moto ↔ Livreur | Une moto est conduite par plusieurs livreurs (au fil du temps) ? **Oui** | Un livreur conduit plusieurs motos ? **Oui** | **N:N** |

**Étape 3 : placer les clés étrangères.**

- Pour un lien **1:N**, la clé étrangère va dans la table du côté « N » (le côté « plusieurs »). La tournée contient `id_moto`, pas l'inverse. Pense : une moto aurait une liste infinie de tournées, il est impossible de les ranger dans une seule case de la fiche moto ; en revanche chaque tournée n'a qu'**une** moto.
- Pour un lien **N:N**, aucune des deux tables ne peut contenir la clé de l'autre (il faudrait plusieurs valeurs dans une case). On crée une **table intermédiaire** (aussi appelée **table de liaison**[^liaison]) qui contient les deux clés étrangères.

## 2.3 Le résultat : les tables du projet

```
depot ──1:N── trajet ──N:1── zone
                 │ 1:N
moto ──1:N── tournee ──N:1── livreur
 ├──1:N── panne
 └──1:N── versement_min

param_salaire   (table indépendante : valeurs globales, retrouvées par la date)
```

Lecture : « depot 1:N trajet » signifie « un dépôt a plusieurs lignes dans `trajet` ». Voici pourquoi chaque table existe.

| Table | Colonnes principales | Pourquoi |
| --- | --- | --- |
| `depot` | `id_depot`, `nom` | Une fiche par dépôt |
| `zone` | `id_zone`, `nom` | Une fiche par zone |
| `trajet` | `id_trajet`, `id_depot`, `id_zone`, `distance_km` | Table de liaison dépôt ↔ zone, qui porte la distance |
| `moto` | `id_moto`, `immatriculation` | Une fiche par moto |
| `livreur` | `id_livreur`, `nom` | Une fiche par livreur |
| `tournee` | `id_tournee`, `id_moto`, `id_livreur`, `id_trajet`, `date_debut`, `date_fin`, `recette`, `carburant` | Le fait central : qui, avec quoi, où, quand, combien |
| `panne` | `id_panne`, `id_moto`, `date_debut`, `date_fin` | Une ligne par période de panne |
| `versement_min` | `id_moto`, `date_debut`, `montant` | Minimum de chaque moto, avec historique |
| `param_salaire` | `date_debut`, `taux_haut`, `taux_bas` | Les pourcentages, avec historique |

## 2.4 Le many-to-many en profondeur

C'est la notion qui t'a le plus intrigué, donc prenons le temps.

### Cas 1 : dépôt et zone, résolu par `trajet`

Imagine qu'on mette la distance dans la table `zone` :

| id_zone | nom | distance_km |
| --- | --- | --- |
| 1 | Analakely | ??? |

Quelle valeur écrire : 8 (depuis Ankorondrano) ou 10 (depuis Anosizato) ? Impossible : **la distance n'appartient pas à la zone, elle appartient au couple**. La bonne solution est une table où **chaque ligne est un couple** :

| id_trajet | id_depot | id_zone | distance_km |
| --- | --- | --- | --- |
| 1 | 1 (Ankorondrano) | 1 (Analakely) | 8 |
| 2 | 1 (Ankorondrano) | 2 (Ivandry) | 6 |
| 3 | 2 (Anosizato) | 1 (Analakely) | 10 |
| 4 | 2 (Anosizato) | 2 (Ivandry) | 14 |

La tournée n'a plus besoin de deux clés (dépôt et zone) : elle pointe vers **un trajet**, et ce trajet donne le dépôt, la zone et la distance d'un coup. On empêche aussi les doublons (deux lignes pour le même couple) avec une contrainte `UNIQUE (id_depot, id_zone)`.

### Cas 2 : moto et livreur, résolu par `tournee`

Sur le calendrier :

| Jour | Moto | Livreur |
| --- | --- | --- |
| 1er déc. | M1 | Rakoto |
| 1er déc. | M2 | Rabe |
| 2 déc. | M1 | Rabe |
| 2 déc. | M2 | Rakoto |

Rakoto a conduit M1 puis M2 ; M1 a été conduite par Rakoto puis Rabe. C'est bien du plusieurs-à-plusieurs. La table `tournee` joue déjà le rôle de table de liaison, **avec en plus** ses propres informations (heures, recette, carburant). On n'ajoute donc **pas** une table `moto_livreur` : elle répéterait ce que `tournee` sait déjà, et pourrait se contredire.

Et la règle « on ne change pas de moto en cours de tournée » ? Elle est **automatiquement respectée** : une ligne de `tournee` n'a qu'une colonne `id_moto` et qu'une colonne `id_livreur`. Aucune règle supplémentaire n'est nécessaire.

## 2.5 Les valeurs qui changent dans le temps : l'historique

### Le problème

Table naïve :

| taux_haut | taux_bas |
| --- | --- |
| 0.25 | 0.08 |

Quand la coopérative passe à 30 %, on écrase : `0.30`. Résultat : le salaire du 1er décembre, recalculé aujourd'hui, utilise 30 % au lieu de 25 %. Le passé est faussé.

### La solution : ajouter une ligne, ne jamais écraser

| date_debut | taux_haut | taux_bas |
| --- | --- | --- |
| 2026-01-01 | 0.25 | 0.08 |
| 2026-12-05 | 0.30 | 0.10 |

Chaque ligne signifie « **à partir de cette date**, les taux sont ceux-là ». Pour un jour donné, le taux valable est :

> **la ligne dont `date_debut` est la plus récente parmi celles qui sont ≤ au jour concerné.**

Sur une frise :

```
2026-01-01 ──────────────── 2026-12-05 ─────────────▶
   25 % / 8 %                  30 % / 10 %

Le 1er décembre  → dernière ligne ≤ 1er déc. = 2026-01-01 → 25 %
Le 5 décembre    → dernière ligne ≤ 5 déc.   = 2026-12-05 → 30 %
Le 20 décembre   → dernière ligne ≤ 20 déc.  = 2026-12-05 → 30 %
```

En SQL, « la plus récente parmi celles ≤ jour » s'écrit avec `MAX(date_debut)` et une condition `date_debut <= jour`. Tu verras cela en détail en 3.7.

La même idée sert pour `versement_min` (une ligne par moto et par date d'effet). On dit parfois que c'est un « historique par date d'effet »[^scd].

### La protection dans l'application

Pour qu'une saisie ne puisse pas fausser le passé, l'application **refuse** d'ajouter un taux ou un minimum dont la date est antérieure ou égale à une tournée déjà enregistrée. (Voir `app/Models/SalaireModel.php`.)

## 2.6 Pannes : dates sans heures, et « pas encore finie »

- `panne.date_debut` et `panne.date_fin` sont de type `DATE`[^date] (un jour, sans heure) : une panne se raisonne en jours. Si on utilisait `DATETIME` (jour **et** heure), une panne commencée le 5 à 8 h ne couvrirait pas le 5 à minuit pour l'ordinateur, et la moto semblerait libre ce jour-là.
- `date_fin` peut valoir `NULL`[^null] (« pas de valeur ») : cela signifie **panne encore en cours**. Sans cela, on ne pourrait pas saisir une panne dont on ignore la fin.

À l'inverse, `tournee.date_debut` et `date_fin` sont des `DATETIME` : on a besoin des heures pour vérifier qu'une moto ne fait pas deux tournées en même temps.

## 2.7 Lire le script de création, ligne par ligne

Le fichier `database/01_schema.sql` crée les tables. Voici les mots que tu y verras.

```sql
CREATE TABLE trajet (
    id_trajet   INT AUTO_INCREMENT PRIMARY KEY,
    id_depot    INT NOT NULL,
    id_zone     INT NOT NULL,
    distance_km DECIMAL(6,2) NOT NULL CHECK (distance_km > 0),
    UNIQUE (id_depot, id_zone),
    FOREIGN KEY (id_depot) REFERENCES depot(id_depot),
    FOREIGN KEY (id_zone)  REFERENCES zone(id_zone)
);
```

| Morceau | Sens |
| --- | --- |
| `CREATE TABLE trajet (...)` | Crée une table nommée `trajet` |
| `id_trajet INT` | Colonne de type nombre entier |
| `AUTO_INCREMENT` | La base numérote toute seule : 1, 2, 3… |
| `PRIMARY KEY` | Clé primaire : unique et obligatoire |
| `NOT NULL` | La colonne ne peut pas être vide |
| `DECIMAL(6,2)` | Nombre décimal : 6 chiffres au total dont 2 après la virgule (jusqu'à 9999,99) |
| `CHECK (distance_km > 0)` | Règle : la valeur doit être positive. La base refuse toute ligne qui la viole |
| `UNIQUE (id_depot, id_zone)` | Interdit d'avoir deux lignes avec le même couple |
| `FOREIGN KEY (id_depot) REFERENCES depot(id_depot)` | Contrainte : `id_depot` doit exister dans la table `depot`. Impossible d'inventer un dépôt |

Autres types utilisés :

- `VARCHAR(100)` : texte de 100 caractères maximum.
- `DATETIME` : date + heure. `DATE` : date seule.

À retenir : **ces contraintes sont des garde-fous**. Elles empêchent la base de contenir des données absurdes, même si le programme PHP a un bug. Note : `CHECK` est appliqué par MySQL 8.0.16 et plus ; sur les versions plus anciennes il est lu mais ignoré. L'application PHP refait donc les mêmes vérifications.

## 2.8 Les vues : découper un calcul difficile

Une **vue**[^vue] est une requête à qui on donne un nom, et qu'on utilise ensuite **comme si c'était une table**. Tu sais déjà les créer (`CREATE VIEW`). Ici, elles servent à **découper un calcul compliqué en petites étapes lisibles**, chacune facile à vérifier seule.

Le fichier `database/02_vues.sql` définit six vues :

| Vue | Contenu | Sert à |
| --- | --- | --- |
| `v_benefice_tournee` | Bénéfice de chaque tournée | Q4 |
| `v_benefice_max_jour` | Meilleur bénéfice de chaque jour | Q4 |
| `v_versement_jour` | Total des recettes par livreur, moto et jour | Q7 |
| `v_min_effet` | Pour chaque (moto, jour), la date d'effet du minimum | Q7 |
| `v_taux_effet` | Pour chaque jour, la date d'effet des taux | Q7 |
| `v_salaire_jour` | Le salaire final | Q7 |

Elles s'empilent comme des briques : `v_salaire_jour` utilise `v_min_effet`, qui utilise `v_versement_jour`.

## 2.9 Les données de test

Une base vide ne prouve rien. On remplit donc des **données de test** choisies avec soin pour **piéger** chaque règle. Ici (`03_donnees.sql`) :

| Situation à tester | Comment elle est couverte |
| --- | --- |
| Deux tournées le même jour pour la même moto | T1 et T2, le 1er décembre, M1 |
| Un livreur qui change de moto | Rakoto : M1 le 1er, M2 le 2 |
| Un versement **exactement égal** au minimum | T5 : 40 000 pour un minimum de 40 000 |
| Un changement de taux | 30 %/10 % à partir du 5 décembre |
| Deux tournées ex æquo en bénéfice | T1 et T2 (25 000 chacune) |
| Une moto sans aucune tournée | M3 |
| Une moto sans aucune panne | M1 |
| Une panne de 5 jours | M3, du 2 au 6 décembre |

Les tournées, avec les numéros que tu retrouveras partout dans ce guide :

| id_tournee | id_moto | id_livreur | id_trajet | date_debut | recette | carburant |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | 1 (M1) | 1 (Rakoto) | 1 | 2026-12-01 08:00 | 30 000 | 5 000 |
| 2 | 1 (M1) | 1 (Rakoto) | 2 | 2026-12-01 10:00 | 30 000 | 5 000 |
| 3 | 2 (M2) | 2 (Rabe) | 3 | 2026-12-01 08:00 | 30 000 | 6 000 |
| 4 | 1 (M1) | 2 (Rabe) | 1 | 2026-12-02 08:00 | 40 000 | 5 000 |
| 5 | 2 (M2) | 1 (Rakoto) | 4 | 2026-12-02 08:00 | 40 000 | 8 000 |
| 6 | 1 (M1) | 1 (Rakoto) | 1 | 2026-12-05 08:00 | 60 000 | 7 000 |

Les minimums : M1 = 50 000, M2 = 40 000, M3 = 40 000 (depuis le 1er décembre). Les taux : 25 %/8 % depuis le 1er janvier, 30 %/10 % depuis le 5 décembre.

**Méthode d'examen** : avant d'exécuter une requête, calcule le résultat **à la main** sur ces données. Si ton résultat et celui de l'ordinateur diffèrent, tu as appris quelque chose.

---

# Partie 3 : les requêtes SQL, une par une

Toutes les requêtes sont dans `database/04_requetes.sql`. Pour chacune, on suit le même chemin : **la question en français → la réflexion → la construction par étapes (avec les résultats réels) → la requête finale → les pièges.**

## 3.0 Les notions 🆕 dont tu auras besoin

Presque tout ce qu'on va faire utilise ce que tu connais. Voici les quelques nouveautés, avec un mini-exemple chacune. Reviens ici dès qu'un mot te bloque.

### 🆕 `DATE(x)` : garder seulement le jour

Une colonne `DATETIME` contient un jour **et** une heure. `DATE()` enlève l'heure.

```sql
SELECT DATE('2026-12-01 10:00:00') AS d;      --> 2026-12-01
```

On s'en sert pour regrouper les tournées par jour : sans cela, 8 h et 10 h seraient deux « jours » différents.

### 🆕 `CURDATE()` et `LAST_DAY()`

- `CURDATE()` : la date d'aujourd'hui.
- `LAST_DAY('2026-12-15')` : le dernier jour du mois de cette date → `2026-12-31`.

### 🆕 Comparer des dates

Les dates s'écrivent `AAAA-MM-JJ` (année, mois, jour). Dans ce format, l'ordre alphabétique est aussi l'ordre chronologique, donc on peut utiliser `<`, `<=`, `>`, `>=`, `=` :

```sql
SELECT '2026-12-05' >= '2026-12-01';          --> 1   (1 = vrai, 0 = faux)
```

### 🆕 `BETWEEN a AND b`

« Entre a et b, **bornes comprises** » : `jour BETWEEN '2026-12-01' AND '2026-12-05'` équivaut à `jour >= '2026-12-01' AND jour <= '2026-12-05'`.

### 🆕 `NULL` et `IS NULL`

`NULL` veut dire « pas de valeur / inconnu ». Ce n'est **ni 0, ni vide**. Règle capitale : comparer avec `NULL` ne donne **ni vrai ni faux**, mais « inconnu ».

```sql
SELECT NULL >= 5 AS a, NULL IS NULL AS b, 5 >= 5 AS c;
--   a     b   c
--  NULL   1   1
```

- `NULL >= 5` donne `NULL` (inconnu), pas « faux ».
- Pour tester si une valeur est vide, on écrit **`IS NULL`** (ou `IS NOT NULL`), jamais `= NULL`.

Conséquence pratique : un `WHERE` ne garde que les lignes où la condition est **vraie**. Une condition « inconnue » écarte la ligne.

### 🆕 `COALESCE(a, b)` : « a, sinon b »

Renvoie `a` s'il n'est pas `NULL`, sinon `b`.

```sql
SELECT COALESCE(NULL, 'x') AS c1, COALESCE('2026-12-06', 'x') AS c2;
--   c1   c2
--   x    2026-12-06
```

On s'en sert pour transformer un résultat vide en 0, ou une panne sans fin (`NULL`) en « aujourd'hui ».

### 🆕 `DATEDIFF(a, b)` : nombre de jours entre deux dates

`DATEDIFF(a, b)` = `a − b` en jours. **Attention aux bornes** : du 2 au 6 décembre, il y a 5 jours (2, 3, 4, 5, 6), mais `DATEDIFF` donne 4. Il faut donc **ajouter 1** pour compter les deux bornes.

```sql
SELECT DATEDIFF('2026-12-06', '2026-12-02') AS ecart,
       DATEDIFF('2026-12-06', '2026-12-02') + 1 AS jours;
--   ecart  jours
--     4      5
```

### 🆕 `GREATEST(a, b)` et `LEAST(a, b)`

Le plus grand / le plus petit de deux valeurs (nombres **ou dates**).

```sql
SELECT GREATEST(3, 8) AS g, LEAST(3, 8) AS l;     --   g = 8,  l = 3
```

Ils servent à « couper » une panne aux bornes d'un mois (Q6).

### 🆕 Les variables `@nom`

`SET @jour = '2026-12-02';` range une valeur dans une variable qu'on réutilise dans les requêtes suivantes (`WHERE ... = @jour`). C'est pratique pour changer le jour testé **en un seul endroit**. Elles n'existent que dans la session SQL en cours.

### 🆕 Le motif « LEFT JOIN + IS NULL » (chercher ce qui n'existe pas)

Tu connais `LEFT JOIN` (garde toutes les lignes de gauche). Astuce : après un `LEFT JOIN`, les lignes de gauche **sans correspondance** ont `NULL` dans les colonnes de droite. En filtrant sur `... IS NULL`, on obtient « les éléments de gauche pour lesquels il n'existe **rien** ». On s'en sert en Q5.

---

## 3.1 Q1 : liste par jour (moto, livreur, km, recette, carburant)

**La question :** « Pour chaque jour, quelles motos ont roulé, avec quel livreur, combien de km, quelle recette, quel carburant ? »

### Réflexion

- Les chiffres (recette, carburant) sont dans `tournee`. Les **noms** (moto, livreur) sont dans d'autres tables : il faut des **jointures**.
- Les **km** viennent de `trajet` (via `id_trajet`).
- Une moto peut faire plusieurs tournées dans la journée, mais on veut **une ligne par moto et par jour** : il faut **regrouper** et **additionner**.

### Étape 1 : voir les données brutes

```sql
SELECT id_tournee, id_moto, id_livreur, id_trajet, date_debut, recette, carburant FROM tournee;
```

On obtient des numéros (`id_moto = 1`), pas des noms. Illisible pour un humain.

### Étape 2 : remplacer les numéros par les noms (jointures)

```sql
SELECT t.id_tournee, m.immatriculation AS moto, l.nom AS livreur,
       tr.distance_km, t.recette, t.carburant
FROM tournee t
JOIN moto    m  ON m.id_moto    = t.id_moto
JOIN livreur l  ON l.id_livreur = t.id_livreur
JOIN trajet  tr ON tr.id_trajet = t.id_trajet
ORDER BY t.id_tournee;
```

Résultat :

| id_tournee | moto | livreur | distance_km | recette | carburant |
| --- | --- | --- | --- | --- | --- |
| 1 | M1 | Rakoto | 8.00 | 30000 | 5000 |
| 2 | M1 | Rakoto | 6.00 | 30000 | 5000 |
| 3 | M2 | Rabe | 10.00 | 30000 | 6000 |
| 4 | M1 | Rabe | 8.00 | 40000 | 5000 |
| 5 | M2 | Rakoto | 14.00 | 40000 | 8000 |
| 6 | M1 | Rakoto | 8.00 | 60000 | 7000 |

Lecture d'une jointure : `JOIN moto m ON m.id_moto = t.id_moto` signifie « pour chaque tournée, va chercher dans `moto` la ligne dont `id_moto` est égal à celui de la tournée ». Les lettres `t`, `m`, `l`, `tr` sont des **alias** (surnoms) pour écrire moins.

### Étape 3 : regrouper

Les tournées 1 et 2 (même jour, même moto, même livreur) doivent former **une seule ligne** : km = 8 + 6 = 14, recette = 60 000, carburant = 10 000. C'est le rôle de `GROUP BY`.

**Comment fonctionne `GROUP BY` ?** Imagine que tu ranges les lignes dans des boîtes : une boîte par combinaison de valeurs listées dans `GROUP BY`. Puis chaque fonction d'agrégat (`SUM`, `COUNT`…) calcule **un résultat par boîte**. Exemple simple, nombre de tournées et recette par jour :

```sql
SELECT DATE(date_debut) AS jour, COUNT(*) AS nb, SUM(recette) AS recette
FROM tournee
GROUP BY DATE(date_debut);
```

| jour | nb | recette |
| --- | --- | --- |
| 2026-12-01 | 3 | 90000 |
| 2026-12-02 | 2 | 80000 |
| 2026-12-05 | 1 | 60000 |

> **La règle d'or de `GROUP BY` :** toute colonne du `SELECT` qui n'est **pas** dans une fonction d'agrégat doit apparaître dans le `GROUP BY`. Sinon la base ne sait pas quelle valeur afficher pour la boîte, et elle refuse (erreur *"isn't in GROUP BY"*).

### La requête finale

```sql
SELECT DATE(t.date_debut)  AS jour,
       m.immatriculation   AS moto,
       l.nom               AS livreur,
       SUM(tr.distance_km) AS km_effectues,
       SUM(t.recette)      AS recette,
       SUM(t.carburant)    AS carburant
FROM tournee t
JOIN moto    m  ON m.id_moto    = t.id_moto
JOIN livreur l  ON l.id_livreur = t.id_livreur
JOIN trajet  tr ON tr.id_trajet = t.id_trajet
GROUP BY DATE(t.date_debut), m.id_moto, m.immatriculation, l.id_livreur, l.nom
ORDER BY jour, moto;
```

| jour | moto | livreur | km_effectues | recette | carburant |
| --- | --- | --- | --- | --- | --- |
| 2026-12-01 | M1 | Rakoto | 14.00 | 60000 | 10000 |
| 2026-12-01 | M2 | Rabe | 10.00 | 30000 | 6000 |
| 2026-12-02 | M1 | Rabe | 8.00 | 40000 | 5000 |
| 2026-12-02 | M2 | Rakoto | 14.00 | 40000 | 8000 |
| 2026-12-05 | M1 | Rakoto | 8.00 | 60000 | 7000 |

### Pourquoi `id_moto` et `id_livreur` dans le `GROUP BY` ?

Parce que deux motos pourraient avoir la même immatriculation écrite pareil. On regroupe par l'**identifiant** (qui est unique) et on ajoute le nom pour pouvoir l'afficher.

### Pièges

- Oublier `GROUP BY` : la base renvoie une erreur ou une seule ligne absurde.
- Oublier `DATE()` : 8 h et 10 h deviendraient deux groupes, donc deux lignes pour M1.
- Si le prof dit que la distance est celle de l'aller seul : remplacer `SUM(tr.distance_km)` par `SUM(tr.distance_km * 2)`.

### À toi de jouer

Modifie la requête pour n'afficher que le 2 décembre (indice : un `WHERE` **avant** le `GROUP BY`). C'est ce que fait l'application dans `TourneeModel::listeDuJour`.

---

## 3.2 Q2 : bénéfice total par moto

**La question :** « Combien chaque moto a-t-elle rapporté (recette − carburant), au total ? »

### Réflexion

Le bénéfice d'une tournée = `recette - carburant`. Le total d'une moto = `SUM(recette - carburant)` regroupé par moto.

### Étape 1 : la version « naïve » avec `JOIN`

```sql
SELECT m.immatriculation, SUM(t.recette - t.carburant) AS benefice
FROM moto m
JOIN tournee t ON t.id_moto = m.id_moto
GROUP BY m.id_moto, m.immatriculation;
```

| immatriculation | benefice |
| --- | --- |
| M1 | 138000 |
| M2 | 56000 |

**Où est M3 ?** Absente ! Un `JOIN` simple (`INNER JOIN`) ne garde que les lignes qui ont une correspondance des **deux côtés**. M3 n'a aucune tournée, donc elle disparaît.

### Étape 2 : `LEFT JOIN`

Un `LEFT JOIN` garde **toutes les lignes de la table de gauche** (écrite avant le mot `JOIN`, ici `moto`), même sans correspondance. Voici M3 seule, avant le regroupement :

```sql
SELECT m.immatriculation, t.id_tournee, t.recette
FROM moto m LEFT JOIN tournee t ON t.id_moto = m.id_moto
WHERE m.id_moto = 3;
```

| immatriculation | id_tournee | recette |
| --- | --- | --- |
| M3 | NULL | NULL |

Les colonnes de la table de droite sont `NULL`. Si on additionne un `NULL`, on obtient `NULL`, pas 0.

### Étape 3 : `COALESCE` pour transformer `NULL` en 0

```sql
SELECT m.immatriculation AS moto,
       COALESCE(SUM(t.recette - t.carburant), 0) AS benefice
FROM moto m
LEFT JOIN tournee t ON t.id_moto = m.id_moto
GROUP BY m.id_moto, m.immatriculation
ORDER BY m.immatriculation;
```

| moto | benefice |
| --- | --- |
| M1 | 138000 |
| M2 | 56000 |
| M3 | 0 |

### Vérification à la main

M1 : T1 (30 000 − 5 000 = 25 000) + T2 (25 000) + T4 (35 000) + T6 (53 000) = **138 000** ✔.

### Piège

Utiliser `JOIN` au lieu de `LEFT JOIN` fait disparaître les motos sans tournée. C'est la différence que tu avais notée comme « inversée » : **le `LEFT JOIN` protège la table de gauche**.

---

## 3.3 Q3 : bénéfice total par jour

```sql
SELECT DATE(date_debut) AS jour, SUM(recette - carburant) AS benefice
FROM tournee
GROUP BY DATE(date_debut)
ORDER BY jour;
```

| jour | benefice |
| --- | --- |
| 2026-12-01 | 74000 |
| 2026-12-02 | 67000 |
| 2026-12-05 | 53000 |

Vérification : le 1er = 25 000 + 25 000 + 24 000 = 74 000 ✔. Même mécanique que Q1 : une boîte par jour.

Remarque : une tournée qui commencerait à 23 h et finirait après minuit est rattachée au jour de son **début**.

---

## 3.4 Q4 : les tournées les plus rentables de chaque jour

**La question :** « Pour chaque jour, quelle est la tournée (ou les tournées) avec le plus grand bénéfice ? »

### Réflexion

C'est plus subtil : on ne veut pas **un total**, on veut **les lignes elles-mêmes** (quelle tournée ?). Si on écrit `MAX(benefice)` avec `GROUP BY jour`, on obtient la valeur du maximum, mais on perd l'identité de la tournée.

L'idée en deux temps :
1. Calculer le **meilleur bénéfice de chaque jour**.
2. Garder les tournées dont le bénéfice est **égal** à ce meilleur bénéfice du jour.

Et justement, tu sais créer des vues : on fait chaque temps dans une vue.

### Étape 1 : le bénéfice de chaque tournée (vue `v_benefice_tournee`)

```sql
CREATE OR REPLACE VIEW v_benefice_tournee AS
SELECT t.id_tournee, t.id_moto, t.id_livreur,
       DATE(t.date_debut)      AS jour,
       t.recette - t.carburant AS benefice
FROM tournee t;
```

| id_tournee | id_moto | id_livreur | jour | benefice |
| --- | --- | --- | --- | --- |
| 1 | 1 | 1 | 2026-12-01 | 25000 |
| 2 | 1 | 1 | 2026-12-01 | 25000 |
| 3 | 2 | 2 | 2026-12-01 | 24000 |
| 4 | 1 | 2 | 2026-12-02 | 35000 |
| 5 | 2 | 1 | 2026-12-02 | 32000 |
| 6 | 1 | 1 | 2026-12-05 | 53000 |

### Étape 2 : le meilleur de chaque jour (vue `v_benefice_max_jour`)

```sql
CREATE OR REPLACE VIEW v_benefice_max_jour AS
SELECT jour, MAX(benefice) AS benefice_max
FROM v_benefice_tournee
GROUP BY jour;
```

| jour | benefice_max |
| --- | --- |
| 2026-12-01 | 25000 |
| 2026-12-02 | 35000 |
| 2026-12-05 | 53000 |

Remarque : on utilise une vue **comme une table** (`FROM v_benefice_tournee`).

### Étape 3 : relier les deux avec une jointure

```sql
SELECT b.jour, b.id_tournee, m.immatriculation AS moto, l.nom AS livreur, b.benefice
FROM v_benefice_tournee b
JOIN v_benefice_max_jour mx ON mx.jour = b.jour AND mx.benefice_max = b.benefice
JOIN moto    m ON m.id_moto    = b.id_moto
JOIN livreur l ON l.id_livreur = b.id_livreur
ORDER BY b.jour, b.id_tournee;
```

La jointure `ON mx.jour = b.jour AND mx.benefice_max = b.benefice` dit : « garde la tournée si **son bénéfice est le maximum de son jour** ».

| jour | id_tournee | moto | livreur | benefice |
| --- | --- | --- | --- | --- |
| 2026-12-01 | 1 | M1 | Rakoto | 25000 |
| 2026-12-01 | 2 | M1 | Rakoto | 25000 |
| 2026-12-02 | 4 | M1 | Rabe | 35000 |
| 2026-12-05 | 6 | M1 | Rakoto | 53000 |

Le 1er décembre, T1 et T2 sont **ex æquo** (25 000) : elles apparaissent toutes les deux, ce qui est correct.

### Pourquoi ne pas utiliser `RANK() OVER` ?

Cette fonction existe (voir l'annexe) et fait le même travail en une requête, mais elle est plus abstraite. La méthode « vue du maximum + jointure » n'utilise que des notions que tu connais, et chaque étape se vérifie seule.

---

## 3.5 Q5 : motos disponibles à une date

**La question :** « Quelles motos ne sont pas en panne le 2 décembre ? »

### Réflexion

Une moto est **indisponible** si une panne la couvre ce jour-là. Une panne couvre le jour J si :

- elle a **commencé** au plus tard à J : `date_debut <= J`, et
- elle n'est **pas finie** avant J : soit elle n'a pas de fin (`date_fin IS NULL`, panne en cours), soit sa fin est ≥ J (`date_fin >= J`).

Les bornes sont **incluses** : le premier et le dernier jour de la panne, la moto est indisponible.

```
panne du 2 au 6 :       |2|3|4|5|6|
le 1er  → pas couvert    ✔ disponible
le 2    → couvert        ✘ indisponible (premier jour)
le 6    → couvert        ✘ indisponible (dernier jour)
le 7    → pas couvert    ✔ disponible
```

On veut les motos pour lesquelles **aucune** panne ne couvre J.

### Étape 1 : `LEFT JOIN` entre `moto` et les pannes qui couvrent J

```sql
SELECT m.immatriculation, p.id_panne, p.date_debut, p.date_fin
FROM moto m
LEFT JOIN panne p
       ON p.id_moto = m.id_moto
      AND p.date_debut <= '2026-12-02'
      AND (p.date_fin IS NULL OR p.date_fin >= '2026-12-02');
```

| immatriculation | id_panne | date_debut | date_fin |
| --- | --- | --- | --- |
| M3 | 1 | 2026-12-02 | 2026-12-06 |
| M1 | NULL | NULL | NULL |
| M2 | NULL | NULL | NULL |

M3 a trouvé une panne qui la couvre ; M1 et M2 n'ont rien trouvé (`NULL`).

### Étape 2 : garder celles qui n'ont rien trouvé

```sql
SELECT m.immatriculation AS moto_disponible
FROM moto m
LEFT JOIN panne p
       ON p.id_moto = m.id_moto
      AND p.date_debut <= @jour
      AND (p.date_fin IS NULL OR p.date_fin >= @jour)
WHERE p.id_panne IS NULL
ORDER BY m.immatriculation;
```

Résultat pour le 2 décembre : **M1, M2**.

### ⚠️ Le piège n°1 des `LEFT JOIN` : `ON` contre `WHERE`

Les conditions sur les dates sont dans le `ON`, **pas dans le `WHERE`**. Pourquoi ?

- Dans `ON` : « essaie de relier la moto à des pannes qui couvrent J ; s'il n'y en a pas, garde quand même la moto avec des `NULL` ».
- Dans `WHERE` : le filtre s'applique **après** la jointure. Une ligne de M1 avec des `NULL` dans `p.date_debut` rendrait la condition `p.date_debut <= J` « inconnue » (voir `NULL` en 3.0), donc la ligne serait **supprimée**. M1 disparaîtrait, et on aurait l'inverse de ce qu'on veut.

Règle : **pour un `LEFT JOIN`, les conditions qui concernent la table de droite vont dans le `ON`.**

### Vérifications

- le 6 décembre : M3 encore indisponible (dernier jour) → disponibles M1, M2 ;
- le 7 décembre : les trois motos disponibles.

---

## 3.6 Q6 : taux de pannes par mois et par moto

**La question :** « Pour décembre, quelle part du temps chaque moto a-t-elle perdue en panne, sachant qu'un mois = 25 jours de travail ? »

Formule : `taux = (jours de panne dans le mois) ÷ 25 × 100`.

### La difficulté

Une panne peut **chevaucher** deux mois. Exemple : du 28 novembre au 3 décembre. Pour le **taux de décembre**, seuls les jours **du 1er au 3 décembre** comptent (3 jours), pas les 6 jours de la panne.

### L'idée : « couper » la panne aux bornes du mois

Pour une panne et un mois donnés (du `debut_mois` au `fin_mois`) :

```
début utile = GREATEST(début de la panne, début du mois)     <- le plus tardif des deux
fin utile   = LEAST(fin de la panne, fin du mois)             <- le plus précoce des deux
jours       = DATEDIFF(fin utile, début utile) + 1
```

Exemple chiffré pour la panne 28 nov. → 3 déc., mois de décembre :
- début utile = GREATEST('2026-11-28', '2026-12-01') = `2026-12-01` ;
- fin utile = LEAST('2026-12-03', '2026-12-31') = `2026-12-03` ;
- jours = DATEDIFF('2026-12-03', '2026-12-01') + 1 = 2 + 1 = **3** ✔.

Pour une panne **en cours** (`date_fin` vide), on la considère finie **aujourd'hui** : `COALESCE(p.date_fin, CURDATE())`.

### Étape 1 : voir le calcul pour chaque panne

```sql
SELECT m.immatriculation, p.date_debut, p.date_fin,
       GREATEST(p.date_debut, '2026-12-01')                      AS debut_utile,
       LEAST(COALESCE(p.date_fin, CURDATE()), '2026-12-31')      AS fin_utile,
       DATEDIFF(LEAST(COALESCE(p.date_fin, CURDATE()), '2026-12-31'),
                GREATEST(p.date_debut, '2026-12-01')) + 1        AS jours
FROM moto m LEFT JOIN panne p ON p.id_moto = m.id_moto;
```

| immatriculation | date_debut | date_fin | debut_utile | fin_utile | jours |
| --- | --- | --- | --- | --- | --- |
| M3 | 2026-12-02 | 2026-12-06 | 2026-12-02 | 2026-12-06 | 5 |
| M2 | 2026-12-10 | 2026-12-11 | 2026-12-10 | 2026-12-11 | 2 |
| M1 | NULL | NULL | NULL | (date du jour) | NULL |

M1 n'a aucune panne : tout est `NULL`, donc `jours` aussi (`NULL`).

### Étape 2 : additionner, convertir en pourcentage

Une moto peut avoir plusieurs pannes dans le mois : on additionne leurs jours avec `SUM`. Pour M1, `SUM(NULL)` donne `NULL` : on le remplace par 0 avec `COALESCE(..., 0)`. Puis `÷ 25 × 100`, et `LEAST(100, ...)` empêche de dépasser 100 % (un mois entier en panne ferait 31/25 = 124 %).

### La requête finale

```sql
SET @debut_mois = '2026-12-01';
SET @fin_mois   = LAST_DAY(@debut_mois);

SELECT m.immatriculation AS moto,
       LEAST(100, COALESCE(SUM(
           DATEDIFF(LEAST(COALESCE(p.date_fin, CURDATE()), @fin_mois),
                    GREATEST(p.date_debut, @debut_mois)) + 1
       ), 0) / 25 * 100) AS taux_panne_pct
FROM moto m
LEFT JOIN panne p
       ON p.id_moto = m.id_moto
      AND p.date_debut <= @fin_mois
      AND COALESCE(p.date_fin, CURDATE()) >= @debut_mois
GROUP BY m.id_moto, m.immatriculation
ORDER BY m.immatriculation;
```

| moto | taux_panne_pct |
| --- | --- |
| M1 | 0 |
| M2 | 8 |
| M3 | 20 |

Vérification : M3 = 5 ÷ 25 = 20 % ✔ ; M2 = 2 ÷ 25 = 8 % ✔.

### Le rôle des deux conditions de jointure

`p.date_debut <= @fin_mois` et `COALESCE(p.date_fin, CURDATE()) >= @debut_mois` signifient « la panne **touche** ce mois » (elle a commencé avant la fin du mois, et fini après son début). Sans elles, une panne d'octobre serait coupée à des bornes absurdes. Et comme pour Q5, elles sont dans le `ON` pour ne pas perdre les motos sans panne.

### Pièges

- Oublier le `+ 1` : un jour de panne compterait 0 jour.
- Oublier `COALESCE` pour les pannes en cours : `NULL` fait disparaître le calcul.
- Oublier le plafond à 100.
- Le taux d'une moto **en panne en cours** dépend de la date du jour (la panne « grandit » chaque jour).

---

## 3.7 Q7 : le salaire journalier du livreur

C'est **la** requête difficile du TP. On va la construire avec quatre vues, comme un escalier. Chaque marche se vérifie seule.

**Rappel de la règle :**
1. Versement = total des recettes de la **moto** pour la journée.
2. Si versement ≥ minimum de la moto → salaire = versement × taux_haut (25 %).
3. Sinon → versement × taux_bas (8 %).
4. Le minimum et les taux sont ceux **en vigueur le jour concerné** (pas ceux d'aujourd'hui).

### Marche 1 : le versement (vue `v_versement_jour`)

```sql
CREATE OR REPLACE VIEW v_versement_jour AS
SELECT id_livreur, id_moto, DATE(date_debut) AS jour, SUM(recette) AS versement
FROM tournee
GROUP BY id_livreur, id_moto, DATE(date_debut);
```

| id_livreur | id_moto | jour | versement |
| --- | --- | --- | --- |
| 1 | 1 | 2026-12-01 | 60000 |
| 2 | 2 | 2026-12-01 | 30000 |
| 1 | 2 | 2026-12-02 | 40000 |
| 2 | 1 | 2026-12-02 | 40000 |
| 1 | 1 | 2026-12-05 | 60000 |

C'est ici qu'on **additionne avant de comparer** (le piège 4 de la partie 1). Rakoto/M1 le 1er décembre : 30 000 + 30 000 = 60 000.

### Marche 2 : quel minimum était en vigueur ? (vue `v_min_effet`)

On veut, pour chaque (moto, jour), la **date d'effet** du bon minimum. Le raisonnement :

1. On joint chaque (moto, jour) avec **toutes** les lignes de `versement_min` de cette moto déjà commencées (`x.date_debut <= jour`).
2. S'il y en a plusieurs, on garde la **plus récente** : `MAX(x.date_debut)`.

```sql
CREATE OR REPLACE VIEW v_min_effet AS
SELECT v.id_moto, v.jour, MAX(x.date_debut) AS date_effet
FROM v_versement_jour v
JOIN versement_min x ON x.id_moto = v.id_moto AND x.date_debut <= v.jour
GROUP BY v.id_moto, v.jour;
```

| id_moto | jour | date_effet |
| --- | --- | --- |
| 1 | 2026-12-01 | 2026-12-01 |
| 2 | 2026-12-01 | 2026-12-01 |
| 1 | 2026-12-02 | 2026-12-01 |
| 2 | 2026-12-02 | 2026-12-01 |
| 1 | 2026-12-05 | 2026-12-01 |

Ici, chaque moto n'a qu'une seule ligne de minimum, donc le `MAX` n'a pas grand-chose à choisir. Il devient utile dès qu'on ajoute une 2ᵉ ligne (une moto qui changerait de minimum plus tard).

### Marche 3 : quels taux étaient en vigueur ? (vue `v_taux_effet`)

Même idée, mais les taux ne dépendent pas de la moto, seulement du jour.

```sql
CREATE OR REPLACE VIEW v_taux_effet AS
SELECT v.jour, MAX(p.date_debut) AS date_effet
FROM v_versement_jour v
JOIN param_salaire p ON p.date_debut <= v.jour
GROUP BY v.jour;
```

Pour comprendre le `MAX`, regarde ce que donne la jointure **avant** le `MAX` pour les jours 1er et 5 décembre :

| jour | date_debut (param) | taux_haut |
| --- | --- | --- |
| 2026-12-01 | 2026-01-01 | 0.25 |
| 2026-12-05 | 2026-01-01 | 0.25 |
| 2026-12-05 | 2026-12-05 | 0.30 |

Le 5 décembre, **deux** lignes correspondent (celle de janvier et celle du 5 décembre). `MAX(date_debut)` garde la plus récente : le 5 décembre. Résultat de la vue :

| jour | date_effet |
| --- | --- |
| 2026-12-01 | 2026-01-01 |
| 2026-12-02 | 2026-01-01 |
| 2026-12-05 | 2026-12-05 |

### Marche 4 : le salaire (vue `v_salaire_jour`)

On retrouve les vrais montants avec des jointures, puis `CASE WHEN` choisit le taux.

```sql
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
LEFT JOIN v_min_effet   me ON me.id_moto = v.id_moto AND me.jour = v.jour
LEFT JOIN versement_min vm ON vm.id_moto = me.id_moto AND vm.date_debut = me.date_effet
LEFT JOIN v_taux_effet  te ON te.jour = v.jour
LEFT JOIN param_salaire ps ON ps.date_debut = te.date_effet;
```

Comment lire ces jointures en cascade :

- `me` : pour ce (moto, jour), la date d'effet du minimum.
- `vm` : avec cette date d'effet, on retrouve **la ligne** de `versement_min` et donc le **montant**.
- `te` / `ps` : pareil pour les taux.
- Ce sont des `LEFT JOIN` : si aucun minimum n'existe pour ce jour, on garde la ligne (avec `NULL`) au lieu de la perdre silencieusement.

Les trois branches du `CASE WHEN`, dans l'ordre (la première vraie gagne) :

1. Minimum ou taux **absent** → `NULL` (on ne devine pas).
2. Versement **≥** minimum → taux haut.
3. Sinon → taux bas.

**Pourquoi tester `IS NULL` en premier ?** Parce que `versement >= NULL` est « inconnu » (voir 3.0), donc ni vrai ni faux : sans la branche 1, le `ELSE` appliquerait 8 % **en silence** à un jour sans minimum défini. On préfère afficher « minimum non défini ».

Résultat :

| jour | id_livreur | id_moto | versement | minimum | taux | salaire |
| --- | --- | --- | --- | --- | --- | --- |
| 2026-12-01 | 1 (Rakoto) | 1 | 60000 | 50000 | 0.25 | 15000 |
| 2026-12-01 | 2 (Rabe) | 2 | 30000 | 40000 | 0.08 | 2400 |
| 2026-12-02 | 1 (Rakoto) | 2 | 40000 | 40000 | 0.25 | 10000 |
| 2026-12-02 | 2 (Rabe) | 1 | 40000 | 50000 | 0.08 | 3200 |
| 2026-12-05 | 1 (Rakoto) | 1 | 60000 | 50000 | 0.30 | 18000 |

### La requête finale de l'exercice (Q7)

```sql
SELECT s.jour, l.nom AS livreur, m.immatriculation AS moto,
       s.versement, s.minimum, s.taux, s.salaire
FROM v_salaire_jour s
JOIN livreur l ON l.id_livreur = s.id_livreur
JOIN moto    m ON m.id_moto    = s.id_moto
ORDER BY s.jour, l.nom;
```

Tout le calcul est dans la vue ; la requête n'ajoute que les noms.

### Les cinq vérifications à faire à la main

| Cas | Calcul attendu |
| --- | --- |
| Rakoto, 1er déc. : 60 000 ≥ 50 000 | 25 % × 60 000 = **15 000** (et **pas** 4 800 : on a additionné d'abord) |
| Rabe, 1er déc. : 30 000 < 40 000 | 8 % × 30 000 = **2 400** |
| Rabe, 2 déc. : 40 000 < 50 000 | 8 % × 40 000 = **3 200** |
| Rakoto, 2 déc. : 40 000 = 40 000 | « supérieur **ou égal** » → 25 % × 40 000 = **10 000** |
| Rakoto, 5 déc. | taux changé : 30 % × 60 000 = **18 000** |

### Le test décisif de l'énoncé

« Les anciens salaires restent corrects » : si on ajoute une ligne `('2026-12-20', 0.40, 0.20)` dans `param_salaire`, le tableau ci-dessus **ne change pas** (les jours 1, 2 et 5 décembre sont avant le 20). Seules les tournées à partir du 20 décembre utiliseront 40 %. C'est la preuve que l'historique fonctionne : essaie-le toi-même.

---

# Partie 4 : l'application PHP, comment ça marche vraiment

## 4.1 Les bases du web, en quatre phrases

1. Quand tu tapes une adresse dans ton navigateur, il envoie une **requête**[^http] à un **serveur** (un programme qui tourne sur un ordinateur).
2. La requête contient surtout une **adresse** (l'URL, ex. `/benefices`) et une **méthode** : `GET` (« donne-moi cette page ») ou `POST` (« voici des données à enregistrer », typiquement un formulaire).
3. Le serveur exécute un programme (ici en **PHP**[^php]) qui prépare une **réponse** : une page **HTML**[^html].
4. Le navigateur affiche cette page.

**L'analogie du restaurant :**

| Dans le restaurant | Dans l'application |
| --- | --- |
| Le client qui commande | Le navigateur |
| Le serveur de salle, qui prend la commande et l'amène | Le **contrôleur** |
| Le cuisinier, seul à connaître la cuisine | Le **modèle** (il parle à la base de données) |
| La présentation de l'assiette | La **vue** (le HTML) |
| La carte, qui dit quel plat va à quel cuisinier | Les **routes** |

## 4.2 Le MVC : pourquoi trois rôles

**MVC**[^mvc] = **M**odèle, **V**ue, **C**ontrôleur. On sépare le code en trois rôles pour qu'on puisse modifier l'un sans casser les autres :

| Rôle | Dossier | Ce qu'il fait | Ce qu'il ne fait **jamais** |
| --- | --- | --- | --- |
| Modèle | `app/Models/` | Parle à la base : requêtes SQL, règles de validation | Afficher du HTML |
| Vue | `app/views/` | Affiche des données en HTML | Écrire du SQL |
| Contrôleur | `app/Controllers/` | Reçoit la demande, appelle le modèle, choisit la vue | Écrire du SQL ou du HTML complexe |

Conséquence très pratique : **si un chiffre est faux, tu cherches dans le modèle (SQL). Si l'affichage est moche, tu cherches dans la vue.** Tu sais toujours où aller.

**Flight**[^flight] est un petit **framework**[^framework] PHP : un cadre de code déjà écrit qui gère les routes, les vues et les redirections, pour que tu n'aies pas à tout recoder. Il est dans le dossier `vendor/`, fourni par le prof. **Tu n'y touches jamais.**

## 4.3 Petit rappel de PHP (juste ce qu'il faut)

| Écriture | Sens |
| --- | --- |
| `<?php ... ?>` | Zone de code PHP, au milieu du HTML |
| `<?= $x ?>` | Affiche la valeur de `$x` (raccourci de `<?php echo $x; ?>`) |
| `$variable` | Une variable commence toujours par `$` |
| `['a' => 1, 'b' => 2]` | Un **tableau** associatif : des paires clé → valeur. On lit `$t['a']` |
| `foreach ($lignes as $l) { ... }` | Répète le bloc pour chaque élément du tableau |
| `function nom(type $x): type { ... }` | Une fonction ; `: array` indique ce qu'elle renvoie |
| `?string` | « un texte, **ou** `null` » (rien) |
| `class Nom { ... }` | Une classe : un modèle d'objet qui regroupe des fonctions (appelées **méthodes**) |
| `new Nom(...)` | Crée un objet à partir de la classe |
| `$objet->methode()` | Appelle une méthode de l'objet |
| `Classe::methode()` | Appelle une méthode « statique » (qui appartient à la classe elle-même) |
| `$this` | L'objet courant, à l'intérieur de ses propres méthodes |
| `namespace App\Models;` | Donne un « nom de famille » à la classe, pour éviter les homonymes |
| `use App\Models\PanneModel;` | « Dans ce fichier, quand j'écris `PanneModel`, je parle de celle-là » |

## 4.4 Le parcours complet d'une page : `GET /benefices`

Suivons ce qui se passe quand tu cliques sur « Bénéfices ». Ouvre les fichiers à côté de toi.

```
Navigateur ──GET /benefices──▶ public/index.php
                                  │ charge vendor/autoload.php, la config, la connexion
                                  ▼
                           app/config/routes.php          "GET /benefices" → TourneeController::benefices
                                  ▼
                       app/Controllers/TourneeController.php
                                  │ new TourneeModel(Flight::db())
                                  ▼
                         app/Models/TourneeModel.php     ──SQL──▶  MySQL
                                  │ ◀─ tableaux de résultats ──┘
                                  ▼
                       Flight::render('benefices', [...données...])
                                  ▼
                          app/views/benefices.php  →  inclut layout.php
                                  ▼
Navigateur ◀────── page HTML ─────┘
```

Voyons chaque étape.

### Étape 1 : `public/index.php`, le point d'entrée

**Toutes** les requêtes passent d'abord par ce fichier (c'est le rôle de `.htaccess` avec Apache, et de `php -S -t public` en développement).

```php
require __DIR__ . '/../vendor/autoload.php';          // (1)

$config = require __DIR__ . '/../app/config/config.php';   // (2)
require __DIR__ . '/../app/config/helpers.php';             // (3)

Flight::register('db', PDO::class, [$config['db_dsn'], $config['db_user'], $config['db_pass']], function (PDO $pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
});                                                          // (4)
Flight::set('flight.views.path', $config['views_path']);    // (5)

require __DIR__ . '/../app/config/routes.php';              // (6)

Flight::start();                                             // (7)
```

1. Charge l'**autoloader**[^autoload] de Composer : à partir de là, PHP sait retrouver tout seul n'importe quelle classe (Flight, et nos classes `App\...`) sans `require` à la main. C'est ce que fait la règle `"App\\": "app/"` dans `composer.json` : la classe `App\Models\PanneModel` se trouve dans `app/Models/PanneModel.php`.
2. Lit les paramètres (base de données, etc.) dans `config.php`.
3. Charge deux petites fonctions utiles (`e()`, `url()`, `retour()`).
4. **Déclare** la connexion à la base. `PDO`[^pdo] est l'outil de PHP pour parler à une base. Rien ne se connecte encore : la connexion sera créée la **première fois** qu'on écrit `Flight::db()`, puis réutilisée. Les deux réglages : les erreurs SQL deviennent des **exceptions**[^exception] (le programme s'arrête proprement au lieu de continuer avec des données fausses) ; les lignes sont rendues sous forme de tableaux `['nom' => 'Rakoto', ...]`.
5. Indique à Flight où se trouvent les vues.
6. Charge la liste des routes.
7. `Flight::start()` : **démarre**. Flight regarde l'URL demandée, cherche la route qui correspond, et exécute le contrôleur associé.

### Étape 2 : `app/config/routes.php`, la « carte »

```php
Flight::route('GET /benefices', [TourneeController::class, 'benefices']);
```

Lecture : « quand on demande `GET /benefices`, appelle la méthode `benefices` de la classe `TourneeController` ». Toutes les pages du projet sont dans ce fichier :

| Route | Contrôleur → méthode | Ce que ça fait |
| --- | --- | --- |
| `GET /` | `TourneeController → jour` | Liste du jour (Q1) |
| `GET /benefices` | `TourneeController → benefices` | Q2, Q3, Q4 |
| `GET /pannes` | `PanneController → index` | Q5, Q6 + formulaire |
| `GET /salaires` | `SalaireController → index` | Q7 + formulaires |
| `GET /saisie` | `TourneeController → saisie` | Formulaire de tournée |
| `POST /tournee` | `TourneeController → ajouter` | Enregistre une tournée |
| `POST /panne` | `PanneController → ajouter` | Enregistre une panne |
| `POST /panne/fin` | `PanneController → cloturer` | Termine une panne |
| `POST /versement-min` | `SalaireController → ajouterVersementMin` | Nouveau minimum |
| `POST /taux` | `SalaireController → ajouterTaux` | Nouveaux pourcentages |

`TourneeController::class` donne le nom complet de la classe (`App\Controllers\TourneeController`) ; c'est pour cela qu'il y a des `use` en haut du fichier.

### Étape 3 : le contrôleur

```php
class TourneeController
{
    public function benefices(): void
    {
        $model = new TourneeModel(Flight::db());
        Flight::render('benefices', [
            'parMoto'   => $model->beneficeParMoto(),
            'parJour'   => $model->beneficeParJour(),
            'rentables' => $model->plusRentables(),
        ]);
    }
}
```

Ligne par ligne :

- `new TourneeModel(Flight::db())` : on crée le modèle et on lui **donne** la connexion à la base. (C'est la convention de ton prof.)
- `$model->beneficeParMoto()` : on **demande** au modèle les données. Le contrôleur ne sait pas écrire de SQL.
- `Flight::render('benefices', [...])` : on appelle la vue `app/views/benefices.php` en lui passant trois tableaux. Dans la vue, ils deviennent trois variables : `$parMoto`, `$parJour`, `$rentables`. `: void` signifie que la méthode ne renvoie rien.

### Étape 4 : le modèle

Tous les modèles héritent de `BaseModel` :

```php
abstract class BaseModel
{
    public function __construct(protected PDO $db) {}

    protected function all(string $sql, array $params = []): array
    {
        $st = $this->db->prepare($sql);   // 1. on prépare la requête
        $st->execute($params);            // 2. on l'exécute avec les valeurs
        return $st->fetchAll();           // 3. on récupère toutes les lignes
    }
    // value() et run() fonctionnent de la même façon
}
```

- `__construct(protected PDO $db)` : le **constructeur**[^constructeur] reçoit la connexion et la range dans `$this->db`. `abstract` : on ne crée jamais un `BaseModel` seul, seulement ses enfants.
- Les trois aides : `all()` renvoie **plusieurs lignes**, `value()` renvoie **une seule valeur** (ex. un `COUNT(*)`), `run()` exécute un `INSERT`/`UPDATE` et renvoie le nombre de lignes touchées.

Et dans `TourneeModel` :

```php
public function beneficeParMoto(): array
{
    return $this->all(
        'SELECT m.immatriculation AS moto, COALESCE(SUM(t.recette - t.carburant), 0) AS benefice
         FROM moto m LEFT JOIN tournee t ON t.id_moto = m.id_moto
         GROUP BY m.id_moto, m.immatriculation ORDER BY m.immatriculation');
}
```

C'est **exactement la requête Q2** de la partie 3, enveloppée dans une méthode. Tout le SQL de l'application suit ce modèle : une méthode = une question posée à la base.

### Étape 5 : la vue

`app/views/benefices.php` commence par `<?php ob_start(); ?>` et finit par `<?php $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>`. Pourquoi ?

- `ob_start()` dit à PHP : « **ne pas envoyer** au navigateur ce qui suit, mets-le de côté ».
- Tout le HTML de la page s'accumule en mémoire.
- `ob_get_clean()` récupère ce contenu dans la variable `$content`.
- On inclut alors `layout.php`, le **gabarit** commun (menu, styles, messages), qui affiche `$content` à l'endroit voulu (`<?= $content ?>`).

Ainsi le menu n'est écrit **qu'une seule fois**, dans `layout.php`. Dans la vue, on affiche les données ainsi :

```php
<?php foreach ($parMoto as $l): ?>
  <tr><td><?= e($l['moto']) ?></td><td class="n"><?= number_format((float) $l['benefice'], 0, ',', ' ') ?></td></tr>
<?php endforeach; ?>
```

- `foreach` répète la ligne `<tr>` pour chaque moto.
- `e(...)` **échappe** le texte (voir 4.7).
- `number_format(valeur, 0, ',', ' ')` écrit 138000 sous la forme `138 000` (0 décimale, virgule comme séparateur décimal, espace comme séparateur de milliers).

## 4.5 Les saisies : le chemin d'un `POST`

Quand tu enregistres une tournée, voici le cycle :

```
Formulaire ──POST /tournee──▶ TourneeController::ajouter
                                  │ appelle TourneeModel::ajouter($données)
                                  │   ├─ valide (dates, montants, chevauchements, panne...)
                                  │   └─ INSERT si tout est bon
                                  ▼
                  retour('/', $erreur, 'Tournée enregistrée.')
                                  ▼
          redirection ──▶ GET /?msg=Tournée enregistrée.   (ou GET /saisie?err=...)
```

Points clés :

1. **Le modèle renvoie un message d'erreur ou `null`.** `null` veut dire « tout s'est bien passé ». Le contrôleur n'a qu'à transmettre.
2. **La redirection après un `POST`** (appelée *Post/Redirect/Get*) évite un piège : si on affichait directement la page après l'enregistrement et que tu actualises avec F5, le navigateur renverrait le formulaire et la tournée serait **enregistrée deux fois**. En redirigeant vers une page `GET`, F5 ne fait que recharger la page.
3. Le message passe dans l'adresse (`?msg=...` ou `?err=...`) et `layout.php` l'affiche dans un encadré vert ou rouge. La fonction `retour()` de `helpers.php` fabrique cette redirection.
4. `Flight::request()->data` contient les champs du formulaire (méthode `POST`) ; `Flight::request()->query` contient les paramètres de l'adresse (`?date=2026-12-01`).

## 4.6 Les règles de validation (qui vérifie quoi)

Chaque règle existe **deux fois** quand c'est possible : dans la base (garde-fou final) et dans le PHP (message clair pour l'utilisateur).

| Règle | Où |
| --- | --- |
| Recette et carburant ≥ 0 | Base (`CHECK`) + PHP |
| Fin après début (tournée) | Base (`CHECK`) + PHP |
| Moto, livreur, trajet existent | Base (clé étrangère) |
| Couple dépôt/zone unique | Base (`UNIQUE`) |
| Pas de chevauchement de tournées pour une moto | PHP (`TourneeModel::ajouter`) |
| Pas de chevauchement pour un livreur | PHP |
| Pas de tournée pendant une panne de la moto | PHP |
| Une moto = un seul livreur par jour | PHP |
| Pas de pannes qui se chevauchent pour une moto | PHP (`PanneModel::ajouter`) |
| On ne ferme que les pannes en cours | PHP (`PanneModel::cloturer`) |
| Pas de nouveau taux/minimum qui toucherait des tournées existantes | PHP (`SalaireModel`) |
| Pourcentages entre 0 et 100 | PHP |

**Test de chevauchement** (très utile à comprendre) : deux périodes [début A, fin A] et [début B, fin B] se chevauchent si et seulement si **A commence avant que B finisse ET A finit après que B commence**. C'est la condition `date_debut < :fin AND date_fin > :debut` du code.

```
        |------ A ------|
    |---- B ----|          chevauchent   (A.début < B.fin  ET  A.fin > B.début)
                        |---- B ----|   ne chevauchent pas (B commence après la fin de A)
```

## 4.7 La sécurité : les deux failles à connaître

### L'injection SQL

Supposons un programme naïf qui **colle** la valeur dans la requête :

```php
$sql = "SELECT * FROM tournee WHERE DATE(date_debut) = '$jour'";
```

Si un malveillant tape comme « jour » : `' OR '1'='1`, la requête devient :

```sql
SELECT * FROM tournee WHERE DATE(date_debut) = '' OR '1'='1'
```

`'1'='1'` est toujours vrai : toutes les lignes sortent. Avec pire, on peut effacer des tables.

**La parade : les requêtes préparées.** Le SQL (avec des « trous » nommés `:jour`) et les valeurs sont envoyés **séparément** à la base. La valeur n'est jamais interprétée comme du SQL, seulement comme une donnée :

```php
$this->all('SELECT ... WHERE DATE(t.date_debut) = :jour ...', ['jour' => $jour]);
```

**Règle de ce projet : on ne colle jamais une valeur dans une requête.** On utilise toujours `:nom` + tableau de valeurs. (Pour une même valeur utilisée deux fois, on met deux noms différents, `:j1` et `:j2` : c'est pour cela que tu en vois dans le code.)

### La faille XSS

Si un utilisateur saisit comme nom : `<script>alert('piraté')</script>` et que la page l'affiche **tel quel**, le navigateur de **tous les visiteurs** exécutera ce script. La parade est `e()` (qui appelle `htmlspecialchars`) : elle transforme `<` en `&lt;` pour qu'il s'affiche comme du texte et ne s'exécute pas. **Toute valeur affichée passe par `e()`.**

## 4.8 Fichier par fichier : l'aide-mémoire

| Fichier | Rôle |
| --- | --- |
| `composer.json` | Liste les dépendances (Flight) et la règle `App\` → `app/` |
| `composer.lock` | Versions exactes installées (ne pas modifier à la main) |
| `vendor/` | Code des dépendances, fourni par le prof. **Ne pas toucher** |
| `public/index.php` | Point d'entrée : charge tout et démarre Flight |
| `public/.htaccess` | Avec Apache : envoie toutes les URL vers `index.php` |
| `app/config/config.php` | Paramètres : base, port, mot de passe, dossier des vues |
| `app/config/helpers.php` | `e()` (échappement), `url()` (liens), `retour()` (redirection avec message) |
| `app/config/routes.php` | La carte des URL |
| `app/Controllers/*.php` | Reçoivent la demande, appellent le modèle, choisissent la vue |
| `app/Models/BaseModel.php` | Aides communes pour les requêtes préparées |
| `app/Models/TourneeModel.php` | Tournées, bénéfices, plus rentables, liste du jour |
| `app/Models/PanneModel.php` | Pannes, disponibilité, taux de pannes |
| `app/Models/SalaireModel.php` | Minimums, taux, salaires |
| `app/views/*.php` | Pages HTML ; `layout.php` est le gabarit commun |
| `database/*.sql` | Scripts de la base (voir partie 2 et 3) |

**À propos de `url()`** : au lieu d'écrire `href="/benefices"`, les vues écrivent `href="<?= url('/benefices') ?>"`. Si ton projet est servi dans un sous-dossier (ex. `http://localhost:8888/tp-coop-moto/public/` avec MAMP), `url()` ajoute automatiquement le préfixe, et les liens ne cassent pas.

---

# Partie 5 : installer et lancer sur Mac avec MAMP

## 5.1 Ce qu'est MAMP

**MAMP**[^mamp] installe sur ton Mac, en un seul paquet, tout ce qu'il faut pour faire tourner une application web :

- un serveur web **Apache**[^apache] ;
- une base de données **MySQL**[^mysql] ;
- **PHP** ;
- **phpMyAdmin**[^phpmyadmin], une interface web pour gérer MySQL avec la souris.

## 5.2 Les ports et le mot de passe de la base

Un **port**[^port] est un numéro qui identifie un service sur ta machine, comme le numéro d'une porte dans un immeuble. L'adresse `localhost` désigne « ton propre ordinateur ». Ensemble : `localhost:8888` = « le service qui écoute sur la porte 8888 de mon Mac ».

Valeurs **par défaut** de MAMP (à vérifier dans MAMP → *Preferences* → *Ports*) :

| Service | Port par défaut |
| --- | --- |
| Apache (le site web) | **8888** |
| MySQL (la base) | **8889** |

Identifiants MySQL par défaut : utilisateur **`root`**, mot de passe **`root`**.

Le projet est **déjà réglé sur ces valeurs** dans `app/config/config.php` :

```php
$hote = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '8889';           // <- port MySQL de MAMP
$base = getenv('DB_NAME') ?: 'coop_livraison';

return [
    'db_dsn'     => "mysql:host=$hote;port=$port;dbname=$base;charset=utf8mb4",
    'db_user'    => getenv('DB_USER') ?: 'root',
    'db_pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'root',   // <- mot de passe
    ...
];
```

**Si tu as changé le port ou le mot de passe dans MAMP**, modifie simplement `'8889'` et `'root'` dans ce fichier. Il n'y a rien d'autre à changer. (Ces identifiants sont à usage local uniquement : ne les utilise jamais sur un serveur public.)

## 5.3 Étape par étape

### Étape 1 : démarrer MAMP

Ouvre MAMP et clique sur **Start**. Attends que les deux voyants (Apache et MySQL) soient **verts**. Sans MySQL démarré, l'application affichera une erreur de connexion.

### Étape 2 : créer la base avec phpMyAdmin

1. Dans la page d'accueil de MAMP (bouton *WebStart*), ouvre le menu **Tools → phpMyAdmin**.
2. **Sans sélectionner de base** dans la colonne de gauche, clique sur l'onglet **Importer**. (Les scripts créent eux-mêmes la base `coop_livraison`.)
3. Choisis le fichier `database/01_schema.sql`, puis clique sur **Importer** en bas de page.
4. Recommence dans **cet ordre exact** avec `02_vues.sql`, puis `03_donnees.sql`.

**Pourquoi cet ordre ?** On construit comme une maison : d'abord les tables (`01`), puis les vues qui s'appuient dessus (`02`), puis on remplit (`03`). Une vue ne peut pas être créée si les tables qu'elle utilise n'existent pas encore.

Vérification : dans la colonne de gauche, la base `coop_livraison` doit contenir **9 tables** (depot, zone, trajet, moto, livreur, tournee, panne, versement_min, param_salaire) et **6 vues** (celles dont le nom commence par `v_`).

Le fichier `04_requetes.sql` n'est pas obligatoire : il sert à **tester les requêtes à la main**. Pour cela, sélectionne la base `coop_livraison`, ouvre l'onglet **SQL**, colle une requête et clique sur *Exécuter*.

*Variante en terminal* (si le programme `mysql` est disponible sur ton Mac) :

```bash
mysql -h 127.0.0.1 -P 8889 -u root -p < database/01_schema.sql
```

- `mysql` : le programme client de MySQL.
- `-h 127.0.0.1` : le serveur est sur ta machine.
- `-P 8889` : le **port** (P majuscule ; le `-p` minuscule est le mot de passe).
- `-u root` : l'utilisateur.
- `-p` : demande le mot de passe (tape `root`).
- `< fichier.sql` : envoie le contenu du fichier au programme.

### Étape 3 : lancer l'application

**Option A (la plus simple) : le serveur intégré de PHP**

macOS ne fournit plus PHP en standard. On utilise donc celui de MAMP. D'abord, repère la version installée :

```bash
ls /Applications/MAMP/bin/php/
```

Tu verras un dossier du genre `php8.2.0`. Puis, depuis le dossier du projet :

```bash
cd chemin/vers/tp-coop-moto
/Applications/MAMP/bin/php/php8.2.0/bin/php -S localhost:8080 -t public
```

(Remplace `php8.2.0` par le nom que tu as vu.)

- `cd chemin/vers/tp-coop-moto` : se place dans le dossier du projet.
- `.../bin/php` : le programme PHP de MAMP.
- `-S localhost:8080` : démarre le serveur web intégré, à l'adresse `localhost`, port `8080`.
- `-t public` : le dossier servi est `public` (il contient `index.php`).

Ouvre ensuite <http://localhost:8080>. Pour arrêter : `Ctrl + C` dans le terminal. MySQL de MAMP doit rester **démarré** pendant ce temps.

**Option B : avec l'Apache de MAMP**

1. Copie le dossier `tp-coop-moto` dans `/Applications/MAMP/htdocs/`.
2. Ouvre <http://localhost:8888/tp-coop-moto/public/>.

Cela marche grâce au fichier `public/.htaccess` et à la fonction `url()` qui ajoute le préfixe `/tp-coop-moto/public` aux liens. Si les pages autres que l'accueil donnent « Not Found », utilise l'option A, ou change le *Document Root* de MAMP (*Preferences* → *Server*) pour qu'il pointe sur le dossier `public` du projet, puis ouvre <http://localhost:8888/>.

> **Ce que j'ai testé, et ce que je n'ai pas pu tester.** J'ai testé le SQL sur MariaDB (un cousin de MySQL) et toute l'application avec le serveur intégré de PHP, y compris un fonctionnement dans un sous-dossier semblable à l'option B. Je n'ai pas pu tester sur MAMP lui-même. Le projet n'utilise aucune fonction réservée à MySQL 8 : il doit donc aussi fonctionner si ton MAMP embarque MySQL 5.7 (dans ce cas, les lignes `CHECK` sont simplement ignorées par la base, mais l'application PHP refait les mêmes vérifications).

## 5.4 Erreurs de connexion fréquentes

| Message | Cause probable | Que faire |
| --- | --- | --- |
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL n'est pas démarré, ou mauvais port | Voyant MySQL vert dans MAMP ? Port identique à `config.php` ? |
| `SQLSTATE[HY000] [1045] Access denied for user` | Mauvais mot de passe ou utilisateur | Corriger `db_user` / `db_pass` dans `config.php` |
| `SQLSTATE[HY000] [1049] Unknown database` | La base n'est pas créée | Refaire l'étape 2 (import des scripts) |
| `SQLSTATE[42S02] ... Table ... doesn't exist` | Scripts importés dans le mauvais ordre ou incomplets | Réimporter `01`, `02`, `03` dans l'ordre |
| Page blanche | Erreur PHP masquée | Voir 6.6 |

---

# Partie 6 : prendre le contrôle, modifier le projet

Comprendre, c'est être capable de **modifier**. Voici des recettes pour t'entraîner. Elles ont toutes été testées sur le projet.

## 6.1 Recette 1 : ajouter la marque de la moto et l'afficher dans la liste du jour

Objectif : une colonne « Marque » dans la page d'accueil. Elle touche **les trois couches** : base, modèle, vue.

**Étape 1 : la base.** Dans phpMyAdmin (onglet SQL de la base `coop_livraison`) :

```sql
ALTER TABLE moto ADD marque VARCHAR(50) NULL;
UPDATE moto SET marque = 'Yamaha' WHERE id_moto = 1;
UPDATE moto SET marque = 'Honda'  WHERE id_moto IN (2, 3);
```

- `ALTER TABLE ... ADD` : **modifie** la structure d'une table existante (ici, ajoute une colonne).
- `NULL` : la colonne peut rester vide pour les motos qui n'ont pas de marque.
- `UPDATE ... SET ... WHERE` : modifie des lignes existantes.

*(Pour que ce changement survive à une réinstallation, ajoute aussi `marque VARCHAR(50) NULL` dans le `CREATE TABLE moto` de `01_schema.sql`.)*

**Étape 2 : le modèle** (`app/Models/TourneeModel.php`, méthode `listeDuJour`). Ajoute `m.marque` dans le `SELECT` **et** dans le `GROUP BY` (c'est la règle d'or de la partie 3) :

```sql
SELECT DATE(t.date_debut) AS jour, m.immatriculation AS moto, m.marque, l.nom AS livreur, ...
...
GROUP BY DATE(t.date_debut), m.id_moto, m.immatriculation, m.marque, l.id_livreur, l.nom
```

**Étape 3 : la vue** (`app/views/jour.php`). Ajoute l'en-tête et la cellule :

```php
<th>Moto</th><th>Marque</th> ...
<td><?= e($l['moto']) ?></td><td><?= e($l['marque']) ?></td> ...
```

**Résultat :** la page affiche `M1 | Yamaha | Rakoto | ...`.

**Ce que tu as compris :** une nouvelle information suit toujours le même chemin : **table → requête du modèle → vue**. Le contrôleur n'a même pas changé.

## 6.2 Recette 2 : la distance donnée est celle de l'aller seul

Si le prof précise que `distance_km` est l'**aller** et que la tournée est un aller-retour, il faut multiplier par 2. Il y a **un seul endroit** où les km sont calculés : la requête Q1.

- `app/Models/TourneeModel.php`, méthode `listeDuJour` : remplace `SUM(tr.distance_km)` par `SUM(tr.distance_km * 2)`.
- `database/04_requetes.sql`, requête Q1 : même changement.
- Dans `README.md` et ce guide, mets à jour l'hypothèse.

Tu vois l'intérêt de n'avoir **aucune distance stockée en double** : un seul changement, et tout est cohérent.

## 6.3 Recette 3 : créer une nouvelle page (« toutes les tournées d'une moto »)

Cette recette montre le chemin complet d'une nouvelle fonctionnalité : **route → contrôleur → modèle → vue**.

**Étape 1 : la route** (`app/config/routes.php`) :

```php
Flight::route('GET /moto/@id:[0-9]+', [TourneeController::class, 'moto']);
```

`@id:[0-9]+` : « un morceau d'adresse nommé `id`, qui ne doit contenir que des chiffres ». Ainsi `/moto/1` est accepté et `/moto/abc` donne une page « introuvable » (testé). Flight transmet cet `id` à la méthode **sous forme de texte**.

**Étape 2 : le contrôleur** (`TourneeController.php`) :

```php
public function moto(string $id): void
{
    $model = new TourneeModel(Flight::db());
    Flight::render('moto', ['id' => (int) $id, 'tournees' => $model->tourneesDeLaMoto((int) $id)]);
}
```

`(int) $id` convertit le texte en nombre entier : c'est une protection supplémentaire.

**Étape 3 : le modèle** (`TourneeModel.php`) :

```php
public function tourneesDeLaMoto(int $idMoto): array
{
    return $this->all(
        'SELECT t.id_tournee, t.date_debut, l.nom AS livreur, t.recette, t.carburant
         FROM tournee t JOIN livreur l ON l.id_livreur = t.id_livreur
         WHERE t.id_moto = :m ORDER BY t.date_debut DESC', ['m' => $idMoto]);
}
```

**Étape 4 : la vue** (nouveau fichier `app/views/moto.php`, sur le modèle des autres) :

```php
<?php ob_start(); ?>
<section>
  <h1>Tournées de la moto n° <?= e($id) ?></h1>
  <table>
    <tr><th>Tournée</th><th>Début</th><th>Livreur</th><th>Recette</th><th>Carburant</th></tr>
    <?php foreach ($tournees as $t): ?>
    <tr><td><?= e($t['id_tournee']) ?></td><td><?= e($t['date_debut']) ?></td><td><?= e($t['livreur']) ?></td>
        <td><?= e($t['recette']) ?></td><td><?= e($t['carburant']) ?></td></tr>
    <?php endforeach; ?>
  </table>
</section>
<?php $titre = 'Moto'; $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
```

Teste avec <http://localhost:8080/moto/1> : tu dois voir les tournées 6, 4, 2 et 1.

## 6.4 Recette 4 : ajouter une règle de validation

Exemple : refuser une recette supérieure à 500 000 Ar (probablement une faute de frappe). Dans `TourneeModel::ajouter`, à côté des autres contrôles :

```php
if ($recette > 500000) return 'Recette trop élevée : vérifiez la saisie.';
```

Règle de méthode : une validation **commence par `if (condition d'erreur) return 'message';`**. Si aucune condition n'est vraie, le code continue jusqu'à l'`INSERT`.

## 6.5 Recette 5 : ajouter des données (motos, livreurs, dépôts…)

L'application ne propose pas de formulaire pour créer une moto, un livreur, un dépôt, une zone ou un trajet (l'énoncé parle de saisir les **tournées**, pannes, minimums et taux). Ces données de référence se créent en SQL :

```sql
INSERT INTO moto (immatriculation) VALUES ('M4');
INSERT INTO livreur (nom) VALUES ('Soa');
INSERT INTO depot (nom) VALUES ('Tanjombato');
INSERT INTO zone (nom) VALUES ('Isotry');
INSERT INTO trajet (id_depot, id_zone, distance_km) VALUES (3, 3, 9);
INSERT INTO versement_min (id_moto, date_debut, montant) VALUES (4, '2026-12-01', 45000);
```

Rappel : les colonnes `AUTO_INCREMENT` (`id_moto`…) se numérotent seules. Pour connaître le numéro d'un dépôt ou d'une zone, regarde la table dans phpMyAdmin. Si ton prof veut des formulaires pour ces tables, c'est la Recette 3 répétée (une route, un contrôleur, un modèle, une vue).

## 6.6 Comment déboguer : trouver le problème

**Règle d'or : toujours isoler la couche en cause.**

| Symptôme | Où chercher | Comment |
| --- | --- | --- |
| Un chiffre est faux | Le SQL | Copie la requête du modèle dans phpMyAdmin et exécute-la seule |
| L'affichage est faux (colonne manquante, mauvais format) | La vue | Regarde le HTML ; vérifie les noms de colonnes |
| La page « n'existe pas » (404) | Les routes | La route est-elle dans `routes.php` ? Avec la bonne méthode (GET/POST) ? |
| Page blanche | Une erreur PHP masquée | Ajoute **temporairement** `ini_set('display_errors', '1'); error_reporting(E_ALL);` en haut de `public/index.php` |
| `Class "App\..." not found` | Le nom de la classe ou du fichier | Le nom du fichier doit être **exactement** celui de la classe (`PanneModel.php` ↔ `class PanneModel`), avec la bonne **casse** (voir plus bas) et le bon `namespace` |
| `Undefined variable $xxx` dans une vue | Le contrôleur | A-t-il passé `'xxx' => ...` dans `Flight::render` ? |
| `Undefined array key "xxx"` | L'alias SQL | Le nom entre crochets dans la vue (`$l['moto']`) doit être **identique** à l'alias du `SELECT` (`AS moto`) |
| `... is not in GROUP BY clause` | Le `GROUP BY` | Applique la règle d'or : toute colonne non agrégée du `SELECT` doit être dans le `GROUP BY` |
| Les liens mènent à une mauvaise adresse | Les vues | Utilise `url('/page')` et non `/page` en dur |

**Deux outils simples :**

- `var_dump($variable); exit;` : affiche le contenu d'une variable et arrête le programme. À placer dans le contrôleur pour voir ce que le modèle renvoie. **À retirer ensuite.**
- Le journal d'erreurs : dans MAMP, regarde les fichiers de logs (Apache et PHP) pour les erreurs masquées.

**Piège de la casse (majuscules/minuscules).** Sur Mac, `app/Models` et `app/models` désignent le même dossier. Mais sur Linux (le serveur de l'école, par exemple), ce sont **deux dossiers différents**. Un projet qui marche chez toi peut planter chez le prof. Respecte donc exactement la casse du projet du prof : `Controllers`, `Models`, `Middlewares`, `views`.

## 6.7 Exercices d'entraînement (avec solutions)

Fais-les **sans regarder** la solution d'abord. Résultats vérifiés sur les données de test.

| # | Exercice | Notion |
| --- | --- | --- |
| 1 | Bénéfice total **par livreur** | Comme Q2, avec `livreur` |
| 2 | Bénéfice **par mois** | `YEAR()`, `MONTH()` |
| 3 | **Nombre de tournées** de chaque moto (avec 0 pour M3) | `COUNT`, `LEFT JOIN` |
| 4 | Motos dont le bénéfice total dépasse 100 000 | `HAVING` |
| 5 | Motos **qui n'ont jamais eu de panne** | `LEFT JOIN ... IS NULL` |
| 6 | Livreurs qui **n'ont pas travaillé** le 5 décembre | `LEFT JOIN ... IS NULL` avec condition dans `ON` |
| 7 | **Salaire total** de chaque livreur | Agrégat sur une vue |
| 8 | Total des salaires à payer **par jour** | Agrégat sur une vue |
| 9 | Première et dernière tournée enregistrées | `MIN`, `MAX` |
| 10 | Ajouter une page « salaire total par livreur » | Recette 3 |

### Solutions

**1.** Résultat : Rakoto 135 000, Rabe 59 000.

```sql
SELECT l.nom AS livreur, SUM(t.recette - t.carburant) AS benefice
FROM livreur l
LEFT JOIN tournee t ON t.id_livreur = l.id_livreur
GROUP BY l.id_livreur, l.nom;
```

**2.** Résultat : décembre 2026 = 194 000.

```sql
SELECT YEAR(date_debut) AS annee, MONTH(date_debut) AS mois, SUM(recette - carburant) AS benefice
FROM tournee
GROUP BY YEAR(date_debut), MONTH(date_debut);
```

`YEAR()` et `MONTH()` extraient l'année et le mois d'une date.

**3.** Résultat : M1 = 4, M2 = 2, M3 = 0.

```sql
SELECT m.immatriculation, COUNT(t.id_tournee) AS nb_tournees
FROM moto m
LEFT JOIN tournee t ON t.id_moto = m.id_moto
GROUP BY m.id_moto, m.immatriculation;
```

On compte `t.id_tournee` (et non `*`) : pour M3, cette colonne est `NULL`, et `COUNT(colonne)` **ignore les `NULL`**, donc 0. Avec `COUNT(*)`, M3 afficherait 1 (la ligne « vide » du `LEFT JOIN`).

**4.** Résultat : M1 (138 000).

```sql
SELECT m.immatriculation, SUM(t.recette - t.carburant) AS benefice
FROM moto m
JOIN tournee t ON t.id_moto = m.id_moto
GROUP BY m.id_moto, m.immatriculation
HAVING SUM(t.recette - t.carburant) > 100000;
```

**`WHERE` ou `HAVING` ?** `WHERE` filtre les **lignes** *avant* le regroupement ; il ne peut donc pas parler de `SUM(...)` qui n'existe pas encore. `HAVING` filtre les **groupes** *après* le regroupement. Moyen mnémotechnique : « `WHERE` = avant `GROUP BY`, `HAVING` = après ».

**5.** Résultat : M1.

```sql
SELECT m.immatriculation
FROM moto m
LEFT JOIN panne p ON p.id_moto = m.id_moto
WHERE p.id_panne IS NULL;
```

**6.** Résultat : Rabe.

```sql
SELECT l.nom
FROM livreur l
LEFT JOIN tournee t ON t.id_livreur = l.id_livreur AND DATE(t.date_debut) = '2026-12-05'
WHERE t.id_tournee IS NULL;
```

La condition sur le jour est dans le `ON` (voir 3.5).

**7.** Résultat : Rakoto 43 000, Rabe 5 600.

```sql
SELECT l.nom AS livreur, SUM(s.salaire) AS salaire_total
FROM v_salaire_jour s
JOIN livreur l ON l.id_livreur = s.id_livreur
GROUP BY l.id_livreur, l.nom;
```

**8.** Résultat : 1er déc. = 17 400 ; 2 déc. = 13 200 ; 5 déc. = 18 000.

```sql
SELECT s.jour, SUM(s.salaire) AS total_salaires
FROM v_salaire_jour s
GROUP BY s.jour;
```

**9.** Résultat : première le 1er déc. à 8 h, dernière le 5 déc. à 8 h.

```sql
SELECT MIN(date_debut) AS premiere, MAX(date_debut) AS derniere FROM tournee;
```

**10.** Suis la Recette 3, avec la requête de l'exercice 7 dans le modèle.

---

# Partie 7 : préparer l'examen

## 7.1 Les questions qu'on peut te poser, avec des réponses modèles

**Pourquoi une table `trajet` et pas la distance dans `zone` ?**
Parce que la distance dépend du couple (dépôt, zone) : d'Analakely à Ankorondrano, 8 km, mais à Anosizato, 10 km. Une zone ne peut pas avoir deux distances. La table `trajet` représente le plusieurs-à-plusieurs entre dépôt et zone et porte la distance.

**Pourquoi pas de table `moto_livreur` ?**
Parce que `tournee` enregistre déjà, pour chaque course, quelle moto et quel livreur. Une table de plus répéterait l'information et pourrait la contredire.

**Comment garantit-on qu'un livreur ne change pas de moto en cours de tournée ?**
Par la structure : une ligne de `tournee` n'a qu'un `id_moto` et qu'un `id_livreur`.

**Comment garde-t-on les anciens salaires corrects quand les pourcentages changent ?**
On n'écrase jamais : on **ajoute** une ligne datée dans `param_salaire`. Pour un jour donné, on utilise la ligne dont la date est la plus récente parmi celles qui sont ≤ ce jour (`MAX(date_debut)` avec `date_debut <= jour`). Même principe pour le versement minimum.

**Pourquoi additionne-t-on les recettes avant de comparer au minimum ?**
Parce que la règle porte sur le versement de la moto **pour la journée**, pas sur une tournée. Deux tournées de 30 000 avec un minimum de 50 000 donnent 15 000 (25 % de 60 000) et non 4 800.

**Quelle différence entre `JOIN` et `LEFT JOIN` ?**
`JOIN` ne garde que les lignes qui ont une correspondance des deux côtés. `LEFT JOIN` garde toutes les lignes de la table de gauche, avec `NULL` à droite quand il n'y a pas de correspondance. Exemple : une moto sans tournée n'apparaît pas avec `JOIN`, mais apparaît avec `LEFT JOIN`.

**Quelle différence entre `WHERE` et `HAVING` ?**
`WHERE` filtre les lignes avant le regroupement ; `HAVING` filtre les groupes après (par exemple sur un `SUM`).

**Pourquoi tester `IS NULL` et non `= NULL` ?**
Parce que comparer avec `NULL` ne donne ni vrai ni faux mais « inconnu » : `x = NULL` n'est jamais vrai. Seul `IS NULL` teste l'absence de valeur.

**Comment trouve-t-on les motos disponibles ?**
Avec un `LEFT JOIN` entre `moto` et les pannes qui couvrent la date, puis `WHERE p.id_panne IS NULL` : on garde les motos pour lesquelles aucune panne n'a été trouvée. Les conditions de date sont dans le `ON`.

**Comment calcule-t-on le taux de pannes quand une panne chevauche deux mois ?**
On coupe la panne aux bornes du mois : début utile = `GREATEST(début de panne, début du mois)`, fin utile = `LEAST(fin de panne, fin du mois)`, jours = `DATEDIFF(fin utile, début utile) + 1`. On additionne par moto, on divise par 25, on multiplie par 100 et on plafonne à 100.

**À quoi servent les vues dans ce projet ?**
À découper les calculs compliqués (bénéfice max par jour, versement, minimum en vigueur, taux en vigueur, salaire) en étapes simples, nommées et vérifiables une par une.

**Pourquoi des requêtes préparées ?**
Pour empêcher l'injection SQL : la requête et les valeurs sont envoyées séparément, donc une valeur saisie ne peut jamais être interprétée comme du SQL.

**À quoi sert le dossier `Models` / `Controllers` / `views` ?**
Modèle : SQL et règles de validation. Contrôleur : reçoit la demande, appelle le modèle, choisit la vue. Vue : affiche en HTML. Séparer permet de savoir où chercher quand quelque chose ne va pas.

**Pourquoi redirige-t-on après un formulaire ?**
Pour éviter qu'un rechargement de page renvoie le formulaire et enregistre deux fois la même chose (Post/Redirect/Get).

## 7.2 « Et si le prof change l'énoncé ? » : où modifier

| Changement demandé | Ce qu'il faut modifier |
| --- | --- |
| La distance donnée est l'aller seul | Multiplier par 2 dans Q1 (voir 6.2) |
| Un mois compte 26 jours (ou autre) | Remplacer `25` dans `PanneModel::tauxMensuel` et dans Q6 |
| Le taux dépend de la moto | Déplacer `taux_haut` et `taux_bas` dans `versement_min` (une ligne par moto et par date), et adapter les vues `v_taux_effet` et `v_salaire_jour` |
| Trois paliers de salaire au lieu de deux | Ajouter une colonne de taux et une branche `WHEN` dans le `CASE` de `v_salaire_jour` |
| Le bénéfice est calculé **après** le salaire | Soustraire le salaire de chaque jour : joindre `v_salaire_jour` (agrégée par jour) à Q3, et décider avec le prof comment répartir sur les tournées |
| Les pannes ont une heure de début/fin | Passer `panne.date_debut` et `date_fin` en `DATETIME` et adapter les comparaisons de Q5 et Q6 |
| Deux livreurs sur une moto le même jour | Définir avec le prof à qui va le versement ; retirer la règle de `TourneeModel::ajouter` ; adapter `v_versement_jour` |
| L'aller et le retour ne sont pas dans le même dépôt | `trajet` devient (dépôt de départ, dépôt d'arrivée, zone) ou on ajoute un second `id_depot` à la tournée |

## 7.3 Auto-évaluation : je sais expliquer…

Coche mentalement. Pour chaque ligne, tu dois pouvoir répondre **à voix haute, sans regarder**.

- [ ] La différence entre clé primaire et clé étrangère.
- [ ] Pourquoi `trajet` existe, avec l'exemple des deux dépôts.
- [ ] Pourquoi `tournee` joue le rôle de table de liaison moto ↔ livreur.
- [ ] Comment fonctionne l'historique des taux (frise, `MAX(date_debut)`).
- [ ] `GROUP BY` : ce qu'est une « boîte », et la règle d'or.
- [ ] `JOIN` contre `LEFT JOIN`, avec la moto M3.
- [ ] `WHERE` contre `HAVING`.
- [ ] Pourquoi les conditions d'un `LEFT JOIN` vont dans le `ON`.
- [ ] `NULL`, `IS NULL`, `COALESCE`.
- [ ] Comment on coupe une panne aux bornes d'un mois.
- [ ] Les quatre marches du salaire (versement → minimum en vigueur → taux en vigueur → salaire).
- [ ] Le parcours d'une requête dans l'application (route → contrôleur → modèle → base → vue).
- [ ] Pourquoi `e()` et pourquoi les requêtes préparées.
- [ ] Où modifier le projet quand l'énoncé change.

## 7.4 Plan de révision proposé (3 sessions)

| Session | Contenu | Objectif |
| --- | --- | --- |
| 1 (2 h) | Parties 1 et 2 ; dessiner le schéma de mémoire | Savoir justifier chaque table |
| 2 (3 h) | Partie 3 ; refaire Q1 à Q7 à la main, puis exercices 1 à 9 | Savoir écrire chaque requête sans modèle |
| 3 (3 h) | Parties 4 et 6 ; refaire la Recette 3 sans regarder ; expliquer le parcours d'une page | Savoir modifier le projet |

---

# Annexe : les requêtes « avancées » que tu croiseras

Dans mon premier document, j'avais utilisé des requêtes que tu ne connaissais pas encore. J'ai **supprimé** ces requêtes du projet, mais tu peux les voir dans ton cours ou à l'examen. Voici, pour chacune, **ce qu'elle fait** et **l'équivalent déjà présent dans le projet**.

## A.1 `RANK() OVER (PARTITION BY ...)` : numéroter dans chaque groupe

C'est une **fonction de fenêtre**[^fenetre] (MySQL 8.0 et plus). Elle numérote les lignes **à l'intérieur de chaque groupe**, sans fusionner les lignes (contrairement à `GROUP BY`).

```sql
SELECT jour, id_tournee, benefice
FROM (
    SELECT DATE(date_debut) AS jour, id_tournee, recette - carburant AS benefice,
           RANK() OVER (PARTITION BY DATE(date_debut) ORDER BY recette - carburant DESC) AS rang
    FROM tournee
) classement
WHERE rang = 1;
```

Lecture de `RANK() OVER (PARTITION BY jour ORDER BY benefice DESC)` :

- `PARTITION BY jour` : « fais une boîte par jour » ;
- `ORDER BY benefice DESC` : « dans chaque boîte, trie du plus grand au plus petit bénéfice » ;
- `RANK()` : « donne le rang 1, 2, 3… » ; deux ex æquo ont le **même** rang et le suivant saute un numéro.

| jour | tournée | bénéfice | rang |
| --- | --- | --- | --- |
| 1er déc. | T1 | 25 000 | 1 |
| 1er déc. | T2 | 25 000 | 1 |
| 1er déc. | T3 | 24 000 | 3 |
| 2 déc. | T4 | 35 000 | 1 |
| 2 déc. | T5 | 32 000 | 2 |
| 5 déc. | T6 | 53 000 | 1 |

`WHERE rang = 1` garde les meilleures. **Équivalent dans le projet :** les vues `v_benefice_tournee` et `v_benefice_max_jour` + une jointure (Q4).

## A.2 `WITH ... AS (...)` : donner un nom à un résultat intermédiaire

C'est une **CTE**[^cte] (*Common Table Expression*, MySQL 8.0 et plus). Elle se comporte comme une vue **temporaire**, valable pour une seule requête.

```sql
WITH v AS (
    SELECT id_livreur, id_moto, DATE(date_debut) AS jour, SUM(recette) AS versement
    FROM tournee
    GROUP BY id_livreur, id_moto, DATE(date_debut)
)
SELECT * FROM v;
```

**Équivalent dans le projet :** les vues (`CREATE VIEW`). La différence : une vue reste enregistrée dans la base, une CTE disparaît à la fin de la requête.

## A.3 Sous-requête

Une **sous-requête**[^sousrequete] est une requête placée **dans** une autre. Exemple : trouver le minimum en vigueur d'une moto pour un jour donné :

```sql
(SELECT x.montant
   FROM versement_min x
  WHERE x.id_moto = v.id_moto AND x.date_debut <= v.jour
  ORDER BY x.date_debut DESC
  LIMIT 1)
```

- `ORDER BY x.date_debut DESC` : trie du plus récent au plus ancien ;
- `LIMIT 1` : ne garde que la première ligne, donc **la plus récente** ;
- `v.id_moto` et `v.jour` viennent de la requête **extérieure** : on parle de sous-requête *corrélée*.

**Équivalent dans le projet :** `MAX(date_debut)` dans la vue `v_min_effet`, puis une jointure pour retrouver le montant.

## A.4 `EXISTS` et `NOT EXISTS`

`NOT EXISTS (sous-requête)` est vrai quand la sous-requête ne renvoie **aucune** ligne. Pour Q5 :

```sql
SELECT m.immatriculation
FROM moto m
WHERE NOT EXISTS (
    SELECT 1 FROM panne p
    WHERE p.id_moto = m.id_moto
      AND p.date_debut <= '2026-12-02'
      AND (p.date_fin IS NULL OR p.date_fin >= '2026-12-02')
);
```

(`SELECT 1` : on se moque de ce qu'on sélectionne, on veut seulement savoir **s'il existe** une ligne.)

**Équivalent dans le projet :** `LEFT JOIN ... WHERE p.id_panne IS NULL` (Q5). Les deux donnent le même résultat.

## A.5 `ON DUPLICATE KEY UPDATE`

Utilisé avec un `INSERT` : « insère cette ligne ; **si la clé existe déjà**, mets plutôt à jour ».

```sql
INSERT INTO param_salaire (date_debut, taux_haut, taux_bas) VALUES ('2026-12-20', 0.4, 0.2)
ON DUPLICATE KEY UPDATE taux_haut = VALUES(taux_haut), taux_bas = VALUES(taux_bas);
```

**Dans le projet :** on fait un `INSERT` simple, et si une valeur existe déjà à cette date, l'application affiche « existe déjà » (l'erreur `1062` de la base). C'est plus prudent pour des valeurs qui touchent les salaires.

## A.6 `LIMIT`

`LIMIT n` ne garde que les `n` premières lignes d'un résultat (avec `ORDER BY` avant). Exemple : les 3 tournées les plus rentables de tous les temps.

```sql
SELECT id_tournee, recette - carburant AS benefice FROM tournee ORDER BY benefice DESC LIMIT 3;
```

## A.7 Tableau récapitulatif

| Notion avancée | Ce qu'elle fait | Équivalent dans le projet |
| --- | --- | --- |
| `RANK() OVER` | Numérote dans chaque groupe | Vue du maximum + jointure |
| `WITH` | Résultat intermédiaire temporaire | `CREATE VIEW` |
| Sous-requête corrélée | Requête dans une requête, liée à la ligne courante | `MAX(...)` dans une vue + jointure |
| `NOT EXISTS` | « Il n'existe aucune ligne telle que… » | `LEFT JOIN ... IS NULL` |
| `ON DUPLICATE KEY UPDATE` | Insérer ou mettre à jour | `INSERT` + message d'erreur si doublon |
| `LIMIT` | Garder les n premières lignes | — |

---

# Glossaire

[^mn]: **Many-to-many** (plusieurs-à-plusieurs, N:N) : chaque élément d'un côté peut être lié à plusieurs de l'autre, et inversement. **One-to-many** (1:N) : un élément d'un côté est lié à plusieurs de l'autre, mais pas l'inverse.
[^bdd]: **Base de données** : ensemble organisé de données, géré par un logiciel (ici MySQL) qui permet de les enregistrer, les retrouver et les calculer.
[^table]: **Table** : tableau de la base. Chaque colonne est une information, chaque ligne un enregistrement.
[^cle-primaire]: **Clé primaire** : colonne (ou groupe de colonnes) dont la valeur identifie une ligne de façon unique.
[^cle-etrangere]: **Clé étrangère** : colonne qui contient la clé primaire d'une autre table, pour y faire référence. La base refuse une valeur qui n'existe pas dans l'autre table.
[^liaison]: **Table de liaison** (ou table d'association) : table intermédiaire qui relie deux tables par leurs clés étrangères, pour représenter un plusieurs-à-plusieurs.
[^scd]: **Historique par date d'effet** : technique qui consiste à ajouter une ligne datée à chaque changement de valeur au lieu d'écraser l'ancienne. En anglais, on parle de *Slowly Changing Dimension*.
[^date]: **`DATE`** : type de colonne contenant un jour (`2026-12-05`). **`DATETIME`** : jour et heure (`2026-12-05 08:00:00`).
[^null]: **`NULL`** : absence de valeur ; différent de 0 et du texte vide. Une comparaison avec `NULL` donne « inconnu ».
[^vue]: **Vue** : requête enregistrée sous un nom, qu'on utilise ensuite comme une table. Elle ne stocke pas de données : elle recalcule à chaque utilisation.
[^http]: **Requête HTTP** : message envoyé par le navigateur à un serveur web pour demander une page ou envoyer des données. HTTP est le « langage » du web.
[^php]: **PHP** : langage de programmation exécuté par le serveur pour fabriquer des pages web.
[^html]: **HTML** : langage qui décrit le contenu d'une page (titres, tableaux, formulaires) pour le navigateur.
[^mvc]: **MVC** (Modèle-Vue-Contrôleur) : manière d'organiser le code en trois rôles séparés : données, affichage, coordination.
[^flight]: **Flight** : petit framework PHP qui gère les routes, les vues et les redirections.
[^framework]: **Framework** : cadre de code déjà écrit, sur lequel on construit son application au lieu de tout recoder.
[^autoload]: **Chargement automatique (autoload)** : mécanisme qui retrouve et charge tout seul le fichier d'une classe quand on l'utilise, selon une convention de nommage (PSR-4 : `App\Models\PanneModel` ↔ `app/Models/PanneModel.php`).
[^pdo]: **PDO** : composant de PHP pour parler à une base de données de façon sécurisée (requêtes préparées, exceptions).
[^exception]: **Exception** : signal d'erreur que le programme « lance » ; s'il n'est pas rattrapé, l'exécution s'arrête.
[^constructeur]: **Constructeur** : méthode spéciale (`__construct`) appelée quand on crée un objet avec `new`, pour lui donner ce dont il a besoin.
[^mamp]: **MAMP** : logiciel gratuit pour Mac qui installe Apache, MySQL, PHP et phpMyAdmin (Mac, Apache, MySQL, PHP).
[^apache]: **Apache** : logiciel serveur web, qui reçoit les requêtes du navigateur et renvoie les pages.
[^mysql]: **MySQL** : logiciel de gestion de bases de données relationnelles (celles qu'on interroge en SQL).
[^phpmyadmin]: **phpMyAdmin** : interface web pour gérer MySQL (tables, import de scripts, exécution de requêtes).
[^port]: **Port** : numéro qui identifie un service sur une machine (ex. 8888 pour le site, 8889 pour la base dans MAMP).
[^fenetre]: **Fonction de fenêtre** : fonction (`RANK`, `ROW_NUMBER`, `SUM ... OVER`) qui calcule sur un groupe de lignes sans les fusionner. Disponible à partir de MySQL 8.0.
[^cte]: **CTE** (*Common Table Expression*) : résultat intermédiaire nommé par `WITH`, valable le temps d'une requête.
[^sousrequete]: **Sous-requête** : requête placée à l'intérieur d'une autre requête.
