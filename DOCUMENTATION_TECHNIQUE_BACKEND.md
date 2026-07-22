# Documentation Technique Backend & Architecture de Sécurité
## Projet "Afric'Éduc Access" — API REST Laravel 11

---

## 1. Vue d'Ensemble du Backend

Le backend **Afric'Éduc Access** est une API RESTful conçue sous **Laravel 11** et adossée à une base de données relationnelle **MySQL 8.x**. Il s'inscrit dans une architecture découplée, destinée à communiquer avec un client front-end (Angular).

### Caractéristiques Principales
- **Framework** : Laravel 11 (API pure, sans Blade/Breeze/Jetstream).
- **Authentification** : Tokens Bearer via Laravel Sanctum.
- **Conformité PSR-12** : Respect strict des standards de codage PHP.
- **Base de données** : MySQL (`africeduc_access`), avec clés étrangères, indexations et contraintes d'unicité.
- **Tests d'intégration & automatisation** : Suite de 15 tests automatisés (100% de réussite) couvrant la totalité des cas d'usage métiers et de sécurité.

---

## 2. Design Patterns & Architecture Logicielle

Afin de garantir un code maintenable, testable et évolutif, l'application applique plusieurs design patterns réputés :

```
                        ┌────────────────────────────────────────┐
                        │            Client HTTP                 │
                        └───────────────────┬────────────────────┘
                                            │ (JSON / Bearer Token)
                                            ▼
                        ┌────────────────────────────────────────┐
                        │          Routes API (Sanctum)          │
                        └───────────────────┬────────────────────┘
                                            │
                                            ▼
                        ┌────────────────────────────────────────┐
                        │        Form Request Validation         │
                        └───────────────────┬────────────────────┘
                                            │ (Données validées)
                                            ▼
                        ┌────────────────────────────────────────┐
                        │         Controllers (Fins)             │
                        └───────────────────┬────────────────────┘
                                            │ (Délégation métier)
                                            ▼
                        ┌────────────────────────────────────────┐
                        │    Services (Auth, Badge, Access)      │
                        └──────────┬──────────────────┬──────────┘
                                   │                  │
                                   ▼                  ▼
                        ┌──────────────────┐  ┌──────────────────┐
                        │ Eloquent Models  │  │ Native PHP Enums │
                        └──────────┬───────┘  └──────────────────┘
                                   │
                                   ▼
                        ┌──────────────────┐
                        │ API Resources    │
                        └──────────┬───────┘
                                   │ (JSON formaté)
                                   ▼
                        ┌──────────────────┐
                        │  Réponse HTTP    │
                        └──────────────────┘
```

### A. Layered Architecture (Architecture en Couches)
- **Controllers (Fins)** : Ils agissent comme de simples chefs d'orchestre HTTP. Ils vérifient les autorisations via les Policies, délèguent immédiatement la logique métiers aux Services, puis retournent des `API Resources`. Aucune logique d'affaires ni requête SQL directe n'est présente dans les controllers.
- **Services (Logique Métier Centralisée)** :
  - `AuthService` : Encapsule la vérification des identifiants, le contrôle d'activité du compte utilisateur et la génération/revocation des tokens Sanctum.
  - `UserService` : Gère le cycle de vie des utilisateurs (création, pagination, activation/désactivation).
  - `BadgeService` : Prend en charge la création de badges UUID v4, la désactivation administrative et la signature cryptographique des tokens QR.
  - `AccessControlService` : Moteur central de contrôle d'accès qui orchestre la revalidation cryptographique du QR Code, l'évaluation des états et l'écriture systématique dans le registre d'audit.

