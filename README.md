# SGPU - Backend API (Laravel)

Backend du projet **SGPU (Système de Gestion de Portail Universitaire)**.

## Fonctionnalités livrées

- Authentification API avec **Sanctum**
- Connexion via **email + code_utilisateur**
- Gestion des rôles: `administration`, `professeur`, `etudiant`
- Accès API protégé par `auth:sanctum` + middleware de rôle
- Modules métier:
  - filières
  - utilisateurs
  - matières
  - annonces
  - emplois du temps
  - inscriptions aux matières
  - notes
  - contenus de cours
  - présences

## Installation et lancement

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
php artisan serve
```

API disponible sur: `http://127.0.0.1:8000/api`

Interface SGPU disponible sur: `http://127.0.0.1:8000/`

## Frontend (Vite)

Le frontend SGPU est maintenant compilé via Vite avec une architecture modulaire:

- `resources/views/sgpu.blade.php`
- `resources/js/sgpu.js`
- `resources/js/sgpu/*`
- `resources/css/sgpu.css`

### Commandes utiles

Lancer en mode développement:

```bash
npm run dev
```

Compiler pour production:

```bash
npm run build
```

## Authentification

### Login

- `POST /api/auth/login`
- Payload:

```json
{
  "email": "admin@sgpu.test",
  "code_utilisateur": "ADMIN001",
  "device_name": "web-client"
}
```

Réponse: token Bearer + infos utilisateur.

### Endpoints auth

- `GET /api/auth/me`
- `POST /api/auth/logout`
- `POST /api/auth/logout-all`

## Organisation des routes par rôle

### Administration

- `apiResource`:
  - `/api/utilisateurs`
  - `/api/filieres`
  - `/api/matieres`
  - `/api/emplois-du-temps`
  - `/api/annonces`
- Spécifiques:
  - `PUT /api/matieres/{matiere}/inscriptions`
  - `DELETE /api/presences/renouveler-semaine`

### Professeur

- `apiResource`:
  - `/api/notes`
  - `/api/contenus-cours`
  - `/api/seances-presence`
- Spécifique:
  - `PUT /api/seances-presence/{seancePresence}/presences`

### Etudiant

- `GET /api/etudiant/profil`
- `GET /api/etudiant/notes`
- `GET /api/etudiant/emplois-du-temps`
- `GET /api/etudiant/contenus-cours`
- `GET /api/etudiant/presences`
- `GET /api/etudiant/annonces`

## Règles métier importantes

- Un étudiant doit avoir une filière.
- Un professeur/admin ne doit pas être rattaché à une filière via ce flux.
- Une matière ne peut être assignée qu’à des professeurs.
- Les inscriptions à une matière ne peuvent contenir que des étudiants de la filière de la matière.
- Un professeur ne peut noter/publier/gérer présence que sur ses matières.
- Un professeur ne peut agir que sur ses propres notes/contenus/séances.
- Impossible de supprimer le dernier compte administrateur.

## Tests

Lancer tous les tests:

```bash
php artisan test
```

Tests clés:

- `AdminBusinessRulesTest`
- `ProfessorBusinessRulesTest`
- `SgpuEndToEndFlowTest`

## Postman

Collection prête à importer:

- `postman/SGPU.postman_collection.json`

Cette collection contient:

- login admin/professeur/étudiant
- stockage automatique des tokens
- requêtes classées par rôle
