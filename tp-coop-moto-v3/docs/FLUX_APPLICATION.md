# Les flux de l'application, en schémas

Ce document montre **comment les fichiers de l'application travaillent ensemble** : qui appelle qui, dans quel ordre, et quelles vérifications précèdent chaque enregistrement.

- Le cours complet sur le MVC et le parcours d'une page est dans la partie 4 de [GUIDE_COMPLET.md](GUIDE_COMPLET.md).
- Les tables sont décrites dans [TABLES.md](TABLES.md).

## 1. Les fichiers et leurs liens

```mermaid
flowchart TD
    N(["Navigateur"]) -->|"requête"| IDX["public/index.php"]
    IDX --> AUTO["vendor/autoload.php<br/>(Flight + classes App)"]
    IDX --> CFG["app/config/config.php<br/>(base, port, mot de passe)"]
    IDX --> HLP["app/config/helpers.php<br/>e(), url(), retour()"]
    IDX --> RTE["app/config/routes.php"]
    RTE --> C1["TourneeController"]
    RTE --> C2["PanneController"]
    RTE --> C3["SalaireController"]
    C1 --> M1["TourneeModel"]
    C2 --> M2["PanneModel"]
    C3 --> M3["SalaireModel"]
    C2 --> M1
    C3 --> M1
    M1 --> BM["BaseModel (PDO)"]
    M2 --> BM
    M3 --> BM
    BM --> DB[("MySQL<br/>coop_livraison")]
    C1 --> V["app/views/*.php<br/>puis layout.php"]
    C2 --> V
    C3 --> V
    V -->|"HTML"| N
```

`PanneController` et `SalaireController` appellent aussi `TourneeModel`, uniquement pour récupérer la liste des motos des formulaires.

## 2. Les classes

```mermaid
classDiagram
    class BaseModel {
        <<abstract>>
        #PDO db
        #all(sql, params) array
        #value(sql, params) mixed
        #run(sql, params) int
    }
    class TourneeModel {
        +motos() array
        +livreurs() array
        +trajets() array
        +dernierJour() string
        +listeDuJour(jour) array
        +beneficeParMoto() array
        +beneficeParJour() array
        +plusRentables() array
        +ajouter(donnees) string
    }
    class PanneModel {
        +liste() array
        +disponibles(jour) array
        +tauxMensuel(mois) array
        +ajouter(moto, debut, fin) string
        +cloturer(id, fin) string
    }
    class SalaireModel {
        +versementsMin() array
        +taux() array
        +salaires(du, au) array
        +ajouterVersementMin(moto, date, montant) string
        +ajouterTaux(date, haut, bas) string
    }
    class TourneeController {
        +jour()
        +benefices()
        +saisie()
        +ajouter()
    }
    class PanneController {
        +index()
        +ajouter()
        +cloturer()
    }
    class SalaireController {
        +index()
        +ajouterVersementMin()
        +ajouterTaux()
    }
    BaseModel <|-- TourneeModel
    BaseModel <|-- PanneModel
    BaseModel <|-- SalaireModel
    TourneeController ..> TourneeModel : utilise
    PanneController ..> PanneModel : utilise
    PanneController ..> TourneeModel : liste des motos
    SalaireController ..> SalaireModel : utilise
    SalaireController ..> TourneeModel : liste des motos
```

Lecture : `BaseModel <|-- TourneeModel` signifie « `TourneeModel` **hérite** de `BaseModel` » (il reçoit ses trois aides `all`, `value`, `run`). Les méthodes qui renvoient `string` pour une saisie renvoient un **message d'erreur**, ou `null` si tout s'est bien passé. Le signe `+` veut dire « publique », `#` « protégée » (utilisable seulement par la classe et ses enfants).

## 3. Les routes : de l'adresse à la méthode

| Adresse | Méthode HTTP | Contrôleur → méthode | Modèle appelé | Vue |
| --- | --- | --- | --- | --- |
| `/` | GET | `TourneeController → jour` | `listeDuJour`, `dernierJour` | `jour` |
| `/benefices` | GET | `TourneeController → benefices` | `beneficeParMoto`, `beneficeParJour`, `plusRentables` | `benefices` |
| `/pannes` | GET | `PanneController → index` | `disponibles`, `tauxMensuel`, `liste`, `motos` | `pannes` |
| `/salaires` | GET | `SalaireController → index` | `salaires`, `versementsMin`, `taux`, `motos` | `salaires` |
| `/saisie` | GET | `TourneeController → saisie` | `motos`, `livreurs`, `trajets` | `saisie` |
| `/tournee` | POST | `TourneeController → ajouter` | `ajouter` | (redirection) |
| `/panne` | POST | `PanneController → ajouter` | `ajouter` | (redirection) |
| `/panne/fin` | POST | `PanneController → cloturer` | `cloturer` | (redirection) |
| `/versement-min` | POST | `SalaireController → ajouterVersementMin` | `ajouterVersementMin` | (redirection) |
| `/taux` | POST | `SalaireController → ajouterTaux` | `ajouterTaux` | (redirection) |

