# Module Administration UNITEX

Module API d'administration pour Laravel. Cette archive est un module à intégrer dans un projet existant, pas un projet Laravel autonome.

## Architecture

- `Models` : modèles du module et modèles spécialisés Spatie.
- `Controllers` : endpoints HTTP.
- `Services` : opérations métier.
- `Requests` : validation des entrées.
- `Policies` : autorisations.
- `Routes/api.php` : routes API.
- `Providers` : enregistrement du module.

## Dépendances

- Laravel avec API et Sanctum configurés.
- `spatie/laravel-permission` installé et configuré.
- Tables Spatie `roles`, `permissions`, `model_has_roles`, `role_has_permissions` déjà migrées.

## Installation

1. Copier le dossier `Administration` dans `app/Modules/`.
2. Ajouter le provider dans `bootstrap/providers.php` (Laravel 11/12) :

   `App\Modules\Administration\Providers\AdministrationServiceProvider::class,`

   Pour les versions Laravel utilisant `config/app.php`, l'ajouter à `providers`.

3. Vérifier que le modèle User utilise le trait Spatie :

   ```php
   use Spatie\Permission\Traits\HasRoles;

   class User extends Authenticatable
   {
       use HasRoles;
   }
   ```

   Ne pas remplacer le modèle User existant. Ajouter seulement le trait si absent.

4. Ajouter dans `.env` :

   ```env
   ADMINISTRATION_GUARD=web
   ADMINISTRATION_SUPER_ADMIN_ID=1
   ```

   Remplacer `1` par l'identifiant réel du compte Super Admin. Ne pas utiliser cette valeur avant d'avoir vérifié le compte.

5. Exécuter :

   ```bash
   php artisan migrate
   php artisan db:seed --class="App\\Modules\\Administration\\Database\\Seeders\\AdministrationPermissionSeeder"
   php artisan optimize:clear
   ```

6. Affecter les permissions nécessaires aux groupes depuis Tinker ou un seeder de rôles.

## Routes

L'authentification est séparée du module Administration et exposée sous `/api/v1/auth`. La connexion, la demande et la validation de réinitialisation sont limitées à cinq tentatives par minute. Les liens de récupération pointent vers les pages statiques `password-forgot.html` et `password-reset.html`; configurer `APP_URL` et le transport `MAIL_*` pour l'environnement.

- `POST /api/v1/auth/login` (e-mail et mot de passe; renvoie un jeton Sanctum valable 8 heures)
- `POST /api/v1/auth/logout` (révoque le jeton Bearer courant; exige `auth:sanctum` et un compte actif)
- `GET /api/v1/auth/me` (profil du compte authentifié; exige `auth:sanctum` et un compte actif)
- `POST /api/v1/auth/password/forgot` (demande un lien de réinitialisation sans révéler si l'e-mail existe)
- `POST /api/v1/auth/password/reset` (réinitialise le mot de passe et révoque tous les jetons du compte)

Les routes de gestion restent sous `/api/v1/interne/administration` et exigent `auth:sanctum`, un compte actif et les permissions correspondantes.

- `GET /users` (filtres `search`, `is_active`, `per_page`, `page`)
- `POST /users`
- `PUT /users/{user}`
- `DELETE /users/{user}`
- `GET /groups`
- `POST /groups`
- `PUT /groups/{group}`
- `DELETE /groups/{group}`
- `PUT /groups/{group}/permissions`
- `GET /permissions`
- `GET /settings`
- `PUT /settings`

## Tester l'API

Ouvrir `/administration-api-test.html` sur le serveur de développement et se connecter avec un compte actif. La console s'authentifie via le module Auth, puis permet de parcourir les utilisateurs, groupes, permissions et paramètres du module Administration. Le lien « Mot de passe oublié ? » mène au formulaire de récupération. Les requêtes et erreurs de validation sont affichées dans la page, avec la dernière réponse JSON détaillée.

Le jeton expire après 8 heures, reste en mémoire dans la page et n'est envoyé qu'à l'API d'administration de la même origine. La console n'ajoute aucune permission et les opérations restent soumises aux policies du module.

Exécuter les essais automatisés avec `php artisan test --filter=AdministrationApiTest` et `php artisan test --filter=AuthApiTest`.

## Contrat du modèle User

Le module utilise le modèle défini par `auth.providers.users.model`. Il suppose que la table `users` possède `name`, `email`, `password`. Le champ `is_active` est ajouté par la migration du module et vaut `true` par défaut, y compris pour les comptes déjà présents. Le champ `phone` reste facultatif.

Le trait `HasRoles` est nécessaire pour les méthodes `roles()`, `syncRoles()` et `can()`.

## Règles importantes

- Un utilisateur reçoit un seul groupe via `syncRoles()`.
- Les permissions sont attachées aux groupes, pas directement aux utilisateurs.
- Les permissions sont déclarées par les modules et synchronisées par seeder.
- Le compte Super Admin est identifié par `ADMINISTRATION_SUPER_ADMIN_ID`.
- Le groupe `super-admin` est protégé contre la modification et la suppression via ces endpoints.
- La désactivation d'un utilisateur révoque tous ses jetons Sanctum. Le middleware refuse aussi les requêtes authentifiées de comptes inactifs, notamment celles utilisant une session.
- La réactivation ne restaure pas les jetons supprimés : il faut en émettre de nouveaux.

## À vérifier avant production

Cette première livraison est un socle fonctionnel à intégrer et tester dans le projet réel. Vérifier notamment :
- le namespace du contrôleur de base `App\Http\Controllers\Controller`;
- le nom de table et les champs de la table `users`;
- le guard réellement utilisé par Sanctum et Spatie;
- la version Laravel / PHP / Spatie;
- le format des paramètres et réponses attendu par le frontend;
- configurer le transport e-mail et `APP_URL` dans chaque environnement pour la récupération de mot de passe;
- si le projet hôte a son propre flux de connexion, celui-ci doit refuser les utilisateurs dont `is_active` vaut `false`;
- les protections et validations spécifiques au métier.

L'audit complet, la gestion avancée des sessions et l'historique des modifications restent à ajouter selon les besoins du projet hôte.
