# TP Coopérative de livraison à moto

Application web de gestion des tournées d'une coopérative de livraison à moto à Antananarivo : saisie des tournées, bénéfices, pannes des motos et salaires des livreurs.
Projet du **TP Préparation Examen (décembre 2026)** : conception de base de données, requêtes SQL, application PHP Flight MVC[^mvc] + MySQL. Il suit la structure du projet de démonstration du prof (`flight-sqlite-demo`).

## Ce que fait l'application

| Page | Ce qu'on y fait | Requête |
| --- | --- | --- |
| `/` Liste du jour | Moto, livreur, km, recette, carburant d'un jour | Q1 |
| `/benefices` | Bénéfice par moto, par jour, tournées les plus rentables | Q2, Q3, Q4 |
| `/pannes` | Motos disponibles à une date, taux de panne du mois, saisie des pannes | Q5, Q6 |
| `/salaires` | Salaire journalier, saisie du versement minimum et des pourcentages | Q7 |
| `/saisie` | Nouvelle tournée | — |

## Démarrage rapide avec MAMP (Mac)

**Prérequis** : MAMP (Apache + MySQL + PHP). Le dossier `vendor/` (framework Flight) est **déjà inclus** : pas besoin de Composer.

1. **Démarrer MAMP** (voyants Apache et MySQL au vert).
2. **Créer la base** : dans phpMyAdmin (WebStart → Tools → phpMyAdmin), onglet **Importer**, sans base sélectionnée, importer **dans cet ordre** :
   `database/01_schema.sql`, puis `database/02_vues.sql`, puis `database/03_donnees.sql`.
3. **Lancer l'application** depuis le dossier du projet, avec le PHP de MAMP :

```bash
ls /Applications/MAMP/bin/php/                  # repérer la version, ex. php8.2.0
/Applications/MAMP/bin/php/php8.2.0/bin/php -S localhost:8080 -t public
```

Ouvrez <http://localhost:8080> : la page affiche la liste du dernier jour de test (5 décembre 2026).

Explication des commandes :

- `ls /Applications/MAMP/bin/php/` liste les versions de PHP installées par MAMP.
- `php -S localhost:8080 -t public` démarre le serveur web intégré à PHP ; `-S` donne l'adresse et le port, `-t public` désigne le dossier servi. `Ctrl + C` l'arrête.
- Variante : copier le dossier dans `/Applications/MAMP/htdocs/` et ouvrir <http://localhost:8888/tp-coop-moto/public/>.

Le détail pas à pas, avec les erreurs fréquentes, est dans la **partie 5 de [docs/GUIDE_COMPLET.md](docs/GUIDE_COMPLET.md)**.

## Configuration de la base

Dans `app/config/config.php`, les valeurs par défaut sont celles de MAMP : **port MySQL 8889, utilisateur `root`, mot de passe `root`**. Si vous les avez changées dans MAMP, modifiez-les dans ce fichier, ou passez des variables d'environnement (valeurs par défaut entre parenthèses) :

| Variable | Rôle |
| --- | --- |
| `DB_HOST` (`127.0.0.1`) | Serveur MySQL |
| `DB_PORT` (`8889`) | Port |
| `DB_NAME` (`coop_livraison`) | Nom de la base |
| `DB_USER` (`root`) | Utilisateur |
| `DB_PASS` (`root`) | Mot de passe |

Avec Apache, `public/.htaccess` renvoie toutes les URL vers `index.php`.

## Utilisation

1. **Saisir une tournée** : page *+ Tournée*. L'application refuse les chevauchements de créneau (moto ou livreur), une moto en panne, et un deuxième livreur sur la même moto le même jour.
2. **Déclarer une panne** : page *Pannes*. Laisser la date de fin vide signifie « panne en cours » ; on la termine avec le bouton *Terminer*.
3. **Changer un taux ou un versement minimum** : page *Salaires*. On ajoute une valeur avec une date d'effet ; l'ancienne est conservée. L'application refuse une date qui toucherait des tournées déjà enregistrées, pour que les anciens salaires restent exacts.

## Structure du projet

