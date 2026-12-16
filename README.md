# Outdoor

Plateforme web de location de matériel de **Camping, Bivouac & Caravaning** entre particuliers.

Projet final du module Programmation Web Avancée, ENSA Tétouan, GI2, année 2026/2027.
Encadrant : Pr. AL ACHHAB Mohammed.

## Équipe

| Membre | Rôle |
|---|---|
| Ihssan El Moudni | Cheffe de projet |
| Yassmina El Bakkach | Responsable front-end |
| Afnan Daoud | Responsable back-end |
| Fatimazahrae Hammad | Responsable sécurité et tests |

## Technologies

- Laravel (architecture MVC, Eloquent qui utilise PDO en interne), PHP, MySQL
- Blade (vues), HTML, CSS, JavaScript (AJAX), Leaflet (carte interactive)
- Git et GitHub, Trello (tâches), Slack (communication), Balsamiq (maquettes)

## Prérequis

- PHP (version minimale indiquée dans la documentation de Laravel) via XAMPP
- Composer, Node.js et npm, Git
- Extensions PHP activées dans `php.ini` : `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `zip`

## Installation

```bash
git clone https://github.com/ihssan-elmou/PROJET_FINAL_OUTDOOR.git
cd PROJET_FINAL_OUTDOOR
git checkout develop
composer install
npm install
copy .env.example .env
php artisan key:generate
```

1. Créer une base de données `outdoor` dans phpMyAdmin (interclassement `utf8mb4_unicode_ci`).
2. Vérifier les paramètres de base de données dans `.env` (le fichier `.env` n'est **jamais** envoyé sur GitHub).
3. Mettre `MAIL_MAILER=log` dans `.env` : les emails (dont les codes 2FA) s'écrivent dans `storage/logs/laravel.log`.
4. Lancer :

```bash
php artisan migrate:fresh --seed
php artisan storage:link
npm run dev
php artisan serve
```

L'application est accessible sur `http://127.0.0.1:8000`.

## Comptes de test

**En local** (après `php artisan migrate:fresh --seed`) :

| Rôle | Email | Mot de passe |
|---|---|---|
| Client | client@example.com | password |
| Partenaire | partenaire@example.com | password |
| Admin | admin@example.com | password |

Les codes 2FA se lisent dans `storage/logs/laravel.log`.

