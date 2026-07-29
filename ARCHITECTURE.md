# Architecture Système — Afric'Éduc Access

Ce document décrit l'architecture globale de l'application **Afric'Éduc Access**, les flux d'interaction entre le frontend Angular et le backend Laravel, ainsi que le modèle de données MySQL.

---

## 🏗️ 1. Vue d'Ensemble de l'Architecture

L'application repose sur un modèle d'architecture en couches découplées :
- **Frontend SPA / PWA (Angular 22)** : Interface utilisateur réactive en mode sombre, gestion d'état par Signals, composants standalone, scanner QR caméra (ZXing) et rendu canvas (`qrcode`).
- **Backend API REST (Laravel 11)** : Exposition d'endpoints JSON sécurisés par Laravel Sanctum, architecture Contrôleurs / Services / Policies, signature cryptographique HMAC-SHA256.
- **Base de Données Relationnelle (MySQL 8)** : Stockage des utilisateurs, badges numériques et journaux d'accès d'audit.

```mermaid
graph TD
    subgraph Client ["Frontend (Angular 22 SPA / PWA)"]
        UI["Interface Utilisateur (BEM / Dark Mode)"]
        AuthSig["AuthService (Signals + sessionStorage)"]
        QRGen["QrCodeComponent (qrcode Canvas)"]
        ZXing["ScanComponent (ZXing Browser Scanner)"]
        Interceptor["authInterceptor (Bearer Token)"]
    end

    subgraph Server ["Backend (Laravel 11 API REST)"]
        Sanctum["Laravel Sanctum Middleware"]
        Throttle["Rate Limiter (10 req/min sur /verify)"]
        Controllers["Controllers (Badge, User, AccessControl)"]
        BadgeServ["BadgeService (Signatures HMAC-SHA256)"]
        AccessServ["AccessControlService (Moteur de Vérification)"]
        Policies["BadgePolicy / UserPolicy"]
    end

    subgraph Database ["Base de Données (MySQL 8)"]
        UsersT[("Table: users")]
        BadgesT[("Table: badges")]
        LogsT[("Table: access_logs")]
    end

    UI --> AuthSig
    ZXing --> Interceptor
    Interceptor -->|HTTP / JSON + Bearer Token| Sanctum
    Sanctum --> Throttle
    Throttle --> Controllers
    Controllers --> Policies
    Controllers --> BadgeServ
    Controllers --> AccessServ
    BadgeServ --> BadgesT
    AccessServ --> LogsT
    AccessServ --> UsersT
    AccessServ --> BadgesT
```

---

## 🔄 2. Flux de Génération, Signature et Vérification QR

```mermaid
sequenceDiagram
    autonumber
    actor Eleve as Élève / User
    participant Front as Frontend (Angular)
    participant Back as Backend (Laravel API)
    participant BadgeSvc as BadgeService (HMAC)
    actor Control as Agent de Contrôle
    participant DB as Base de Données MySQL

    Note over Eleve, Back: 1. Demande d'affichage du badge
    Eleve->>Front: Navigue sur /user/my-badge
    Front->>Back: GET /api/users/me/badge (Token Sanctum)
    Back->>BadgeSvc: generateSignedToken(badge_uid)
    BadgeSvc-->>Back: Token Base64 {"uid": "...", "sig": "HMAC-SHA256"}
    Back-->>Front: JSON { badge: { ..., signed_qr_token: "..." } }
    Front->>Front: Rendu du QR Code via qrcode (Canvas ISO/IEC 18004)

    Note over Control, DB: 2. Contrôle d'Accès au Point d'Entrée
    Control->>Front: Ouvre /access/scan (Scanner Caméra)
    Front->>Front: Flux vidéo Caméra -> Décodage ZXing BrowserQRCodeReader
    Front->>Back: POST /api/access/verify { token: "Base64..." } (Rate Limit: 10/min)
    Back->>BadgeSvc: verifyTokenSignature(token)
    
    alt Signature Invalide / Falsifiée
        BadgeSvc-->>Back: null
        Back->>DB: Record AccessLog (result: invalid)
        Back-->>Front: { result: "invalid", message: "Token ou signature invalide" }
    else Signature Valide
        BadgeSvc-->>Back: badge_uid
        Back->>DB: Requête User & Badge associables
        
        alt Compte Utilisateur Inactif (is_active = false)
            Back->>DB: Record AccessLog (result: user_disabled)
            Back-->>Front: { result: "user_disabled", message: "Compte élève désactivé" }
        else Badge Désactivé (status = disabled)
            Back->>DB: Record AccessLog (result: badge_disabled)
            Back-->>Front: { result: "badge_disabled", message: "Badge désactivé" }
        else Badge Expiré (expires_at < now)
            Back->>DB: Record AccessLog (result: expired)
            Back-->>Front: { result: "expired", message: "Badge expiré" }
        else Tout est Valide
            Back->>DB: Record AccessLog (result: valid)
            Back-->>Front: { result: "valid", message: "Accès autorisé" }
        end
    end

    Front-->>Control: Affichage de la carte de décision (Couleur sémantique + Détails)
```

---

## 🗄️ 3. Schéma Entité-Association de la Base de Données

```mermaid
erDiagram
    users ||--o| badges : "possède (0..1)"
    users ||--o{ access_logs : "génère comme élève (0..N)"
    users ||--o{ access_logs : "effectue comme contrôleur (0..N)"
    badges ||--o{ access_logs : "est scanné (0..N)"

    users {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin, user"
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    badges {
        bigint id PK
        bigint user_id FK "UK (1-to-1)"
        string badge_uid UK "UUID v4"
        enum status "active, disabled, expired"
        timestamp expires_at "nullable"
        timestamp created_at
        timestamp updated_at
    }

    access_logs {
        bigint id PK
        bigint badge_id FK "nullable"
        bigint user_id FK "nullable"
        bigint controller_id FK "nullable"
        enum result "valid, badge_disabled, user_disabled, expired, invalid"
        timestamp scanned_at
        timestamp created_at
        timestamp updated_at
    }
```

### Relations & Intégrité
- **`users` (1) ── (0..1) `badges`** : Un utilisateur élève ne peut posséder qu'un seul badge numérique actif à un instant donné (clé étrangère `user_id` unique dans la table `badges`).
- **`access_logs`** : Conserve la trace permanente de chaque scan. Les clés `badge_id` et `user_id` sont conservées même en cas d'échec du scan, et `controller_id` enregistre l'identifiant de l'agent/administrateur ayant scanné le QR.
