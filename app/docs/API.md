# Documentation de l'API de gestion des prêts

## 1. Présentation

Cette API permet de gérer les prêts de livres d'une bibliothèque.

Deux versions sont disponibles :

- **API V1** : première version, actuellement dépréciée.
- **API V2** : nouvelle version, avec une structure de réponse améliorée, la pagination et le filtrage.

**URL de base :** `http://localhost:8000`

Les données envoyées et reçues sont au format JSON.

---

# 2. API V1

Préfixe : `/api/v1`

La V1 renvoie directement les données dans ses réponses. Les erreurs sont présentées sous la forme :

```json
{
  "erreur": "Message d'erreur"
}
```

## 2.1 Liste des routes

| Méthode | URL | Description | Codes HTTP |
|---|---|---|---|
| GET | `/api/v1/commandes` | Lister tous les prêts | 200 |
| GET | `/api/v1/commandes/{id}` | Consulter un prêt | 200, 404 |
| POST | `/api/v1/commandes` | Créer un prêt | 201, 400 |
| PUT | `/api/v1/commandes/{id}` | Modifier le statut d'un prêt | 200, 400, 404 |
| DELETE | `/api/v1/commandes/{id}` | Annuler un prêt | 204, 404 |

## 2.2 Exemples d'utilisation

### A. Lister tous les prêts

**Requête :**

```bash
curl -i http://localhost:8000/api/v1/commandes
```

**Réponse : HTTP 200**

```json
[
  {
    "id": 2,
    "id_livre": 3,
    "id_utilisateur": 5,
    "id_bibliothecaire": 0,
    "date_pret": "2026-12-18 04:42:28",
    "date_retour_prevue": "2027-01-01",
    "id_statut": 1,
    "email_emprunteur": "lala@gmail.com",
    "titre_livre": "Le Petit Prince",
    "isbn": "9782070612759",
    "nom_adherent": "Rasoanaivo",
    "prenom_adherent": "Lala",
    "email_adherent": "lala@gmail.com",
    "nom_bibliothecaire": null,
    "prenom_bibliothecaire": null,
    "statut": "en_cours"
  }
]
```

### B. Consulter un prêt

**Requête :**

```bash
curl -i http://localhost:8000/api/v1/commandes/1
```

**Réponse : HTTP 200**

La réponse contient directement les informations du prêt, avec les mêmes champs que dans la liste.

**Cas d'erreur : prêt introuvable**

```bash
curl -i http://localhost:8000/api/v1/commandes/999999
```

Réponse : HTTP 404

```json
{
  "erreur": "Prêt introuvable"
}
```

### C. Créer un prêt

**Requête :**

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
-H "Content-Type: application/json" \
-d '{
  "id_livre": 3,
  "id_utilisateur": 5
}'
```

**Réponse : HTTP 201**

```json
{
  "message": "Prêt créé avec succès",
  "id": 3
}
```

L'identifiant `3` est donné à titre d'exemple : il dépend de la base de données.

La réponse contient également un en-tête `Location` indiquant l'URL du prêt créé.

**Cas d'erreur : données invalides**

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
-H "Content-Type: application/json" \
-d '{"id_livre":-1,"id_utilisateur":0}'
```

Réponse : HTTP 400

```json
{
  "erreur": "id_livre : livre obligatoire"
}
```

### D. Modifier le statut d'un prêt

**Requête :**

```bash
curl -i -X PUT http://localhost:8000/api/v1/commandes/1 \
-H "Content-Type: application/json" \
-d '{
  "statut": "rendu"
}'
```

**Réponse : HTTP 200**

```json
{
  "message": "Prêt modifié avec succès"
}
```

Les statuts acceptés sont `en_cours`, `rendu` et `annule`.

**Cas d'erreur : prêt introuvable**

Réponse : HTTP 404

```json
{
  "erreur": "Prêt introuvable"
}
```

### E. Annuler un prêt