```
tp-coop-moto/
├── composer.json / composer.lock   dépendances (Flight) et chargement automatique de App\
├── vendor/                         framework Flight, fourni par le prof (à rendre avec le projet)
├── public/
│   ├── index.php                   point d'entrée : connexion, config, routes
│   └── .htaccess                   pour Apache
├── app/
│   ├── config/
│   │   ├── config.php              paramètres (base, dossier des vues)
│   │   ├── routes.php              toutes les routes
│   │   └── helpers.php             e() (échappement HTML) et retour() (redirection avec message)
│   ├── Controllers/                TourneeController, PanneController, SalaireController
│   ├── Models/                     BaseModel + TourneeModel, PanneModel, SalaireModel : tout le SQL
│   ├── Middlewares/                vide (aucune authentification demandée par ce TP)
│   └── views/                      layout.php + une vue par page
├── database/
│   ├── 01_schema.sql               création de la base et des tables
│   ├── 02_vues.sql                 les 6 vues (calculs découpés en étapes)
│   ├── 03_donnees.sql              données de test
│   └── 04_requetes.sql             les 7 requêtes du TP, exécutables seules
└── docs/
    ├── GUIDE_COMPLET.md            tutoriel complet pour débutant : sujet, conception, requêtes, PHP, MAMP
    ├── SUJET_PAR_ETAPES.md         le sujet pas à pas, avec l'état de la base après chaque événement
    ├── MCD_MLD.md                  MCD et MLD (Merise), règles de passage, exercices corrigés
    ├── TABLES.md                   chaque table expliquée, avec schémas Mermaid
    ├── FLUX_APPLICATION.md         les flux de l'application en schémas (routes, saisies, contrôles)
    ├── AIDE_MEMOIRE_SQL.md         les 8 motifs SQL du projet, fonctions, erreurs
    ├── DEMO_SOUTENANCE.md          runbook pour présenter le projet en 10 minutes
    ├── ARCHITECTURE.md             résumé de l'architecture et des choix
    ├── REQUETES.md                 aide-mémoire des 7 requêtes
    └── VERIFICATION.md             jeu de test et résultats attendus
```

### Les conventions du prof, reprises ici

- Le dossier `app/` est le namespace `App\` : le fichier `app/Models/PanneModel.php` contient la classe `App\Models\PanneModel`. Composer charge ces classes tout seul (PSR-4[^psr]), sans `require`.
- Un modèle reçoit la connexion dans son constructeur : `new PanneModel(Flight::db())`.
- Un contrôleur appelle le modèle puis affiche une vue avec `Flight::render('nom_de_vue', [...])`.
- Chaque vue construit son contenu avec `ob_start()` puis l'insère dans `layout.php`.
- Les routes sont déclarées dans `app/config/routes.php` : `Flight::route('GET /', [Classe::class, 'methode'])`.

## Pour comprendre le projet, dans l'ordre

1. **[docs/GUIDE_COMPLET.md](docs/GUIDE_COMPLET.md)** : le tutoriel principal. À lire en entier, dans l'ordre, la première fois.
2. [docs/SUJET_PAR_ETAPES.md](docs/SUJET_PAR_ETAPES.md) : le sujet raconté pas à pas, avec la matrice « exigence → table → requête → page → test ».
3. [docs/MCD_MLD.md](docs/MCD_MLD.md) : le MCD et le MLD du projet, avec les règles de passage.
4. [docs/TABLES.md](docs/TABLES.md) : chaque table expliquée avec schémas.
5. [docs/FLUX_APPLICATION.md](docs/FLUX_APPLICATION.md) : comment les fichiers de l'application travaillent ensemble.
6. [docs/AIDE_MEMOIRE_SQL.md](docs/AIDE_MEMOIRE_SQL.md) : les motifs SQL à reconnaître.
7. [docs/DEMO_SOUTENANCE.md](docs/DEMO_SOUTENANCE.md) : le déroulé pour présenter le projet.
8. [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), [docs/REQUETES.md](docs/REQUETES.md) et [docs/VERIFICATION.md](docs/VERIFICATION.md) : résumés et résultats attendus.

Les schémas sont écrits en Mermaid : ouvrez les fichiers dans Obsidian (ou GitHub) pour les voir en images.

## Contribuer

- Tout le SQL de l'application est dans `app/Models/` ; les vues n'en contiennent pas.
- Toute valeur venant de l'utilisateur passe par une requête préparée[^prep] et toute valeur affichée par `e()` (protection contre l'injection SQL et le XSS[^xss]).
- Après une modification d'une requête, rejouer `database/04_requetes.sql` et comparer avec `docs/VERIFICATION.md`.

## Hypothèses à confirmer avec l'énoncé

- `distance_km` est la distance d'une **tournée complète** (aller + retour). Si le prof donne la distance de l'aller seul, multiplier par 2 dans les requêtes.
- Bénéfice = recette − carburant (le salaire n'est pas déduit).
- Une moto n'a qu'un livreur par jour (sinon « le total des recettes de la moto » ne désigne plus un seul livreur).
- Un mois compte 25 jours de travail ; les jours de panne sont comptés en jours calendaires et le taux est plafonné à 100 %.

[^mvc]: **MVC** : organisation du code en Modèle (données et SQL), Vue (affichage) et Contrôleur (reçoit la requête et coordonne). Flight est un framework PHP, c'est-à-dire un cadre de code prêt à l'emploi pour les routes et les vues.
[^psr]: **PSR-4** : règle de nommage qui relie le nom complet d'une classe (`App\Models\PanneModel`) au chemin de son fichier (`app/Models/PanneModel.php`).
[^prep]: **Requête préparée** : le SQL et les valeurs sont envoyés séparément à la base, ce qui empêche une valeur saisie de modifier la requête.
[^xss]: **XSS** (cross-site scripting) : faille où du texte saisi par un utilisateur est affiché tel quel et exécuté comme du code par le navigateur d'un autre.
