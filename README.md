# Flight PHP Skeleton App

## Installation et lancement du projet UEMS

Effectuez les commandes suivantes depuis la racine du projet.

### Prérequis

- PHP avec les extensions PDO et PDO SQLite activées
- Composer

### Installer les dépendances

```powershell
composer install
```

### Initialiser la base SQLite

Exécutez les deux scripts dans cet ordre. Ils utilisent la base `database/data.sqlite`; cette étape est à effectuer une seule fois sur une base vierge:

```powershell
    sqlite3 database/data.sqlite
```

- Puis coller le contenu du fichier: `schema.sql` puis `seed.sql`

### Démarrer l’application

```powershell
php -S localhost:8000 -t public
```

Ouvrez ensuite [http://localhost:8000](http://localhost:8000).

## Comptes de démonstration

Ces comptes sont destinés au développement et aux démonstrations locales. Le mot de passe est `password123` pour chacun d'eux.

| Rôle | Adresse e-mail |
|---|---|
| Administrateur | `admin@universite.mg` |
| Responsable matériel | `hery@universite.mg` |
| Enseignant | `miora@universite.mg` |
| Étudiant | `aina@universite.mg` |
| Étudiant | `faly@universite.mg` |

Ne réutilisez pas ces identifiants en production.