**Requête :**

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/1
```

**Réponse : HTTP 204**

Aucun contenu n'est retourné. Le prêt est annulé en modifiant son statut.

**Cas d'erreur : prêt introuvable**

Réponse : HTTP 404

```json
{
  "erreur": "Prêt introuvable"
}
```

---

# 3. API V2

Préfixe : `/api/v2`

La V2 améliore la structure des réponses et des erreurs.

Les réponses réussies utilisent une propriété `data`. Pour la liste, elles contiennent également une propriété `meta` qui fournit les informations de pagination.

Les erreurs utilisent la structure suivante :

```json
{
  "erreur": {
    "code": "NOT_FOUND",
    "message": "Prêt introuvable.",
    "champs": []
  }
}
```

## 3.1 Liste des routes

| Méthode | URL | Description | Codes HTTP |
|---|---|---|---|
| GET | `/api/v2/commandes` | Lister les prêts avec pagination et filtre | 200, 400 |
| GET | `/api/v2/commandes/{id}` | Consulter un prêt | 200, 404 |
| POST | `/api/v2/commandes` | Créer un prêt | 201, 400 |
| PUT | `/api/v2/commandes/{id}` | Modifier le statut d'un prêt | 200, 400, 404 |
| DELETE | `/api/v2/commandes/{id}` | Annuler un prêt | 204, 400, 404 |

## 3.2 Exemples d'utilisation

### A. Lister les prêts

**Requête :**

```bash
curl -i http://localhost:8000/api/v2/commandes
```

**Réponse : HTTP 200**

```json
{
  "data": [
    {
      "id": 2,
      "id_livre": 3,
      "id_utilisateur": 5,
      "id_bibliothecaire": 0,
      "date_pret": "2026-12-18 04:42:28",
      "date_retour_prevue": "2027-01-01",
      "id_statut": 1,
      "email_emprunteur": "lala@gmail.com",
      "titre_livre": "Le Petit Prince",
      "isbn": "9782070612759",
      "adherent": {
        "nom": "Rasoanaivo",
        "prenom": "Lala",
        "email": "lala@gmail.com"
      },
      "bibliothecaire": {
        "nom": null,
        "prenom": null
      },
      "statut": "en_cours"
    }
  ],
  "meta": {
    "page": 1,
    "limite": 10,
    "total": 2
  }
}
```

### Pagination

La V2 accepte les paramètres `page` et `limite`.

**Requête :**

```bash
curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=1"
```

**Réponse : HTTP 200**

```json
{
  "data": [
    {
      "id": 2,
      "id_livre": 3,
      "id_utilisateur": 5,
      "id_bibliothecaire": 0,
      "date_pret": "2026-12-18 04:42:28",
      "date_retour_prevue": "2027-01-01",
      "id_statut": 1,
      "email_emprunteur": "lala@gmail.com",
      "titre_livre": "Le Petit Prince",
      "isbn": "9782070612759",
      "adherent": {
        "nom": "Rasoanaivo",
        "prenom": "Lala",
        "email": "lala@gmail.com"
      },
      "bibliothecaire": {
        "nom": null,
        "prenom": null
      },
      "statut": "en_cours"
    }
  ],
  "meta": {
    "page": 1,
    "limite": 1,
    "total": 2
  }
}
```

La limite maximale est de 100 résultats par page.

### Filtrer par statut

**Requête :**

```bash
curl -i "http://localhost:8000/api/v2/commandes?statut=en_cours"
```

**Réponse : HTTP 200**

La réponse contient les prêts correspondant au statut demandé, dans la structure `data` et `meta`.

### B. Consulter un prêt

**Requête :**

```bash
curl -i http://localhost:8000/api/v2/commandes/1
```

**Réponse : HTTP 200**

```json
{
  "data": {
    "id": 1,
    "id_livre": 3,
    "id_utilisateur": 5,
    "id_bibliothecaire": 0,
    "date_pret": "2026-12-18 04:42:26",
    "date_retour_prevue": "2027-01-01",
    "id_statut": 1,
    "email_emprunteur": "lala@gmail.com",
    "titre_livre": "Le Petit Prince",
    "isbn": "9782070612759",
    "adherent": {
      "nom": "Rasoanaivo",
      "prenom": "Lala",
      "email": "lala@gmail.com"
    },
    "bibliothecaire": {
      "nom": null,
      "prenom": null
    },
    "statut": "en_cours"
  }
}
```

**Cas d'erreur : prêt introuvable**

```bash
curl -i http://localhost:8000/api/v2/commandes/999999
```

Réponse : HTTP 404

```json
{
  "erreur": {
    "code": "NOT_FOUND",
    "message": "Prêt introuvable.",
    "champs": []
  }
}
```

### C. Créer un prêt

**Requête :**

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
-H "Content-Type: application/json" \
-d '{
  "id_livre": 3,
  "id_utilisateur": 5
}'
```

