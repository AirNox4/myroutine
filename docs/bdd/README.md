# Base de données du site MyRoutine

Le site Symfony (`web/`) utilise **MySQL 8.4**, base `myroutine`.
Ce dossier décrit cette base selon la méthode Merise : MCD, MLD, puis le modèle physique réellement créé par Doctrine.

| Fichier | Contenu |
|---|---|
| `mcd.drawio` | MCD modifiable (extension VS Code « Draw.io Integration ») |
| `mcd.svg` | Le même MCD en image, lisible partout |
| `README.md` | Règles de gestion, dictionnaire de données, MLD et MPD |

![MCD](mcd.svg)

## Règles de gestion

- **RG1** : un inscrit choisit un et un seul appareil de test. Un appareil peut être choisi par aucun ou plusieurs inscrits.
- **RG2** : un inscrit peut indiquer au plus un profil (facultatif). Un profil peut décrire aucun ou plusieurs inscrits.
- **RG3** : l'e-mail d'un inscrit est unique, sans tenir compte des majuscules. Le prénom, l'e-mail et l'appareil sont obligatoires.
- **RG4** : l'e-mail d'un administrateur est unique. Le mot de passe est stocké haché, jamais en clair.
- **RG5** : un administrateur peut inviter aucun ou plusieurs inscrits. Un inscrit est invité au plus une fois, par un seul administrateur. L'invitation peut être annulée.
- **RG6** : si le compte d'un administrateur est supprimé, ses inscrits restent invités (date_invitation conservée), sans administrateur associé.
- **RG7** : la consultation, l'export et la suppression d'inscrits par un administrateur ne sont pas historisés.

`date_invitation` est une propriété d'INSCRIT et non de l'association INVITER : d'après RG6, elle existe même quand l'inscrit n'est plus relié à un administrateur.

## Dictionnaire de données

| Code | Signification | Type | Taille | Contraintes | Entité |
|---|---|---|---|---|---|
| id_inscrit | Numéro de l'inscrit, ordre d'inscription | N | | Identifiant, auto-incrémenté | INSCRIT |
| prenom | Prénom saisi dans le formulaire | A | 50 | Obligatoire | INSCRIT |
| email | Adresse e-mail, enregistrée en minuscules | A | 180 | Obligatoire, unique | INSCRIT |
| attentes | Ce que l'inscrit attend de l'app | A | 500 | Facultatif | INSCRIT |
| date_inscription | Date et heure de l'inscription | D | | Obligatoire | INSCRIT |
| date_invitation | Date et heure à laquelle l'inscrit a été invité à la bêta | D | | Facultatif (vide = à inviter) | INSCRIT |
| code_appareil | Code de l'appareil de test | A | 10 | Identifiant : `android`, `ios`, `web` | APPAREIL |
| libelle_appareil | Nom affiché de l'appareil | A | 30 | Obligatoire | APPAREIL |
| code_profil | Code du profil | A | 10 | Identifiant : `lyceen`, `etudiant`, `actif`, `autre` | PROFIL |
| libelle_profil | Nom affiché du profil | A | 30 | Obligatoire | PROFIL |
| id_admin | Numéro de l'administrateur | N | | Identifiant, auto-incrémenté | ADMINISTRATEUR |
| email_admin | Adresse e-mail de connexion | A | 180 | Obligatoire, unique | ADMINISTRATEUR |
| mot_de_passe | Mot de passe haché (bcrypt) | A | 255 | Obligatoire | ADMINISTRATEUR |
| date_creation | Date de création du compte | D | | Obligatoire | ADMINISTRATEUR |

Types : N = numérique, A = alphanumérique, D = date et heure.

## MLD (modèle logique)

Clé primaire soulignée, clé étrangère précédée de `#`.

- **INSCRIT** (<u>id_inscrit</u>, prenom, email, attentes, date_inscription, date_invitation, #code_appareil, #code_profil, #id_admin)
- **APPAREIL** (<u>code_appareil</u>, libelle_appareil)
- **PROFIL** (<u>code_profil</u>, libelle_profil)
- **ADMINISTRATEUR** (<u>id_admin</u>, email_admin, mot_de_passe, date_creation)

Passage du MCD au MLD :

- CHOISIR (1,1 côté INSCRIT) devient la clé étrangère `#code_appareil`, obligatoire (NOT NULL).
- DÉCRIRE (0,1 côté INSCRIT) devient la clé étrangère `#code_profil`, qui peut être NULL.
- INVITER (0,1 côté INSCRIT) devient la clé étrangère `#id_admin`, qui peut être NULL. Elle passe à NULL quand l'administrateur est supprimé (RG6).

## MPD (tables créées dans MySQL)

APPAREIL et PROFIL ont des valeurs fixes, définies dans le code (`web/src/Enum/Platform.php` et `web/src/Enum/Profile.php`).
Doctrine ne crée donc pas de table pour elles : `platform` et `profile` sont des colonnes de `early_access_signup` qui stockent le code, et le libellé vient de l'enum PHP.
Si un jour les appareils ou profils doivent être modifiables depuis l'admin, il faudra en faire de vraies tables, comme dans le MLD.

```mermaid
erDiagram
    early_access_signup {
        INT id PK "AUTO_INCREMENT"
        VARCHAR_50 first_name "NOT NULL"
        VARCHAR_180 email UK "NOT NULL"
        VARCHAR_255 platform "NOT NULL : android, ios, web"
        VARCHAR_255 profile "NULL : lyceen, etudiant, actif, autre"
        LONGTEXT motivation "NULL"
        DATETIME created_at "NOT NULL"
        DATETIME invited_at "NULL"
        INT invited_by_id FK "NULL, ON DELETE SET NULL"
    }
    admin ||--o{ early_access_signup : "invite"
    admin {
        INT id PK "AUTO_INCREMENT"
        VARCHAR_180 email UK "NOT NULL"
        JSON roles "NOT NULL"
        VARCHAR_255 password "NOT NULL, haché"
        DATETIME created_at "NOT NULL"
    }
```

| MCD / MLD | Table et colonne MySQL |
|---|---|
| INSCRIT | `early_access_signup` |
| id_inscrit, prenom, email, attentes, date_inscription, date_invitation | `id`, `first_name`, `email`, `motivation`, `created_at`, `invited_at` |
| #code_appareil | `platform` |
| #code_profil | `profile` |
| #id_admin | `invited_by_id` (clé étrangère vers `admin.id`) |
| ADMINISTRATEUR | `admin` |
| id_admin, email_admin, mot_de_passe, date_creation | `id`, `email`, `password`, `created_at` (+ `roles`, géré par Symfony) |

Les tables `messenger_messages` et `doctrine_migration_versions` sont techniques (file de messages et suivi des migrations de Symfony). Elles ne font pas partie du modèle métier.

## Faire évoluer la base

1. Modifier l'entité dans `web/src/Entity/`.
2. Générer la migration : `php bin/console make:migration`.
3. L'appliquer : `php bin/console doctrine:migrations:migrate`.
4. Mettre à jour ce MCD.
