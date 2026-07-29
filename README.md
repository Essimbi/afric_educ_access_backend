# Backend API — Afric'Éduc Access

API REST sécurisée construite avec Laravel 11 pour la gestion des utilisateurs, l'émission de badges QR signés cryptographiquement, le contrôle d'accès en temps réel et l'historique d'audit des passages.

---

## 📌 Présentation

**Afric'Éduc Access** est une plateforme centralisée de contrôle d'accès dédiée aux établissements scolaires et universitaires. Elle permet la création d'utilisateurs (élèves et administrateurs), la génération de badges numériques munis d'un QR code infalsifiable (signature HMAC-SHA256), ainsi que la vérification et le suivi temps réel des entrées/sorties via les points de contrôle.

---

## 🛠️ Prérequis

- **PHP** : `>= 8.2` (avec extensions `pdo_mysql`, `mbstring`, `openssl`, `bcmath`)
- **Composer** : `>= 2.5`
- **MySQL / MariaDB** : `>= 8.0` / `>= 10.4`
- **Laravel** : `11.x`

---

## 🚀 Installation & Démarrage

1. **Cloner le dépôt et entrer dans le dossier backend** :
   ```bash
   cd africeduc/backend
   ```

2. **Installer les dépendances PHP** :
   ```bash
   composer install
   ```

3. **Configurer l'environnement** :
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configurer la base de données dans `.env`** :
   Mettre à jour les variables `DB_DATABASE`, `DB_USERNAME`, et `DB_PASSWORD`.

5. **Exécuter les migrations et charger les jeux de données (seeders)** :
   ```bash
   php artisan migrate --seed
   ```

6. **Lancer le serveur de développement** :
   ```bash
   php artisan serve
   ```
   L'API sera accessible sur `http://127.0.0.1:8000/api`.

---

## 🔑 Variables d'environnement (`.env.example`)

| Variable | Signification | Valeur par défaut / Exemple |
|---|---|---|
| `APP_NAME` | Nom de l'application | `"Afric'Éduc Access"` |
| `APP_ENV` | Environnement d'exécution | `local` |
| `APP_KEY` | Clé d'chiffrement principale de Laravel | Générée via `php artisan key:generate` |
| `APP_DEBUG` | Mode de débogage | `true` |
| `APP_URL` | URL racine du serveur API | `http://localhost:8000` |
| `DB_CONNECTION` | Connecteur de base de données | `mysql` |
| `DB_HOST` | Hôte du serveur MySQL | `127.0.0.1` |
| `DB_PORT` | Port MySQL | `3306` |
| `DB_DATABASE` | Nom de la base de données | `africeduc_access` |
| `DB_USERNAME` | Utilisateur MySQL | `your_database_user` |
| `DB_PASSWORD` | Mot de passe MySQL | `your_database_password` |
| `QR_SIGNING_KEY` | **Clé secrète HMAC-SHA256 pour signer les QR codes** | `your_secure_qr_signing_key_here` |
| `BADGE_DEFAULT_VALIDITY_DAYS` | Durée de validité (jours) lors d'un renouvellement | `365` |
| `SANCTUM_STATEFUL_DOMAINS` | Domaines autorisés pour authentification stateful | `localhost:4200,127.0.0.1:4200` |

---

## 👥 Comptes de Démonstration (Seeder)

Tous les comptes de démonstration générés par `php artisan db:seed` partagent le mot de passe : **`Password123!`**

| Email | Mot de passe | Rôle | État Compte | État Badge | Scénario de test couvert |
|---|---|---|---|---|---|
| `admin@africeduc.org` | `Password123!` | `admin` | ✅ Actif | — | Administrateur système |
| `student1@africeduc.org` | `Password123!` | `user` | ✅ Actif | ✅ Actif (expire dans 1 an) | **Accès Autorisé (`valid`)** |
| `student2@africeduc.org` | `Password123!` | `user` | ✅ Actif | ⛔ Désactivé (`disabled`) | **Badge Désactivé (`badge_disabled`)** |
| `student3@africeduc.org` | `Password123!` | `user` | ✅ Actif | ⏰ Expiré (`expired`) | **Badge Expiré (`expired`)** |
| `student4@africeduc.org` | `Password123!` | `user` | ❌ Inactif | ✅ Actif | **Compte Désactivé (`user_disabled`)** |

---

## 🛣️ Liste complète des Endpoints API (`routes/api.php`)

Tous les endpoints nécessitant une authentification s'attendent à un en-tête `Authorization: Bearer <token_sanctum>`.

