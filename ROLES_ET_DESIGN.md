# Rôles, authentification, tableau de bord et design

Ce document résume ce qui a été fait sur la branche `dev_pret` pour :

1. synchroniser l'authentification, les rôles et les autorisations dans tout le projet ;
2. terminer le module **Tableau de bord** ;
3. refaire le design de l'application.

---

## 1. Démarrage rapide

La structure de la base a évolué (colonne `utilisateur.deleted_at`, etc.). Une base créée avec d'anciennes migrations ne fonctionne plus. Il faut la reconstruire :

```bash
rm bibliotheque.sqlite
php runway migrate
php -S localhost:8000 -t public
```

Comptes de test (mot de passe : `password`) :

| Rôle | Email |
|------|-------|
| Administrateur | `admin@bibliotheque.com` |
| Bibliothécaire | `bibliothecaire@bibliotheque.com` |
| Adhérent | `marie@gmail.com`, `paul@gmail.com`, `lala@gmail.com` |

---

## 2. Authentification et rôles

### Avant

- Le rôle était écrit en dur dans les contrôleurs (`'role' => 'visiteur'` ou `'admin'`) : le menu et les boutons ne correspondaient pas à l'utilisateur connecté.
- Des identifiants « temporaires » étaient codés en dur : `$idUtilisateur = 1`, `$idBibliothecaire = 2`, `$role = 'admin'`.
- Les routes de gestion (livres, prêts) n'étaient pas protégées.
- `AuthController` utilisait `$old` avant de le définir, ce qui provoquait une erreur Tracy quand un champ manquait.
- Un compte supprimé pouvait encore se connecter.

### Maintenant : une seule source de vérité, `App\Utils\Auth`

`app/Utils/Auth.php` est un service partagé, déclaré dans `services.php` et injecté par Dice.

| Méthode | Rôle |
|---------|------|
| `connecter($user)` | ouvre la session, avec un nouvel id de session (protection contre la fixation de session) |
| `deconnecter()` | vide et détruit la session |
| `utilisateur()` | utilisateur connecté avec son `role`, ou `null` |
| `estConnecte()`, `id()`, `role()` | `role()` vaut `visiteur` si personne n'est connecté |
| `aUnRole([...])`, `peutGerer()` | `peutGerer()` = bibliothécaire ou admin |

- La session ne stocke que `id_user`. Le rôle est **relu en base à chaque requête** : un changement de rôle ou une suppression de compte s'applique immédiatement.
- Si le compte a été supprimé (`deleted_at` renseigné), la session est fermée.

### Middlewares (`app/Middleware/`)

| Middleware | Effet |
|------------|-------|
| `ContexteVueMiddleware` | partage avec **toutes** les vues `$utilisateurConnecte`, `$role` et `$cheminActuel` |
| `AuthMiddleware` | utilisateur connecté obligatoire, sinon redirection vers `/connexion` avec un message |
| `RoleMiddleware` (abstrait) | connexion obligatoire, puis rôle autorisé, sinon page **403** |
| `GestionMiddleware` | bibliothécaire et admin |
| `AdminMiddleware` | admin uniquement |

Les middlewares n'utilisent plus `exit` : ils passent par `$app->halt()`, ce qui permet de les tester (voir `RoleMiddlewareTest`).

### Matrice des accès (`app/config/routes.php`)

| Page | Visiteur | Adhérent | Bibliothécaire | Admin |
|------|:-:|:-:|:-:|:-:|
| `/connexion`, `/inscription` | ✅ | → `/home` | → `/home` | → `/home` |
| Catalogue `/livres`, `/livres/{id}` | ✅ | ✅ | ✅ | ✅ |
| `/home`, déconnexion | → connexion | ✅ | ✅ | ✅ |
| `/prets`, `/prets/{id}` | → connexion | ✅ **ses prêts seulement** | ✅ tous | ✅ tous |
| `/gestion/tableau-de-bord` | → connexion | 403 | ✅ | ✅ |
| `/gestion/livres/...` (ajout, modification, suppression) | → connexion | 403 | ✅ | ✅ |
| `/prets/nouveau`, `/prets/{id}/retour` | → connexion | 403 | ✅ | ✅ |
| `/adherent` | → connexion | 403 | ✅ | ✅ |
| `/gestion/adherents/{id}/supprimer` | → connexion | 403 | 403 | ✅ |

