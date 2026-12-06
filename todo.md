# Gestionnaire de matériel & prêts d'équipement

## Convention Git & Routes (à valider ensemble dès le départ)

* **Découpage des routes par module** (pour ne jamais modifier le même fichier en même temps) :
* `app/routes/routes.php` : point d'entrée qui inclut les sous-fichiers (`auth.php`, `equipments.php`, `loans.php`, `dashboard.php`, `profile.php`, `errors.php`).
* **Convention de nommage :** URL en `kebab-case` au pluriel (`/equipments`, `/equipments/@id:[0-9]+`, `/loans/create`, `/profile/password`), contrôleurs en `PascalCase` (`EquipmentController`, `LoanController`), branches Git préfixées (`feat/auth-login`, `feat/equipments-list`, `feat/loans-form`).

* **Composants & Layouts partagés :** Un dossier `app/views/layouts/` et `app/views/components/` (navbar, alertes flash, pagination, cartes) convenu entre vous deux que chacun appelle dans ses propres vues.

---

## Étape 1 : Socle commun, Base de données & Conventions

* **Personne A**
* [ ] Initialiser le projet Flight PHP (Composer, arborescence `app/controllers`, `app/services`, `app/views`, `app/routes/`, `public/`)
* [ ] Configurer la connexion PDO (mode exception, requêtes préparées) avec identifiants hors dépôt Git (`.env` ou `config.local.php` ignoré dans `.gitignore`)
* [ ] Créer le script SQL complet (`users`, `equipments`, `loans`, `audit_logs`) avec clés étrangères, index et colonne `archived_at` pour la suppression logique
* [ ] Créer le fichier `app/routes/equipments.php` et `app/routes/loans.php` et les enregistrer dans `routes.php`