### 1. Authentification Publique
| Méthode | Endpoint | Rôle requis | Rate Limit | Description |
|---|---|---|---|---|
| `POST` | `/api/auth/login` | Public | `6 req/min` | Connexion utilisateur (retourne token Sanctum + profil) |

### 2. Espace Utilisateur & Profil (Authentifié)
| Méthode | Endpoint | Rôle requis | Rate Limit | Description |
|---|---|---|---|---|
| `POST` | `/api/auth/logout` | Authentifié | `60 req/min` | Déconnexion (révocation du token Sanctum actuel) |
| `GET` | `/api/auth/me` | Authentifié | `60 req/min` | Récupère l'utilisateur connecté |
| `GET` | `/api/users/me/profile` | Authentifié | `60 req/min` | Récupère le profil détaillé du compte connecté |
| `GET` | `/api/users/me/badge` | Authentifié | `60 req/min` | Récupère le badge et son token QR signé HMAC |
| `GET` | `/api/access-logs/me` | Authentifié | `60 req/min` | Récupère l'historique personnel des passages |
| `GET` | `/api/badges/{badge}` | Authentifié | `60 req/min` | Consultation d'un badge attribué |

### 3. Contrôle d'Accès (Vérification QR)
| Méthode | Endpoint | Rôle requis | Rate Limit | Description |
|---|---|---|---|---|
| `POST` | `/api/access/verify` | Authentifié | **`10 req/min`** | Vérifie la validité d'un QR token / `badge_uid` et journalise |

### 4. Administration (Administrateur uniquement)
| Méthode | Endpoint | Rôle requis | Rate Limit | Description |
|---|---|---|---|---|
| `GET` | `/api/users` | `admin` | `60 req/min` | Liste paginée des utilisateurs |
| `POST` | `/api/users` | `admin` | `60 req/min` | Création d'un nouvel utilisateur |
| `PATCH` | `/api/users/{user}/activate` | `admin` | `60 req/min` | Activation d'un compte utilisateur |
| `PATCH` | `/api/users/{user}/deactivate` | `admin` | `60 req/min` | Désactivation d'un compte utilisateur |
| `POST` | `/api/badges` | `admin` | `60 req/min` | Génération initiale d'un badge numérique pour un utilisateur |
| `PATCH` | `/api/badges/{badge}/disable` | `admin` | `60 req/min` | Désactivation préventive d'un badge |
| `PATCH` | `/api/badges/{badge}/reactivate` | `admin` | `60 req/min` | Réactivation d'un badge désactivé non expiré |
| `PATCH` | `/api/badges/{badge}/renew` | `admin` | `60 req/min` | Renouvellement d'un badge expiré (nouveau `badge_uid` + token) |
| `GET` | `/api/access-logs` | `admin` | `60 req/min` | Consultation de l'audit log global des scans avec filtres |

---

## 🛡️ Sécurité mise en œuvre

1. **Cryptographie & Signature HMAC-SHA256** :  
   Les QR codes ne contiennent pas l'identifiant en clair. Ils contiennent un jeton JSON codé en Base64 associant `badge_uid` et une signature HMAC-SHA256 calculée avec la clé secrète serveur (`QR_SIGNING_KEY`). Toute tentative de falsification ou modification de la chaîne invalide la signature.
2. **Double Rate Limiting (Protection contre la force brute)** :  
   - `/auth/login` est restreint à **6 tentatives/minute** par adresse IP.
   - `/access/verify` est restreint à **10 demandes/minute** par contrôleur pour empêcher les attaques par énumération/devinette de badges.
3. **Contrôle d'accès strict côté serveur** :  
   Même si un jeton QR est cryptographiquement valide, le serveur re-vérifie en temps réel le statut du compte élève (`is_active`) et du badge (`status`, `expires_at`).
4. **Authentification Sanctum** :  
   Jetons d'accès révocables, sans persistance de mot de passe en clair (hachage Bcrypt natif).

---

## 🧪 Tests Automatisés

Le backend est entièrement couvert par une suite de tests unitaires et fonctionnels PHPUnit :

```bash
php artisan test
```

- **Nombre de tests** : **19 tests** (59 assertions)
- **Couverture** : Authentification, rôles & permissions, vérification de jeton valide/invalide/altéré, désactivation, réactivation, renouvellement de badge, et journalisation d'accès.

---

## 📐 Architecture Globale

Consulter la [documentation d'architecture complète](../ARCHITECTURE.md) pour les schémas d'interaction frontend/backend et le modèle de données MySQL.
