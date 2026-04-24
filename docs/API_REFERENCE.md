# API Reference SGPU

Documentation de référence pour l'intégration frontend du backend SGPU.

Base URL locale:

`http://127.0.0.1:8000/api`

## Authentification

Le backend utilise des tokens Bearer via Laravel Sanctum.

Header à envoyer sur les routes protégées:

`Authorization: Bearer <token>`

## 1) Auth

### POST `/auth/login`

Permet de se connecter avec email + code utilisateur.

Body:

```json
{
  "email": "admin@sgpu.test",
  "code_utilisateur": "ADMIN001",
  "device_name": "frontend-web"
}
```

Réponse `200`:

```json
{
  "message": "Connexion reussie.",
  "token": "1|token...",
  "token_type": "Bearer",
  "user": {
    "id": 1,
    "name": "Admin SGPU",
    "email": "admin@sgpu.test",
    "code_utilisateur": "ADMIN001",
    "role": "administration",
    "filiere_id": null
  }
}
```

Erreurs:

- `401` identifiants invalides
- `422` validation

### GET `/auth/me`

Retourne l'utilisateur connecté.

Réponses:

- `200` OK
- `401` non authentifié

### POST `/auth/logout`

Déconnecte le token courant.

Réponses:

- `200` OK
- `401` non authentifié

### POST `/auth/logout-all`

Déconnecte toutes les sessions de l'utilisateur connecté.

Réponses:

- `200` OK
- `401` non authentifié

## 2) Routes Administration

Toutes ces routes exigent:

- authentification (`auth:sanctum`)
- rôle `administration`

### Utilisateurs

- `GET /utilisateurs`
- `POST /utilisateurs`
- `GET /utilisateurs/{id}`
- `PUT/PATCH /utilisateurs/{id}`
- `DELETE /utilisateurs/{id}`

Règles métier:

- un `etudiant` doit avoir `filiere_id`
- un `professeur` ou `administration` ne doit pas avoir de `filiere_id` dans ce flux
- impossible de supprimer le dernier administrateur

Exemple création étudiant:

```json
{
  "name": "Etudiant 1",
  "email": "etudiant1@sgpu.test",
  "code_utilisateur": "ETU001",
  "role": "etudiant",
  "filiere_id": 1,
  "password": "123456"
}
```

### Filières

- `GET /filieres`
- `POST /filieres`
- `GET /filieres/{id}`
- `PUT/PATCH /filieres/{id}`
- `DELETE /filieres/{id}`

Exemple création:

```json
{
  "nom": "Informatique de gestion",
  "niveau_licence": 1,
  "est_specialisation": false
}
```

### Matières

- `GET /matieres`
- `POST /matieres`
- `GET /matieres/{id}`
- `PUT/PATCH /matieres/{id}`
- `DELETE /matieres/{id}`

Règles métier:

- `professeur_ids` doit contenir uniquement des utilisateurs de rôle `professeur`

Exemple création:

```json
{
  "nom": "Programmation Web",
  "code": "INF301",
  "niveau_licence": 3,
  "filiere_id": 7,
  "professeur_ids": [2]
}
```

### Inscriptions matière

`PUT /matieres/{matiere}/inscriptions`

Body:

```json
{
  "etudiant_ids": [3, 4, 5]
}
```

Règles métier:

- IDs uniquement de rôle `etudiant`
- étudiants de la même filière que la matière

### Emplois du temps

- `GET /emplois-du-temps`
- `POST /emplois-du-temps`
- `GET /emplois-du-temps/{id}`
- `PUT/PATCH /emplois-du-temps/{id}`
- `DELETE /emplois-du-temps/{id}`

Règles métier:

- la matière doit appartenir à la filière choisie
- si `professeur_id` est présent:
  - utilisateur de rôle `professeur`
  - professeur déjà assigné à la matière

Exemple création:

```json
{
  "filiere_id": 7,
  "matiere_id": 1,
  "professeur_id": 2,
  "jour": "Lundi",
  "heure_debut": "08:00",
  "heure_fin": "10:00",
  "salle": "A1",
  "semestre": "S1"
}
```

