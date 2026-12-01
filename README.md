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
- Git et GitHub, Trello (tâches), Slack (communication), Figma et Balsamiq (maquettes)

## Prérequis

- PHP (version minimale indiquée dans la documentation de Laravel) via XAMPP
- Composer, Node.js et npm, Git
- Extensions PHP activées dans `php.ini` : `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `zip`

## Installation

```bash
git clone https://github.com/ihssan-elmoudni/PROJET_FINAL_OUTDOOR.git
cd PROJET_FINAL_OUTDOOR
git checkout develop
composer install
npm install
copy .env.example .env
php artisan key:generate
```

1. Créer une base de données `outdoor` dans phpMyAdmin (interclassement `utf8mb4_unicode_ci`).
2. Vérifier les paramètres de base de données dans `.env` (le fichier `.env` n'est **jamais** envoyé sur GitHub).
3. Lancer :

```bash
php artisan migrate:fresh --seed
php artisan serve
```

L'application est accessible sur `http://127.0.0.1:8000`.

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

Puis ouvrir une **pull request vers `develop`**, relue par un autre membre avant la fusion.
Avant de commencer une tâche : `git pull origin develop`.

Préfixes de commit : `feat:` (fonctionnalité), `fix:` (correction), `docs:` (documentation), `refactor:`, `test:`, `chore:`.

Une tâche est **terminée** quand : elle est relue par un autre membre, fusionnée dans `develop`, et `php artisan migrate:fresh --seed` fonctionne chez tout le monde sans erreur.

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
| Table des utilisateurs | `utilisateurs` (et non `users`), déclarée dans le modèle `Utilisateur` et dans la configuration d'authentification |
| Dates de création | colonnes `created_at` et `updated_at` de Laravel |
| Clés étrangères | noms du dictionnaire de données (`partenaire_id`, `client_id`, `annonce_id`), précisés dans les relations Eloquent |
| Suppression d'annonce | archivage (`archivee`), pas de suppression réelle |
| Langue | tables, colonnes et interface en français |
| 2FA | code à 6 chiffres envoyé par email, haché, valable 10 minutes, 5 essais maximum |
| Emails en développement | `MAIL_MAILER=log` (les emails s'écrivent dans `storage/logs/laravel.log`) |
| Paiement | hors plateforme ; le paiement du premium est simulé |
| Services métier | dossier `app/Services/` (`ReservationService`, `AgentService`, ...) |

## Structure du projet

```text
app/
  Http/Controllers/    contrôleurs
  Models/              modèles Eloquent
  Services/            logique métier (règles de gestion, agent)
database/
  migrations/          une migration par table
  seeders/             données de test
resources/views/       vues Blade
routes/                web.php, api.php
public/                CSS, JS, images
tests/                 tests PHPUnit
```

## Répartition des tâches

| Membre | Responsabilités |
|---|---|
| Ihssan | Coordination, dépôt, Trello, recherche et liste des annonces, espace partenaire, rapport |
| Yassmina | Maquettes, layout Blade, pages, carte Leaflet, JavaScript |
| Afnan | Migrations, seeders, modèles, dépôt d'annonce, réservation, agent |
| Fatimazahrae | Authentification, 2FA, sécurité, tests, hébergement |

## Planning

| Date | Livrable |
|---|---|
| 27 nov. 2026 | Conception et maquette |
| 4 déc. 2026 | Version alpha |
| 11 déc. 2026 | Version bêta |
| 16 déc. 2026 | Version finale, rapport et lien d'hébergement |
| 18 déc. 2026 | Présentation |

## Règles

- Ne jamais envoyer sur GitHub : `.env`, mots de passe, clés, photos téléversées.
- Le contenu de ce dépôt est écrit par l'équipe ; l'IA est réservée au débogage du code (consigne de l'énoncé).