Règles métier liées aux rôles :

- **Adhérent** : la liste, la recherche et les suggestions de `/prets` sont filtrées sur ses propres prêts (`Pret::rechercher/compter/suggestionsRecherche(..., $idAdherent)`). Le détail du prêt d'un autre adhérent renvoie une 404.
- **Détail d'un livre** : l'historique des prêts (qui contient des noms d'adhérents) est réservé à la gestion. Le bouton « Enregistrer un prêt » n'apparaît que pour la gestion. Un adhérent voit « Vous empruntez déjà ce livre » s'il a un prêt en cours dessus.
- **Prêt** : le bibliothécaire enregistré sur le prêt est l'utilisateur connecté.
- **Inscription** : un nouveau compte est toujours `adherent`. Le rôle n'est jamais choisi par le formulaire.

### Utilisation dans le code

```php
// Contrôleur : injecter Auth
public function __construct(Engine $app, Auth $auth) { ... }

if ($this->auth->peutGerer()) { ... }
$id = $this->auth->id();
```

```php
// routes.php : protéger un groupe
$router->group('', function (Router $router) {
    $router->get('/gestion/...', [MonController::class, 'action']);
}, [GestionMiddleware::class]);
```

```php
// Vue : $role et $utilisateurConnecte sont toujours disponibles
<?php if (in_array($role, ['bibliothecaire', 'admin'], true)) { ?> ... <?php } ?>
```

Il ne faut plus passer `'role'` ni `'nonce'` à `render()` : `ContexteVueMiddleware` et `services.php` (`$app->view()->set('nonce', ...)`) les fournissent.

---

## 3. Module Tableau de bord

| Fichier | Contenu |
|---------|---------|
| `app/Model/Statistique.php` | `indicateurs()` : prêts en cours, prêts en retard, livres au catalogue, adhérents actifs. `pretsParMois()` : nombre de prêts sur les 12 derniers mois, mois vides compris |
| `app/Controller/DashboardController.php` | `index()` : charge les indicateurs et les données du graphique |
| `app/views/dashboard.php` | 4 cartes cliquables, date « Données au … », graphique en barres (Chart.js) |
| `public/assets/js/tableau-de-bord.js` | création du graphique |
| `app/config/routes.php` | `GET /gestion/tableau-de-bord` (bibliothécaire et admin) |

- **Mêmes règles que les listes** : les indicateurs utilisent les mêmes vues SQL (`v_prets`, `v_livres`) et les mêmes conditions que les listes filtrées. Le chiffre d'une carte est donc toujours égal au nombre de lignes de la liste qu'elle ouvre :
  - Prêts en cours → `/prets?statut=en cours` (retards compris)
  - Prêts en retard → `/prets?statut=en retard`
  - Livres au catalogue → `/livres`
  - Adhérents actifs → `/adherent`
- **Choix du graphique** : un graphique en **barres**, parce que l'on compare des quantités entre catégories, ici des mois.
- **Compatibilité CSP** : Chart.js est servi en local (`public/assets/js/chart.umd.min.js`). Les données sont passées dans un bloc `<script type="application/json">` qui n'est pas exécuté, donc aucun script inline sans nonce. Un tableau caché reprend les mêmes données pour les lecteurs d'écran.

---

## 4. Design

### Bootstrap 6 alpha remplacé par Bootstrap 5.3.3

Le projet embarquait **Bootstrap 6.0.0-alpha.1**. Or presque toutes les vues utilisent des classes Bootstrap 5 qui n'existent plus en v6 : `btn-primary`, `alert-info`, `table-dark`, `form-select`… Ces pages s'affichaient donc sans style. Les fichiers `public/assets/bootstrap/css/bootstrap.min.css` et `js/bootstrap.bundle.min.js` contiennent maintenant **Bootstrap 5.3.3**, la version stable. Les chemins sont inchangés.

### Thème (`public/assets/bootstrap/css/app.css`)

- Barre latérale bleu nuit, menu avec icônes, lien actif mis en évidence, bloc utilisateur (initiales, nom, rôle, bouton de déconnexion).
- Sur mobile, la barre latérale devient un menu escamotable (offcanvas) ouvert par un bouton dans la barre du haut.
- Cartes, tableaux, filtres, formulaires, badges et pagination harmonisés (couleurs, arrondis, ombres).
- Pages de connexion et d'inscription : formulaire centré et panneau visuel.
- Accueil selon le rôle : bandeau de bienvenue avec recherche dans le catalogue et raccourcis adaptés au rôle.
- Pages 403 et 404 stylées, dans le layout, avec le menu du rôle courant.
- Badge « En retard » calculé dans les listes et détails de prêts (prêt en cours dont la date de retour est dépassée).

### Fichiers de mise en page (`app/views/layouts/`)

| Fichier | Rôle |
|---------|------|
| `html-head.php` / `html-foot.php` | layout principal. `html-foot.php` ferme maintenant correctement `main`, `div`, `body` et `html` |
| `nav.php` | menu selon le rôle |
| `auth-head.php` / `auth-foot.php` | layout des pages de connexion et d'inscription |
| `icones.php` | fonction `icone('nom')` : icônes SVG en ligne, sans dépendance externe |

**Règle CSP** : pas d'attribut `style="..."` dans les vues, car la CSP (`style-src 'self'`) le bloque en production. Mettre les styles dans `app.css`.

---

## 5. Autres corrections

- **Page 404** : elle renvoyait le code HTTP 200, car la page était écrite avant l'envoi du code. Elle passe maintenant par `response()`, avec le menu de l'utilisateur connecté.
- **`$nonce`** n'était pas défini sur plusieurs pages (catalogue, formulaires), ce qui pouvait faire planter `html-foot.php`. Il est maintenant partagé avec toutes les vues.
- **Failles XSS** dans les anciennes vues de connexion et d'inscription : l'email et le message d'erreur étaient affichés sans échappement. Corrigé.
- **Recherche de l'accueil** : elle pointait vers `/catalogue?recherche=`, une route qui n'existe pas. Elle pointe maintenant vers `/livres?q=`.
- **`AdherentController::destroy`** redirigeait vers `/adherents`, qui n'existe pas. Il redirige maintenant vers `/adherent`.
- **`services.php`** : suppression de `use PDO;`, qui produisait un avertissement PHP à chaque requête.

Corrections faites plus tôt sur la même branche :

- **Formulaire d'ajout de livre** : le jeton anti double envoi passe par `FlashData`. L'ancien conflit entre `session_start()` et `flight\Session` faisait échouer l'envoi sans afficher d'erreur.
- **Filtre « En cours » de la liste des prêts** : il ne trouvait rien, à cause de `en_cours` (en base) contre `en cours` (dans le filtre). Corrigé, et la recherche accepte maintenant le nom complet de l'adhérent, avec une `datalist` de suggestions.

---

## 6. Tests et analyse statique

```bash
composer test      # 36 tests, tous verts
composer analyse   # PHPStan niveau 8
```

Nouveaux tests : `AuthTest`, `RoleMiddlewareTest`, `StatistiqueTest`, `DashboardControllerTest`, ainsi que des tests ajoutés à `PretTest`. `HomeControllerTest`, qui échouait avant, passe maintenant.

PHPStan : aucune nouvelle erreur. Le total passe de 163 à 146. Les erreurs restantes sont antérieures : types de tableaux manquants, variables de vue « might not be defined » dans les anciennes vues, etc.

---

## 7. Points ouverts

- **Fuseau horaire** : `config.php` est en `UTC`, donc « Données au … » affiche l'heure UTC (3 h de moins qu'à Madagascar). Pour changer : `php runway config:set app.timezone Indian/Antananarivo`. Attention, les dates écrites par SQLite (`CURRENT_TIMESTAMP`) restent en UTC.
- **Page Adhérents** (`app/views/adherent/index.php`) : toujours une page de démonstration. Elle est maintenant dans le layout et protégée.
- **Liens retirés du menu** : « Comptes » et « Profil » n'existent pas encore. Les remettre dans `nav.php` quand les pages seront prêtes.
- **`$_SESSION`** : il n'est utilisé que dans `Auth` et `FlashData`, comme déjà le cas pour `FlashData`. `AGENTS.md` demande normalement de ne pas utiliser de superglobales en dehors du démarrage de l'application. Si l'équipe veut appliquer strictement cette règle, ces deux classes sont les seules à adapter.