### Annonces

- `GET /annonces`
- `POST /annonces`
- `GET /annonces/{id}`
- `PUT/PATCH /annonces/{id}`
- `DELETE /annonces/{id}`

Exemple création:

```json
{
  "titre": "Rentrée",
  "description": "Debut des cours lundi",
  "publie_le": "2026-04-21 08:00:00",
  "publie_par": 1
}
```

### Renouvellement hebdomadaire des présences

`DELETE /presences/renouveler-semaine`

Body:

```json
{
  "ancienne_semaine_code": "2026-W17"
}
```

## 3) Routes Professeur

Toutes ces routes exigent:

- authentification (`auth:sanctum`)
- rôle `professeur`

### Notes

- `GET /notes`
- `POST /notes`
- `GET /notes/{id}`
- `PUT/PATCH /notes/{id}`
- `DELETE /notes/{id}`

Règles métier:

- un prof ne voit que ses notes
- un prof ne peut modifier/supprimer que ses notes
- note possible uniquement sur ses matières
- étudiant obligatoirement inscrit à la matière

Exemple création:

```json
{
  "etudiant_id": 3,
  "matiere_id": 1,
  "type_evaluation": "devoir",
  "libelle": "Devoir 1",
  "note_obtenue": 15,
  "note_sur": 20,
  "date_evaluation": "2026-04-20",
  "commentaire": "Bon travail"
}
```

### Contenus de cours

- `GET /contenus-cours`
- `POST /contenus-cours`
- `GET /contenus-cours/{id}`
- `PUT/PATCH /contenus-cours/{id}`
- `DELETE /contenus-cours/{id}`

Règles métier:

- un prof ne voit que ses contenus
- publication possible uniquement dans ses matières

Exemple création:

```json
{
  "matiere_id": 1,
  "titre": "Chapitre 1",
  "description": "Introduction",
  "type_support": "pdf",
  "chemin_fichier": "cours/chapitre1.pdf",
  "url_video": null,
  "publie_le": "2026-04-20 10:00:00"
}
```

### Séances de présence

- `GET /seances-presence`
- `POST /seances-presence`
- `GET /seances-presence/{id}`
- `PUT/PATCH /seances-presence/{id}`
- `DELETE /seances-presence/{id}`

Règles métier:

- un prof ne voit que ses séances
- une séance doit être sur une matière qu'il enseigne

Exemple création:

```json
{
  "matiere_id": 1,
  "date_seance": "2026-04-20",
  "semaine_code": "2026-W17",
  "presences": [
    {
      "etudiant_id": 3,
      "statut": "present",
      "motif": null
    }
  ]
}
```

### Mise à jour des présences

`PUT /seances-presence/{seancePresence}/presences`

Body:

```json
{
  "presences": [
    {
      "etudiant_id": 3,
      "statut": "retard",
      "motif": "Arrive en retard"
    }
  ]
}
```

Règles métier:

- le prof doit être propriétaire de la séance
- chaque étudiant doit être inscrit à la matière de la séance

## 4) Routes Etudiant

Toutes ces routes exigent:

- authentification (`auth:sanctum`)
- rôle `etudiant`

- `GET /etudiant/profil`
- `GET /etudiant/notes`
- `GET /etudiant/emplois-du-temps`
- `GET /etudiant/contenus-cours`
- `GET /etudiant/presences`
- `GET /etudiant/annonces`

Comportement:

- retourne uniquement les données de l'étudiant connecté

## 5) Codes de réponse fréquents

- `200` succès
- `201` création réussie
- `401` non authentifié
- `403` action interdite pour le rôle/utilisateur
- `422` erreur de validation ou règle métier

## 6) Conseils frontend

- stocker le token `Bearer` de manière sécurisée (ex: httpOnly cookie côté SSR ou storage protégé selon architecture)
- centraliser la gestion des erreurs `401/403/422`
- après login, utiliser `/auth/me` pour récupérer le rôle et router vers l'interface:
  - `administration`
  - `professeur`
  - `etudiant`