## 4. Afficher une page : `GET /benefices`

```mermaid
sequenceDiagram
    actor U as Utilisateur
    participant I as index.php + Flight
    participant C as TourneeController
    participant M as TourneeModel
    participant DB as MySQL
    participant V as vue benefices + layout

    U->>I: GET /benefices
    I->>C: route trouvée : benefices()
    C->>M: new TourneeModel(Flight::db())
    C->>M: beneficeParMoto()
    M->>DB: requête préparée Q2
    DB-->>M: lignes
    M-->>C: tableau
    C->>M: beneficeParJour()
    M->>DB: requête Q3
    DB-->>M: lignes
    M-->>C: tableau
    C->>M: plusRentables()
    M->>DB: requête Q4 (vues)
    DB-->>M: lignes
    M-->>C: tableau
    C->>V: Flight::render('benefices', 3 tableaux)
    V-->>U: page HTML
```

La connexion à la base n'est ouverte qu'au **premier** appel de `Flight::db()`, puis réutilisée pour toute la requête.

## 5. Enregistrer : `POST /tournee`

### 5.1 Le parcours

```mermaid
sequenceDiagram
    actor U as Utilisateur
    participant F as Formulaire /saisie
    participant C as TourneeController
    participant M as TourneeModel
    participant DB as MySQL

    U->>F: remplit et envoie
    F->>C: POST /tournee (champs du formulaire)
    C->>M: ajouter(données)
    M->>M: contrôles (voir 5.2)
    alt un contrôle échoue
        M-->>C: message d'erreur
        C-->>U: redirection vers /saisie?err=message
    else tout est valide
        M->>DB: INSERT préparé
        DB-->>M: ok
        M-->>C: null
        C-->>U: redirection vers /?msg=Tournée enregistrée
    end
```

La **redirection** après un `POST` (Post/Redirect/Get) évite qu'un rechargement de la page renvoie le formulaire et enregistre la tournée deux fois.

### 5.2 Les contrôles, dans l'ordre exact du code

```mermaid
flowchart TD
    S(["POST /tournee"]) --> V1{"Moto, livreur et trajet choisis ?"}
    V1 -- "non" --> E1["Erreur : Choisissez une moto, un livreur et un trajet"]
    V1 -- "oui" --> V2{"Dates valides ?"}
    V2 -- "non" --> E2["Erreur : Dates invalides"]
    V2 -- "oui" --> V3{"Fin après début ?"}
    V3 -- "non" --> E3["Erreur : La fin doit être après le début"]
    V3 -- "oui" --> V4{"Recette et carburant : nombres positifs ?"}
    V4 -- "non" --> E4["Erreur : Recette ou carburant invalide"]
    V4 -- "oui" --> V5{"La moto a-t-elle déjà une tournée sur ce créneau ?"}
    V5 -- "oui" --> E5["Erreur : moto déjà prise sur ce créneau"]
    V5 -- "non" --> V6{"Le livreur a-t-il déjà une tournée sur ce créneau ?"}
    V6 -- "oui" --> E6["Erreur : livreur déjà pris sur ce créneau"]
    V6 -- "non" --> V7{"La moto est-elle en panne ce jour-là ?"}
    V7 -- "oui" --> E7["Erreur : moto en panne"]
    V7 -- "non" --> V8{"Un autre livreur a-t-il utilisé cette moto ce jour-là ?"}
    V8 -- "oui" --> E8["Erreur : un autre livreur a déjà utilisé cette moto"]
    V8 -- "non" --> INS["INSERT dans tournee"]
    INS -- "refus de la base (clé étrangère)" --> E9["Erreur : moto, livreur ou trajet inexistant"]
    INS -- "ok" --> OK(["Succès : redirection vers / avec message"])
```

### 5.3 Le test de chevauchement

Deux périodes se chevauchent si **A commence avant que B finisse ET A finit après que B commence**. C'est la condition `date_debut < :fin AND date_fin > :debut` du code.

```mermaid
flowchart LR
    subgraph Chevauchement
        direction TB
        A1["Tournée existante : 08:00 → 09:00"]
        B1["Nouvelle : 08:30 → 09:30"]
    end
    subgraph Pas_de_chevauchement
        direction TB
        A2["Tournée existante : 08:00 → 09:00"]
        B2["Nouvelle : 10:00 → 11:00"]
    end
```