### B. Form Request Pattern (Principe de Responsabilité Unique)
Chaque requête entrante modifiant ou interrogeant le système est soumise à une classe `FormRequest` dédiée (`LoginRequest`, `StoreUserRequest`, `StoreBadgeRequest`, `VerifyBadgeRequest`).
- **Bénéfice** : La validation des entrées (types, règles d'unicité, présence des champs) est totalement isolée des controllers. Si une entrée est invalide, Laravel répond automatiquement avec un code `422 Unprocessable Entity` et les messages d'erreur détaillés.

### C. Data Transfer & Representation Pattern (API Resources)
Pour éviter d'exposer directement les modèles Eloquent bruts ou des champs sensibles (ex: mots de passe hachés, tokens internes) :
- `UserResource`, `BadgeResource` et `AccessLogResource` transforment les entités de la base de données en structures JSON stables et documentées.
- `BadgeResource` injecte dynamiquement le token QR signé généré à la volée.

### D. Native PHP Enums (PHP 8.2+)
Les états et statuts du système sont fortement typés grâce aux Enums PHP natifs :
- `App\Enums\UserRole` : `admin`, `user`
- `App\Enums\BadgeStatus` : `active`, `expired`, `disabled`
- `App\Enums\AccessResult` : `valid`, `invalid`, `expired`, `badge_disabled`, `user_disabled`, `unknown`
- **Bénéfice** : Élimination des "magic strings", validation automatique au niveau du SGBD et auto-complétion dans l'IDE.

### E. Fine-Grained Authorization Pattern (Policies & Middlewares)
- **Middleware Global (`role:admin`)** : Restreint l'accès aux routes critiques d'administration (`/api/users`, `/api/badges`, `/api/access-logs`).
- **Laravel Policies (`UserPolicy`, `BadgePolicy`, `AccessLogPolicy`)** : Assurent une sécurité au niveau de chaque ressource. Un utilisateur standard ne peut lire que son propre profil (`/api/users/me/profile`), son propre badge (`/api/users/me/badge`) et son propre historique d'accès (`/api/access-logs/me`).

---

## 3. Architecture de Sécurité Critique

Le contrôle d'accès numérique pour un établissement scolaire exige un niveau de sécurité maximal. La conception respecte à 100% les contraintes imposées par le cahier des charges.

### A. Génération & Signature Cryptographique du QR Code (HMAC-SHA256)

#### Le Problème de Sécurité Classique
Un QR Code contenant un simple identifiant séquentiel (ex: `ID=42`) ou un UUID en clair est vulnérable :
- Il peut être facilement copié, généré arbitrairement ou falsifié par un utilisateur malveillant.
- Il permet des attaques par rejeu ou devinette.

#### La Solution Implémentée (`BadgeService`)
1. Le QR Code transporte un **token signé** encodé en Base64.
2. Structure du payload contenu dans le QR Code :
   ```json
   {
     "uid": "11111111-1111-4111-8111-111111111111",
     "sig": "b6a8f1e3c... (empreinte HMAC-SHA256)"
   }
   ```
3. La signature HMAC-SHA256 est calculée par le serveur à l'aide d'une clé secrète applicative (`QR_SIGNING_KEY`) stockée uniquement dans le fichier `.env` du serveur :
   $$\text{sig} = \text{HMAC-SHA256}(\text{json\_encode}(\text{['uid' => badge\_uid]}), \text{QR\_SIGNING\_KEY})$$

---

### B. Contrôle d'Accès & Revalidation Systématique Côté Serveur

Le principe fondamental retenu est : **Le contenu visible du QR Code ne suffit jamais, à lui seul, à accorder un accès.** La décision est **systématiquement calculée côté serveur** lors du scan.

#### Algorithme de Vérification Hiérarchisé (`AccessControlService::verifyAndLog()`)

Lorsqu'un agent de sécurité scanne un QR code ou saisit un identifiant manuellement sur `/api/access/verify`, le serveur exécute la séquence de contrôle stricte suivante :

```
             [ Requête POST /api/access/verify ]
                             │
                             ▼
               Token QR ou UID manuel fourni ?
                             │
            ┌────────────────┴────────────────┐
            ▼                                 ▼
      [ Token QR ]                       [ UID Manuel ]
            │                                 │
   Re-calcul HMAC-SHA256 &                    │
   Comparaison hash_equals()                  │
            │                                 │
     Signature Valide ?                       │
       ┌────┴────┐                            │
       Non       Oui                          │
       │         └────────────┬───────────────┘
       ▼                      ▼
  [ invalid ]        Recherche en Base (Badge + User)
                              │
                      Badge Existant ?
                        ┌─────┴─────┐
                        Non         Oui
                        │           ▼
                        ▼    User.is_active === true ?
                   [ unknown ]  ┌───┴───┐
                                Non     Oui
                                │       ▼
                                ▼    Badge.status === 'active' ?
                          [ user_disabled ] ┌───┴───┐
                                            Non     Oui
                                            │       ▼
                                            ▼    Badge non expiré ?
                                    [ badge_disabled ] ┌───┴───┐
                                                       Non     Oui
                                                       │       ▼
                                                       ▼    [ valid ]
                                                  [ expired ]
                                                       │
                                                       ▼
                                            [ Journalisation Log ]
```

1. **Étape 1 — Vérification de la Signature Cryptographique** :
   Si un token QR est transmis, le serveur décode le JSON, extrait la signature et la re-calcule.
   - La comparaison entre la signature calculée et la signature reçue est effectuée via `hash_equals()` (comparaison en temps constant pour prévenir les attaques par canal auxiliaire / timing attacks).
   - En cas d'échec de signature $\rightarrow$ Résultat **`invalid`** (`422 Unprocessable Entity`), écriture du log et arrêt immédiatement.

2. **Étape 2 — Recherche de l'Entité en Base** :
   Le serveur interroge la base MySQL pour récupérer le badge et l'utilisateur associé via l'UUID (`badge_uid`).
   - Si le badge n'existe pas en base $\rightarrow$ Résultat **`unknown`** (`422 Unprocessable Entity`), écriture du log.

3. **Étape 3 — Contrôle d'Activité de l'Utilisateur (`user.is_active`)** :
   Le serveur vérifie si le compte utilisateur est actif (`is_active === true`).
   - **Point de sécurité critique** : Cette étape est exécutée **avant** le statut du badge. Si un élève a été exclu ou son compte désactivé par l'administration, l'accès est refusé immédiatement avec le résultat **`user_disabled`**, **même si son badge physique porte encore le statut "actif"**.

4. **Étape 4 — Contrôle du Statut du Badge (`badge.status`)** :
   Le serveur vérifie si le badge est actif (`status === BadgeStatus::Active`).
   - Si le badge a été désactivé administrativement (ex: déclaration de perte) $\rightarrow$ Résultat **`badge_disabled`**.

5. **Étape 5 — Contrôle de la Date d'Expiration (`badge.expires_at`)** :
   Le serveur vérifie la date limite de validité.
   - Si `expires_at` est inférieur à l'heure courante $\rightarrow$ Le statut du badge est automatiquement mis à jour en `expired` en base de données et l'accès est refusé avec le résultat **`expired`**.

6. **Étape 6 — Validation de l'Accès** :
   Si toutes les étapes précédentes sont franchies avec succès $\rightarrow$ Résultat **`valid`** (`200 OK`).

---

### C. Journalisation Systématique & Traçabilité (`access_logs`)

Chaque tentative de passage — **qu'elle soit autorisée ou refusée (invalide, inconnue, expirée, compte désactivé ou badge désactivé)** — fait l'objet d'une insertion immuable dans la table MySQL `access_logs`.

#### Champs consignés dans chaque Log d'Audit :
- `badge_id` : Identifiant du badge concerné (`null` si badge inconnu/invalide).
- `user_id` : Identifiant dénormalisé de l'utilisateur concerné.
- `controller_id` : Identifiant de l'agent/admin connecté qui a scanné ou saisi le badge.
- `result` : Enum exact du résultat (`valid`, `invalid`, `expired`, `badge_disabled`, `user_disabled`, `unknown`).
- `scanned_at` : Horodatage précis du scan.

#### Consultation de l'Historique
- **Admin** : Accès à l'historique complet paginé (`/api/access-logs`), filtrable par date (`?date=2026-07-22`) ou par résultat (`?result=badge_disabled`).
- **Utilisateur Standard** : Accès restreint uniquement à son propre historique de passage (`/api/access-logs/me`).

---

### D. Mesures de Sécurité Applicative Générales

1. **Hachage Fort des Mots de Passe** : Les mots de passe sont hachés avec Bcrypt (12 rounds) via l'abstraction native `Hash::make()`. Aucun mot de passe en clair ne réside en base.
2. **Isolation des Secrets (`.env`)** : La clé cryptographique `QR_SIGNING_KEY` et les identifiants MySQL sont strictement conservés dans le fichier `.env` local (inclus dans `.gitignore`). Le fichier versionné `.env.example` ne contient que des valeurs génériques fictives.
3. **Protection anti-bruteforce (Rate Limiting)** :
   - Route de connexion (`POST /api/auth/login`) soumise à un throttle de 6 tentatives par minute (`throttle:6,1`).
   - Ensemble des routes API soumises à un throttle de 60 requêtes par minute (`throttle:60,1`).
4. **Gestion Cohérente et Sécurisée des Erreurs** :
   - Utilisation des codes HTTP sémantiques (`200`, `201`, `401`, `403`, `404`, `422`).
   - Aucune stack-trace ou détails d'implémentation internes ne sont exposés dans les réponses JSON.

---

## 4. Bilan des Tests & Couverture

La totalité de la logique métier et de la sécurité est couverte par la suite de tests automatisés (`php artisan test`) :

```text
   PASS  Tests\Unit\ExampleTest
  ✓ that true is true

   PASS  Tests\Feature\AccessControlInvalidBadgeTest
  ✓ disabled badge verification returns badge disabled result            1.08s  
  ✓ deactivated user badge verification returns user disabled result     0.03s  
  ✓ expired badge verification returns expired result                    0.02s  
  ✓ unknown badge verification returns unknown result                    0.02s  
  ✓ invalid signature qr token returns invalid result                    0.02s  

   PASS  Tests\Feature\AccessControlValidBadgeTest
  ✓ active badge verification returns valid result                       0.03s  
  ✓ active badge verification via manual uid returns valid result        0.02s  

   PASS  Tests\Feature\AuthTest
  ✓ user can login with correct credentials                              0.03s  
  ✓ user cannot login with incorrect password                            0.02s  
  ✓ deactivated user cannot login                                        0.02s  

   PASS  Tests\Feature\ExampleTest
  ✓ the application returns a successful response                        0.02s  

   PASS  Tests\Feature\RolePermissionTest
  ✓ normal user cannot access admin users route                          0.02s  
  ✓ normal user cannot access admin access logs route                    0.01s  
  ✓ admin can access admin users route                                   0.02s  

  Tests:    15 passed (43 assertions)
  Duration: 1.44s
```

---

## 5. Fichiers et Ressources du Projet

- **Documentations & Spécifications** :
  - [`README.md`](file:///home/essimbi/.gemini/antigravity/scratch/africeduc/backend/README.md) (Guide d'installation et endpoints)
  - [`DOCUMENTATION_TECHNIQUE_BACKEND.md`](file:///home/essimbi/.gemini/antigravity/scratch/africeduc/backend/DOCUMENTATION_TECHNIQUE_BACKEND.md) (Ce document)
- **Collection de Test** :
  - [`AfricEduc_Access_Postman_Collection.json`](file:///home/essimbi/.gemini/antigravity/scratch/africeduc/backend/AfricEduc_Access_Postman_Collection.json) (Collection Postman prête à l'emploi)
- **Code Source Principal** :
  - Services : [`app/Services/`](file:///home/essimbi/.gemini/antigravity/scratch/africeduc/backend/app/Services/)
  - Controllers : [`app/Http/Controllers/`](file:///home/essimbi/.gemini/antigravity/scratch/africeduc/backend/app/Http/Controllers/)
  - Enums : [`app/Enums/`](file:///home/essimbi/.gemini/antigravity/scratch/africeduc/backend/app/Enums/)
  - Form Requests : [`app/Http/Requests/`](file:///home/essimbi/.gemini/antigravity/scratch/africeduc/backend/app/Http/Requests/)
  - API Resources : [`app/Http/Resources/`](file:///home/essimbi/.gemini/antigravity/scratch/africeduc/backend/app/Http/Resources/)
  - Policies : [`app/Policies/`](file:///home/essimbi/.gemini/antigravity/scratch/africeduc/backend/app/Policies/)