**Réponse : HTTP 201**

```json
{
  "data": {
    "message": "Prêt créé avec succès",
    "id": 3
  }
}
```

L'identifiant `3` est donné à titre d'exemple. La réponse contient également l'en-tête `Location`.

**Cas d'erreur : données invalides**

Réponse : HTTP 400

```json
{
  "erreur": {
    "code": "VALIDATION",
    "message": "Les données du prêt sont invalides.",
    "champs": {
      "id_livre": "livre obligatoire",
      "id_utilisateur": "adhérent obligatoire"
    }
  }
}
```

### D. Modifier le statut d'un prêt

**Requête :**

```bash
curl -i -X PUT http://localhost:8000/api/v2/commandes/1 \
-H "Content-Type: application/json" \
-d '{
  "statut": "rendu"
}'
```

**Réponse : HTTP 200**

```json
{
  "data": {
    "message": "Prêt modifié avec succès"
  }
}
```

**Cas d'erreur : prêt introuvable**

Réponse : HTTP 404

```json
{
  "erreur": {
    "code": "NOT_FOUND",
    "message": "Prêt introuvable.",
    "champs": []
  }
}
```

### E. Annuler un prêt

**Requête :**

```bash
curl -i -X DELETE http://localhost:8000/api/v2/commandes/1
```

**Réponse : HTTP 204**

Aucun contenu n'est retourné. Le prêt passe au statut `annule`.

**Cas d'erreur : prêt introuvable**

Réponse : HTTP 404

```json
{
  "erreur": {
    "code": "NOT_FOUND",
    "message": "Prêt introuvable.",
    "champs": []
  }
}
```

---

# 4. Différences entre V1 et V2

| Élément | API V1 | API V2 |
|---|---|---|
| Structure des réponses | Données directement retournées | Données dans `data` |
| Structure des erreurs | Message simple dans `erreur` | `code`, `message` et `champs` |
| Présentation de l'adhérent | Champs séparés (`nom_adherent`, `prenom_adherent`, etc.) | Objet `adherent` |
| Présentation du bibliothécaire | Champs séparés | Objet `bibliothecaire` |
| Pagination | Non disponible | Disponible avec `page` et `limite` |
| Filtrage par statut | Non disponible dans le contrôleur | Disponible avec `statut` |
| Métadonnées | Absentes | Présentes dans `meta` pour la liste |
| Dépréciation | Dépréciée | Version recommandée |

Les deux versions utilisent le même modèle `Pret` pour accéder aux données et appliquer les règles métier. La logique SQL n'est donc pas dupliquée.

---

# 5. Calendrier de dépréciation

| Événement | Date |
|---|---|
| Mise en dépréciation de la V1 | 18 décembre 2026 |
| Date de fin de prise en charge de la V1 (Sunset) | 30 juin 2027 |
| Version recommandée | V2 |

La V1 renvoie les en-têtes HTTP suivants :

```http
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
```

Ces en-têtes indiquent que la V1 est dépréciée, précisent la date prévue de fin de prise en charge et orientent les utilisateurs vers la V2.

---

# 6. Conseils de migration de V1 vers V2

1. Remplacer le préfixe `/api/v1` par `/api/v2` dans les URL.
2. Adapter le traitement des réponses en récupérant les données dans la propriété `data`.
3. Adapter la gestion des erreurs pour exploiter `code`, `message` et `champs`.
4. Adapter les traitements aux nouveaux objets `adherent` et `bibliothecaire`.
5. Utiliser les paramètres `page`, `limite` et `statut` pour profiter de la pagination et du filtrage.