| Existante | Nouvelle | Existante commence avant la fin de la nouvelle ? | Existante finit après le début de la nouvelle ? | Résultat |
| --- | --- | --- | --- | --- |
| 08:00 → 09:00 | 08:30 → 09:30 | 08:00 < 09:30 oui | 09:00 > 08:30 oui | **chevauche** |
| 08:00 → 09:00 | 10:00 → 11:00 | 08:00 < 11:00 oui | 09:00 > 10:00 **non** | libre |
| 08:00 → 09:00 | 09:00 → 10:00 | 08:00 < 10:00 oui | 09:00 > 09:00 **non** | libre (on peut enchaîner) |

## 6. Les autres saisies

### 6.1 Ajouter une panne (`POST /panne`) et la terminer (`POST /panne/fin`)

```mermaid
flowchart TD
    S(["POST /panne"]) --> P1{"Moto et date de début valides ?"}
    P1 -- "non" --> PE1["Erreur"]
    P1 -- "oui" --> P2{"Fin vide, ou fin ≥ début ?"}
    P2 -- "non" --> PE2["Erreur : fin avant début"]
    P2 -- "oui" --> P3{"Une autre panne de cette moto chevauche la période ?"}
    P3 -- "oui" --> PE3["Erreur : chevauchement de pannes"]
    P3 -- "non" --> PI["INSERT dans panne (date_fin NULL si vide = en cours)"]
    PI --> POK(["Succès"])

    T(["POST /panne/fin"]) --> T1{"UPDATE ... WHERE id_panne = x<br/>AND date_fin IS NULL AND date_debut ≤ fin<br/>modifie 1 ligne ?"}
    T1 -- "non" --> TE["Erreur : panne introuvable, déjà terminée, ou date trop tôt"]
    T1 -- "oui" --> TOK(["Succès : la panne est terminée"])
```

Pourquoi interdire les pannes qui se chevauchent ? Les jours seraient comptés **deux fois** dans le taux de pannes.

### 6.2 Nouveaux pourcentages (`POST /taux`) et nouveau minimum (`POST /versement-min`)

```mermaid
flowchart TD
    S(["POST /taux ou /versement-min"]) --> A{"Date valide ?<br/>Montant ou taux valides ?"}
    A -- "non" --> AE["Erreur : valeur invalide"]
    A -- "oui" --> B{"Existe-t-il déjà des tournées<br/>à partir de cette date ?<br/>(pour le minimum : de cette moto)"}
    B -- "oui" --> BE["Refus : des salaires déjà calculés changeraient"]
    B -- "non" --> C["INSERT : on ajoute une ligne datée"]
    C -- "doublon à cette date" --> CE["Erreur : une valeur existe déjà à cette date"]
    C -- "ok" --> OK(["Succès : l'ancienne valeur est conservée"])
```

C'est ici qu'est appliquée la règle « **les anciens salaires restent corrects** » : on **ajoute** toujours, on n'écrase jamais, et on refuse toute date qui toucherait le passé.

## 7. Le cycle d'un message

Les messages de succès (vert) et d'erreur (rouge) passent par l'adresse de redirection.

```mermaid
flowchart LR
    M["Modèle : renvoie un texte d'erreur<br/>ou null"] --> C["Contrôleur : retour(page, erreur, succès)"]
    C -->|"redirection"| U["/page?err=... ou /page?msg=..."]
    U --> L["layout.php : lit $_GET et affiche<br/>l'encadré, texte passé dans e()"]
```

- `retour()` (dans `helpers.php`) fabrique l'adresse avec `?err=` ou `?msg=`.
- `layout.php` affiche le message dans un encadré, et passe toujours le texte par `e()` pour éviter qu'une adresse piégée n'injecte du code (XSS).

## 8. Où regarder quand quelque chose ne va pas

```mermaid
flowchart TD
    Q{"Quel est le symptôme ?"}
    Q -->|"404, page introuvable"| R["app/config/routes.php"]
    Q -->|"Un chiffre est faux"| MO["app/Models/ : copier la requête dans phpMyAdmin"]
    Q -->|"Affichage cassé ou colonne manquante"| VI["app/views/ : noms de colonnes = alias du SELECT ?"]
    Q -->|"Erreur de connexion à la base"| CO["app/config/config.php : port, mot de passe ; MySQL démarré ?"]
    Q -->|"Une saisie est refusée"| VA["Message affiché : voir la section 5 ou 6"]
    Q -->|"Classe introuvable"| NS["Nom de fichier = nom de classe, même casse, bon namespace"]
```