* **Personne B**
* [ ] Mettre en place la session PHP sécurisée (`HttpOnly`, `SameSite`, régénération d'ID à la connexion) et le helper de messages flash (`setFlash` / `getFlash`)
* [ ] Créer les helpers de contrôle d'accès (`requireAuth()`, `requireRole('admin')`, `requireOwnerOrAdmin()`)
* [ ] Mettre en place la structure des layouts et composants partagés (`app/views/layouts/main.php`, `components/flash.php`, `components/pagination.php`) convenus ensemble
* [ ] Créer les fichiers `app/routes/auth.php`, `app/routes/profile.php` et `app/routes/errors.php` et les enregistrer dans `routes.php`

---

## Étape 2 : Besoin 1 — Authentification (sans réinitialisation par e-mail)

* **Personne B**
* [ ] Créer les routes (`GET/POST /register`, `GET/POST /login`, `POST /logout`) dans `app/routes/auth.php`
* [ ] Développer les pages d'inscription et de connexion en utilisant le layout commun
* [ ] Hacher les mots de passe avec `password_hash(..., PASSWORD_DEFAULT)` et vérifier avec `password_verify()`
* [ ] Limiter les tentatives de connexion échouées (blocage temporaire ou délai après $N$ essais)

* [ ] Afficher un message d'erreur générique (« Identifiants incorrects ») sans révéler si l'adresse e-mail existe

* [ ] Configurer l'expiration de session / durée de validité de connexion

---

## Étape 3 : Besoin 2 — Autorisation

* **Personne B**
* [ ] Appliquer `requireAuth()` et `requireRole('admin')` sur les routes d'authentification, de profil et d'administration

* [ ] Bloquer toute confiance envers le client (ne jamais lire le rôle depuis un champ caché ou un cookie modifiable)

* **Personne A**
* [ ] Appliquer `requireAuth()` / `requireRole('admin')` sur toutes les routes de gestion du matériel et de validation des prêts (`app/routes/equipments.php`, `app/routes/loans.php`)

* [ ] Vérifier la **propriété des données** côté serveur (un membre ne peut consulter le détail ou annuler que *ses* propres demandes de prêt)

---

## Étape 4 : Besoin 3 — Navigation

* **Personne B**
* [ ] Intégrer le menu de navigation dynamique dans le layout partagé (liens affichés selon le rôle : `member` vs `admin`)

* [ ] Créer la page d'accueil (`/`) et la page **404** personnalisée (`Flight::map('notFound', ...)` dans `app/routes/errors.php`)

* **Personne A**
* [ ] Ajouter un fil d'Ariane et des liens de retour explicites sur les pages catalogue, détail matériel et prêts

* [ ] Vérifier que l'état des pages (filtres, page courante) est conservé via les paramètres d'URL lors d'un rafraîchissement

---

## Étape 5 : Besoin 4 — Liste (Catalogue matériel & Liste des prêts)

* **Personne A**
* [ ] Créer la route (`GET /equipments`) et la page de liste du matériel (tableau ou cartes) avec **pagination SQL** (`LIMIT` / `OFFSET`)

* [ ] Implémenter la **recherche**, les **filtres** (catégorie, disponibilité) et le **tri** côté serveur sur l'ensemble des données (pas seulement la page affichée)

* [ ] Préserver les paramètres de filtre/recherche dans les liens de retour depuis une fiche détail

* [ ] Afficher un état « liste vide » clair lorsqu'aucun équipement ne correspond

* **Personne B**
* [ ] Créer la route (`GET /loans`) et la page « Mes prêts » (et vue globale des prêts pour l'admin) avec pagination, filtres par statut (`en attente`, `en cours`, `en retard`, `rendu`) et état vide

---

## Étape 6 : Besoin 5 — Détail (Fiche équipement & Fiche prêt)

* **Personne A**
* [ ] Créer la route (`GET /equipments/@id:[0-9]+`) et la page détail d'un équipement (caractéristiques, stock disponible, historique des prêts liés)

* [ ] Charger l'historique des prêts en une seule requête/jointure pour éviter le problème $N+1$

* [ ] Gérer les IDs inexistants ou archivés (renvoi vers la page 404 ou message clair sans erreur SQL)

* [ ] Masquer les actions réservées à l'admin (édition, archivage) pour un simple membre et garder l'URL partageable

* **Personne B**
* [ ] Créer la route (`GET /loans/@id:[0-9]+`) et la page détail d'un prêt (matériel lié, dates, statut, historique des actions, bouton d'annulation ou de validation selon le rôle et la propriété)

---

## Étape 7 : Besoin 6 — Formulaire (Matériel & Demandes de prêt)

* **Personne A**
* [ ] Créer les routes et pages de formulaire pour **ajouter / modifier un équipement** (admin) et **demander un prêt** (membre)

* [ ] Implémenter la **validation serveur complète** (champs obligatoires, dates cohérentes, vérification du stock disponible)

* [ ] Réafficher les valeurs saisies et des messages d'erreur précis par champ en cas d'échec de validation

* [ ] Protéger contre la double soumission (pattern PRG *Post/Redirect/Get* + jeton unique ou verrouillage du bouton à l'envoi)

* **Personne B**
* [ ] Mettre à disposition un composant/helper de **jeton CSRF** utilisable dans tous les formulaires de l'application (matériel, prêts, profil, suppression)
* [ ] Intégrer la validation CSRF et la conservation des saisies sur les formulaires d'authentification et de profil

---

## Étape 8 : Besoin 7 — Suppression (Archivage & Corbeille)

* **Personne A**
* [ ] Créer les routes d'archivage/restauration du matériel (`POST /equipments/@id/archive`, `POST /equipments/@id/restore`) dans `app/routes/equipments.php`

* [ ] Utiliser la **suppression logique** (`archived_at`) pour préserver l'intégrité des prêts historiques sans créer d'orphelins

* [ ] Ajouter une fenêtre/modale de confirmation avant archivage et journaliser l'action dans `audit_logs`

* [ ] Empêcher l'archivage d'un équipement actuellement emprunté (ou gérer la règle métier proprement)

* **Personne B**
* [ ] Créer la route et l'action d'annulation/suppression logique d'une demande de prêt (`POST /loans/@id/cancel`) avec confirmation, vérification des droits/propriété et trace dans `audit_logs`

---

## Étape 9 : Besoin 8 — Tableau de bord

* **Personne A**
* [ ] Créer la route (`GET /dashboard`) dans `app/routes/dashboard.php` et construire la page tableau de bord
* [ ] Calculer les indicateurs clés via des requêtes SQL agrégées (équipements disponibles, prêts actifs, prêts en retard, demandes en attente)

* [ ] Ajouter un filtre par **période** et afficher la date/période de référence sur chaque chiffre

* [ ] Vérifier que les totaux affichés correspondent exactement aux résultats des listes filtrées

* [ ] Intégrer les alertes de retards et des raccourcis vers les actions rapides (ajouter matériel, valider prêts)

---

## Étape 10 : Besoin 9 — Profil et paramètres (Changement de mot de passe sécurisé)

* **Personne B**
* [ ] Créer les routes (`GET /profile`, `POST /profile/info`, `POST /profile/password`) dans `app/routes/profile.php` et développer la page Profil
* [ ] Permettre la mise à jour des informations personnelles et préférences (langue, notifications) avec sauvegarde en base de données (persistées après déconnexion)

* [ ] Implémenter le **changement de mot de passe** : exiger obligatoirement la saisie de l'**ancien mot de passe**, le vérifier via `password_verify()`, valider le nouveau mot de passe + confirmation, puis enregistrer le nouveau hash

* [ ] Bloquer toute tentative de modification du champ `role` depuis les requêtes du profil

---

## Étape 11 : Besoin 10 — Retour utilisateur & Recette finale

* **Personne A & Personne B (sur leurs pages respectives + composants partagés)**
* [ ] Vérifier que chaque action (création, modification, prêt, validation, archivage, changement de mot de passe) déclenche un **message flash clair** (succès ou erreur) avec icône + texte (pas uniquement une couleur)

* [ ] Ajouter un indicateur visuel de chargement lors de la soumission des formulaires

* [ ] Masquer toute erreur technique/SQL brute en production et afficher un message utilisateur propre

* [ ] Tester la fusion Git entre vos branches (`routes/` séparées, vues/contrôleurs dédiés) et valider les 10 besoins de bout en bout
