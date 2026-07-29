# Note sur l'Utilisation de l'Intelligence Artificielle — Afric'Éduc Access

Ce document consigne de manière transparente et détaillée le rôle des outils d'Intelligence Artificielle au cours de la conception et du développement de la solution **Afric'Éduc Access** (backend Laravel & frontend Angular 22).

---

## 🤖 1. Outils d'IA Mobilisés

- **Google Antigravity (AGY)** : Agent de développement autonome principal (pair programming, génération de code, audits automatisés et refactorisation).
- **Modèles de langage sous-jacents** : Gemini 3.6 Flash & Claude 3.5 / Sonnet 4.6 (raisonnement architectural, analyse de logs et génération de schémas).

---

## 🛠️ 2. Tâches à Forte Contribution de l'IA

L'IA a été fortement mobilisée sur les phases suivantes :
1. **Scaffolding & Architecture Globale** :
   - Génération de la structure de base du backend Laravel 11 (modèles, migrations, seeders, contrôleurs, requêtes d'injection typées, policies).
   - Génération du squelette frontend Angular 22 (100% standalone components, architecture par Signal/computed, control flow `@if`/`@for`).
2. **Cryptographie & Logique Métier** :
   - Implémentation du service de signature HMAC-SHA256 pour les tokens QR Code (`BadgeService`).
   - Implémentation du moteur de vérification des 5 statuts de passage distincts (`valid`, `badge_disabled`, `user_disabled`, `expired`, `invalid/unknown`).
3. **Composants Frontend Avancés** :
   - Intégration de la vraie génération de QR Code sur canvas (`qrcode`).
   - Intégration du décodage caméra en temps réel via le flux vidéo (`@zxing/browser`).
   - Composant d'autocomplétion combobox réactif (`UserSelectAutocompleteComponent`).

---

## 🔍 3. Erreurs Détectées et Corrections Effectuées au cours des Audits

La valeur de la démarche réside dans la détection méthodique et la correction des écarts entre les spécifications et les implémentations initiales :

| Élément initial / Erreur détectée | Cause racine | Correction appliquée |
|---|---|---|
| **Stockage du Token Sanctum en `localStorage`** | Exposition aux attaques par injection de script XSS. | **Suppression totale** de `localStorage`. Le token est conservé au sein d'un **Signal en mémoire** et `sessionStorage` (effacé à la fermeture de l'onglet). |
| **Faux QR Code visuel** | Le composant QR initial dessinait un motif décoratif aléatoire non scannable. | Remplacement par la vraie librairie standard **`qrcode`** (norme ISO/IEC 18004), produisant un QR Code déchiffrable par toute application tierce. |
| **Absence de décodage caméra** | Le scanner caméra affichait le flux vidéo brut sans traiter les frames. | Intégration de **`@zxing/browser`** (`BrowserQRCodeReader`) lisant et décodant en continu les QR codes présentés à la caméra. |
| **Confusion entre `badge_disabled` et `user_disabled`** | Le serveur renvoyait un statut générique sans distinguer le blocage de l'élève du blocage du badge. | Refactorisation du contrôleur et de `AccessControlService` pour évaluer séparément `user.is_active` (`user_disabled`) et `badge.status` (`badge_disabled`). |
| **Absence de Rate Limiting sur `/access/verify`** | La route de vérification risquait une attaque par force brute/énumération d'UUIDs. | Ajout explicite du middleware `throttle:10,1` (10 tentatives/min) sur la route `/access/verify`. |
| **Tableau Dashboard non scrollable** | Le conteneur `.ae-card` utilisait `overflow: hidden`, masquant la scrollbar et la dernière ligne. | Remplacement par `overflow: clip` et ajout d'un `padding-bottom` sur la dernière ligne. |
| **Boutons Réactiver / Renouveler indistincts** | Impossible de renouveler un badge expiré ni de réactiver un badge temporairement suspendu. | Séparation backend (`reactivate` vs `renew` avec nouveau `badge_uid`) et affichage exclusif des boutons frontend selon `status` et `expires_at`. |

---

## 🧪 4. Protocole de Vérification par le Candidat

Chaque composant produit ou corrigé par l'IA a fait l'objet d'un protocole de vérification rigoureux :
1. **Audits de code source par commande (`grep`, `find`, inspection de fichiers)** : Vérification systématique de l'absence de résidus (`localStorage`, données de test).
2. **Tests d'intégration via Laravel Tinker** :
   - Exécution du script de génération HMAC et vérification du round-trip.
   - Simulation des appels API pour les 5 scénarios de contrôle d'accès.
3. **Test de scannabilité réelle** :
   - Génération d'un badge sur l'interface, puis scan à l'aide de l'appareil photo d'un smartphone indépendant pour valider l'extraction de la chaîne Base64.
4. **Validation de la suite de tests automatisés** :
   - **Backend** : `php artisan test` → **`19 / 19 tests passed (100%)`**.
   - **Frontend** : `npx vitest run` → **`8 / 8 tests passed (100%)`**.
   - **TypeScript** : `npx tsc --noEmit` → **`0 erreur`**.