**En ligne** (https://outdoor.alwaysdata.net) : les comptes sont `outdoor+client@alwaysdata.net`, `outdoor+partenaire@alwaysdata.net` et `outdoor+admin@alwaysdata.net`. Le mot de passe est communiqué séparément à l'encadrant (il n'est volontairement pas écrit ici, le dépôt est public). Les codes 2FA arrivent dans la boîte `outdoor@alwaysdata.net` (webmail : https://webmail.alwaysdata.com).

## Mise en ligne (alwaysdata)

Site : https://outdoor.alwaysdata.net (PHP 8.3, racine `public/`, base MySQL, accès SSH).

Mise à jour du site (en SSH, dans `~/outdoor-app`) :

```bash
git pull origin develop
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm run build
php artisan optimize:clear
```

Tâche planifiée (panel alwaysdata, Avancé > Tâches planifiées), toutes les minutes :

```bash
cd /home/outdoor/outdoor-app && php artisan schedule:run
```

## Commandes utiles

```bash
php artisan migrate:fresh --seed   # recrée la base avec les données de test
php artisan route:list             # liste des routes
php artisan make:model Nom -m      # modèle + migration
php artisan make:controller NomController --resource
php artisan make:request NomRequest
php artisan make:policy NomPolicy
php artisan test                   # tests
```

## Workflow Git

- `main` : version stable, rendue aux jalons (alpha, bêta, finale).
- `develop` : branche d'intégration. **Ne jamais travailler directement dessus.**
- `feature/nom-de-la-tache` : une branche par tâche Trello.

```bash
git checkout develop
git pull
git checkout -b feature/nom-de-la-tache
# ... travail ...
git add .
git commit -m "feat: description courte"
git push -u origin feature/nom-de-la-tache
```

Puis ouvrir une **pull request vers `develop`**, relue par la cheffe de projet avant la fusion.
Avant de commencer une tâche : `git pull origin develop`.

Préfixes de commit : `feat:` (fonctionnalité), `fix:` (correction), `docs:` (documentation), `refactor:`, `test:`, `chore:`.

Chaque fichier a un seul propriétaire, pour éviter les conflits Git.

Une tâche est **terminée** quand : elle est relue, fusionnée dans `develop`, et `php artisan migrate:fresh --seed` fonctionne chez tout le monde sans erreur.

## Conventions de nommage

| Élément | Convention | Exemple |
|---|---|---|
| Variables, méthodes | camelCase | `$prixJour`, `getAnnoncesParVille()` |
| Classes, modèles, contrôleurs | PascalCase | `Annonce`, `AnnonceController` |
| Constantes | MAJUSCULES | `DUREE_PREMIUM_7J` |
| Tables SQL | minuscules, pluriel, en français | `annonces`, `reservations` |
| Colonnes SQL | snake_case | `date_debut`, `prix_jour` |
| Branches Git | type/nom | `feature/recherche-ville` |

## Décisions de conception

| Sujet | Décision |
|---|---|
| Table des utilisateurs | `utilisateurs` (et non `users`), déclarée dans le modèle `Utilisateur` et dans `config/auth.php` |
| Dates de création | colonnes `created_at` et `updated_at` de Laravel |
| Clés étrangères | noms du dictionnaire de données (`partenaire_id`, `client_id`, `annonce_id`), précisés dans les relations Eloquent |
| Suppression d'annonce | archivage (`archivee`), pas de suppression réelle |
| Langue | tables, colonnes et interface en français |
| 2FA | code à 6 chiffres envoyé par email, haché, valable 10 minutes, 5 essais maximum |
| Réservation | pas de chevauchement (transaction et verrou), demande valable 48 h (`config/outdoor.php`) |
| Emails en développement | `MAIL_MAILER=log` |
| Paiement | simulé via une passerelle interchangeable (version bêta) |
| Services métier | dossier `app/Services/` (`ReservationService`, `AgentService`, ...) |

## Structure du projet

```text
app/
  Enums/               statuts et modes (réservation, annonce, saison)
  Http/Controllers/    contrôleurs
  Models/              modèles Eloquent
  Notifications/       emails
  Policies/            autorisations
  Services/            logique métier (règles de gestion, agent)
config/outdoor.php     constantes du projet
database/
  migrations/          une migration par table
  seeders/             données de test
resources/views/       vues Blade
routes/                routes par domaine (auth, annonces, recherche, reservations)
tests/                 tests PHPUnit
```

## Répartition des tâches (version alpha)

| Membre | Responsabilités |
|---|---|
| Ihssan | Coordination, Trello, réservation (service, contrôleur, tests), notifications, configuration, revue des pull requests, rapport |
| Yassmina | Maquettes, layout Blade, vues, recherche et catalogue, JavaScript |
| Afnan | Migrations, modèles, annonces (CRUD, photos), espace partenaire, données de test |
| Fatimazahrae | Authentification, 2FA, middlewares, tests, hébergement |

## Planning

| Date | Livrable |
|---|---|
| 27 nov. 2026 | Conception et maquette |
| 4 déc. 2026 | Version alpha |
| 11 déc. 2026 | Version bêta (paiement, agent, évaluations, messagerie, réclamations, administration) |
| 16 déc. 2026 | Version finale, rapport et lien d'hébergement |
| 18 déc. 2026 | Présentation |

## Règles

- Ne jamais envoyer sur GitHub : `.env`, mots de passe, clés, photos téléversées.
- Le code est écrit et relu par l'équipe.