# Afric'Éduc Access - Backend API (Laravel 11)

Système de gestion des accès numériques et de badges QR Code sécurisés pour les établissements d'enseignement Afric'Éduc.

## Architecture & Choix techniques

- **Framework** : Laravel 11 (API REST pure sans Blade/Breeze).
- **Base de données** : MySQL 8.x.
- **Authentification** : Laravel Sanctum (Tokens Bearer).
- **Sécurité QR Code** : Les QR Codes ne contiennent pas d'identifiant séquentiel en clair. Ils transportent un **token signé HMAC-SHA256** calculé à l'aide d'une clé secrète serveur (`QR_SIGNING_KEY`). Toute vérification réévalue la signature côté serveur avant de consulter la base de données.
- **Contrôle d'accès** : Validation combinée de l'état actif du compte utilisateur (`is_active`) ET de l'état du badge (`status` = `active`, `expires_at` valide).
- **Traçabilité** : Journalisation intégrale de tous les scans et tentatives dans `access_logs` (`valid`, `invalid`, `expired`, `disabled`, `unknown`).
- **Structure du code** : Controllers fins $\rightarrow$ Services métiers (`AuthService`, `UserService`, `BadgeService`, `AccessControlService`) $\rightarrow$ Form Requests $\rightarrow$ API Resources $\rightarrow$ Policies & Middlewares.

---

## Installation et configuration locale

### 1. Prérequis
- PHP 8.2+ (avec extensions `pdo_mysql`, `mbstring`, `openssl`, `json`)
- Composer 2.x
- SGBD MySQL / MariaDB sur le port 3306

### 2. Étapes d'installation

```bash
# Se placer dans le dossier backend
cd africeduc/backend

# Installer les dépendances composer
composer install

# Copier le fichier .env d'exemple et générer la clé applicative
cp .env.example .env
php artisan key:generate

# Configurer la base de données MySQL dans .env
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=africeduc_access
# DB_USERNAME=deranot
# DB_PASSWORD=toto
# QR_SIGNING_KEY=VotreCleSecreteSignee2026

# Créer la base de données et lancer les migrations & seeders
php artisan migrate:fresh --seed

# Lancer les tests automatisés
php artisan test
```

---

## Comptes de démonstration (Seeders)

Les comptes suivants sont créés automatiquement lors du `php artisan db:seed` :

| Nom | Email | Mot de passe | Rôle | Statut Compte | État du Badge |
| --- | --- | --- | --- | --- | --- |
| Administrateur | `admin@africeduc.org` | `Password123!` | `admin` | Actif | Aucun |
| Koffi Mensah | `student1@africeduc.org` | `Password123!` | `user` | Actif | **Actif** (`11111111-1111-4111-8111-111111111111`) |
| Amina Diallo | `student2@africeduc.org` | `Password123!` | `user` | Actif | **Désactivé** (`22222222-2222-4222-8222-222222222222`) |
| Jean Nkoua | `student3@africeduc.org` | `Password123!` | `user` | Actif | **Expiré** (`33333333-3333-4333-8333-333333333333`) |

---

## Documentation des Endpoints API

### Authentification

| Méthode | Endpoint | Auth | Rôle | Description |
| --- | --- | --- | --- | --- |
| `POST` | `/api/auth/login` | Non | Public | Connexion avec `email` & `password`. Retourne un Token Sanctum Bearer. |
| `POST` | `/api/auth/logout` | Oui | Tous | Invalide le token Sanctum de la session courante. |
| `GET` | `/api/auth/me` | Oui | Tous | Informations de l'utilisateur connecté avec son badge. |

### Gestion des Utilisateurs

| Méthode | Endpoint | Auth | Rôle | Description |
| --- | --- | --- | --- | --- |
| `GET` | `/api/users` | Oui | Admin | Liste paginée des utilisateurs du système. |
| `POST` | `/api/users` | Oui | Admin | Création d'un nouvel utilisateur (`name`, `email`, `password`, `role`, `is_active`). |
| `PATCH` | `/api/users/{user}/activate` | Oui | Admin | Active le compte d'un utilisateur. |
| `PATCH` | `/api/users/{user}/deactivate` | Oui | Admin | Désactive le compte d'un utilisateur. |
| `GET` | `/api/users/me/profile` | Oui | Tous | Profil de l'utilisateur actuellement connecté. |

### Badges Numériques

| Méthode | Endpoint | Auth | Rôle | Description |
| --- | --- | --- | --- | --- |
| `POST` | `/api/badges` | Oui | Admin | Génération d'un nouveau badge unique pour un `user_id`. |
| `GET` | `/api/badges/{badge}` | Oui | Admin / Propriétaire | Consultation des détails d'un badge et de son QR Code signé. |
| `PATCH` | `/api/badges/{badge}/disable` | Oui | Admin | Désactivation administrative d'un badge. |
| `GET` | `/api/users/me/badge` | Oui | Tous | Récupère le badge et le token QR signé de l'utilisateur connecté. |

### Contrôle d'Accès

| Méthode | Endpoint | Auth | Rôle | Description |
| --- | --- | --- | --- | --- |
| `POST` | `/api/access/verify` | Oui | Tous (Contrôleur) | Vérifie un token QR scanné (`token`) ou un `badge_uid` saisi manuellement. Retourne le résultat (`valid`, `invalid`, `expired`, `disabled`, `unknown`) et enregistre systématiquement un log. |

### Journalisation & Audit (`access_logs`)

| Méthode | Endpoint | Auth | Rôle | Description |
| --- | --- | --- | --- | --- |
| `GET` | `/api/access-logs` | Oui | Admin | Historique global des accès paginé avec filtres par `date` et `result`. |
| `GET` | `/api/access-logs/me` | Oui | Tous | Historique personnel des passages de l'utilisateur connecté. |

---

## Modèle de Sécurité du QR Code

1. **Génération** : Lorsque l'API délivre un badge, `BadgeService` produit un token encodé en base64 de la structure JSON `{"uid": "UUID_V4", "sig": "HMAC_SHA256_HASH"}`.
2. **Signature** : La signature HMAC-SHA256 est calculée sur le payload avec `QR_SIGNING_KEY`.
3. **Vérification** : Lors du POST sur `/api/access/verify`, le serveur ré-exécute le calcul HMAC et compare en temps constant (`hash_equals`). Si la signature ne correspond pas, le scan échoue immédiatement avec le statut `invalid` et enregistre le log.
