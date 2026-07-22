# Afric'Éduc Access - Backend API (Laravel 11)

Système de gestion des accès numériques et de badges QR Code sécurisés pour les établissements d'enseignement Afric'Éduc.

## Architecture & Choix techniques

- **Framework** : Laravel 11 (API REST pure sans Blade/Breeze).
- **Base de données** : MySQL 8.x.
- **Authentification** : Laravel Sanctum (Tokens Bearer).
- **Sécurité QR Code** : Les QR Codes ne contiennent pas d'identifiant séquentiel en clair. Ils transportent un **token signé HMAC-SHA256** calculé à l'aide d'une clé secrète serveur (`QR_SIGNING_KEY`). Toute vérification réévalue la signature côté serveur avant de consulter la base de données.
- **Contrôle d'accès** : Validation combinée et hiérarchisée :
  1. Signature QR invalide $\rightarrow$ `invalid`
  2. `badge_uid` introuvable $\rightarrow$ `unknown`
  3. Compte utilisateur inactif (`is_active === false`) $\rightarrow$ `user_disabled`
  4. Badge désactivé (`status === disabled`) $\rightarrow$ `badge_disabled`
  5. Badge expiré (`status === expired` ou date dépassée) $\rightarrow$ `expired`
  6. Accès valide $\rightarrow$ `valid`
- **Traçabilité** : Journalisation intégrale de tous les scans et tentatives dans `access_logs` (`valid`, `invalid`, `expired`, `badge_disabled`, `user_disabled`, `unknown`).
- **Structure du code** : Controllers fins $\rightarrow$ Services métiers (`AuthService`, `UserService`, `BadgeService`, `AccessControlService`) $\rightarrow$ Form Requests $\rightarrow$ API Resources $\rightarrow$ Policies & Middlewares.

---

## Installation et configuration locale

```bash
cd africeduc/backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan test
```

---

## Comptes de démonstration (Seeders)

| Nom | Email | Mot de passe | Rôle | Statut Compte | État du Badge |
| --- | --- | --- | --- | --- | --- |
| Administrateur | `admin@africeduc.org` | `Password123!` | `admin` | Actif | Aucun |
| Koffi Mensah | `student1@africeduc.org` | `Password123!` | `user` | Actif | **Actif** (`11111111-1111-4111-8111-111111111111`) |
| Amina Diallo | `student2@africeduc.org` | `Password123!` | `user` | Actif | **Désactivé** (`22222222-2222-4222-8222-222222222222`) |
| Jean Nkoua | `student3@africeduc.org` | `Password123!` | `user` | Actif | **Expiré** (`33333333-3333-4333-8333-333333333333`) |
| Marc Mve | `student4@africeduc.org` | `Password123!` | `user` | **Inactif** | **Actif** (`44444444-4444-4444-8444-444444444444`) |

---

## Postman Collection

Le fichier [AfricEduc_Access_Postman_Collection.json](file:///home/essimbi/.gemini/antigravity/scratch/africeduc/backend/AfricEduc_Access_Postman_Collection.json) permet d'importer directement toutes les requêtes de test dans Postman, y compris les requêtes séparées pour `badge_disabled`, `user_disabled`, `expired`, `unknown` et `invalid`.
