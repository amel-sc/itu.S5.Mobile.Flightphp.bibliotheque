<?php

/**
 * Application routes.
 *
 * Niveaux d'accès (voir ROLES_ET_DESIGN.md) :
 *   public    : tout le monde (visiteur compris)
 *   connecté  : AuthMiddleware      -> sinon redirection /connexion
 *   gestion   : GestionMiddleware   -> bibliothécaire + admin, sinon 403
 *   admin     : AdminMiddleware     -> admin, sinon 403
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 * @var \Dice\Dice $container (défini dans services.php)
 */

use App\Controller\AdherentController;
use App\Controller\AuditLogController;
use App\Controller\CorbeilleController;
use App\Controller\UtilisateurController;
use App\Controller\PasswordController;
use App\Controller\EmailController;
use App\Controller\AuthController;
use App\Controller\DashboardController;
use App\Controller\HomeController;
use App\Controller\LivreController;
use App\Controller\PretController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\ContexteVueMiddleware;
use App\Middleware\GestionMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

// Page 404 commune (dans le layout, avec le menu du rôle courant).
// Passe par response() : un echo direct partirait avec le code 200.
$app->map('notFound', function () use ($app, $container) {
    // Aucune route trouvée => les middlewares n'ont pas tourné : contexte des vues
    /** @var ContexteVueMiddleware $contexte */
    $contexte = $container->create(ContexteVueMiddleware::class);
    $contexte->before([]);

    $page = $app->view()->fetch('erreurs/404', [
        'titre' => 'Page introuvable',
    ]);

    // Pas de send() ici : Flight envoie la réponse à la fin de la requête
    // (un send() depuis un contrôleur serait capturé par le tampon de la route)
    $reponse = $app->response();
    $reponse->clearBody();
    $reponse->status(404);
    $reponse->write($page);
});

$router->group('', function (Router $router) use ($app) {

    // =====================================
    // PUBLIC
    // =====================================

    $router->get('/', function () use ($app) {
        $app->redirect('/home');
    });

    // Connexion / inscription (redirigent vers /home si déjà connecté)
    $router->get('/connexion', [AuthController::class, 'afficherConnexion']);
    $router->post('/connexion', [AuthController::class, 'connexion']);
    $router->get('/inscription', [AuthController::class, 'afficherInscription']);
    $router->post('/inscription', [AuthController::class, 'inscription']);

    // Catalogue
    $router->get('/livres', [LivreController::class, 'index']);
    $router->get('/livres/@id:[0-9]+', [LivreController::class, 'show']);

    // =====================================
    // CONNECTÉ (tous les rôles)
    // =====================================

    $router->group('', function (Router $router) {
        $router->get('/home', [HomeController::class, 'index']);
        $router->post('/deconnexion', [AuthController::class, 'deconnexion']);
        // utilisateur
        $router->group('/profil', function (Router $router) {
            $router->get('', [UtilisateurController::class, 'index']);
            $router->get('/form', [UtilisateurController::class, 'form']);
            $router->post('/form', [UtilisateurController::class, 'formControl']);
            $router->get('/form/mdp', [UtilisateurController::class, 'formMdp']);
            $router->post('/form/mdp', [UtilisateurController::class, 'formMdpControl']);
        });

        // Liste et détail : un adhérent ne voit que ses propres prêts
        $router->get('/prets', [PretController::class, 'index']);
        $router->get('/prets/@id:[0-9]+', [PretController::class, 'show']);
    }, [AuthMiddleware::class]);


    // =====================================
    // GESTION (bibliothécaire + admin)
    // =====================================

    $router->group('', function (Router $router) {
        // Tableau de bord
        $router->get('/gestion/tableau-de-bord', [DashboardController::class, 'index']);

        // Livres
        $router->get('/gestion/livres/nouveau', [LivreController::class, 'create']);
        $router->post('/gestion/livres/nouveau', [LivreController::class, 'store']);
        $router->get('/gestion/livres/@id:[0-9]+/modifier', [LivreController::class, 'edit']);
        $router->post('/gestion/livres/@id:[0-9]+/modifier', [LivreController::class, 'update']);
        $router->post('/gestion/livres/@id:[0-9]+/supprimer', [LivreController::class, 'destroy']);

        // Prêts
        $router->get('/prets/nouveau', [PretController::class, 'create']);
        $router->post('/prets/nouveau', [PretController::class, 'store']);
        $router->post('/prets/@id:[0-9]+/retour', [PretController::class, 'retourner']);

        // Corbeille : écran + restauration d'un livre
        // (utilisateurs et suppression définitive : groupe ADMIN ci-dessous)
        $router->get('/corbeille', [CorbeilleController::class, 'index']);
        $router->post('/corbeille/livres/@id:[0-9]+/restaurer', [CorbeilleController::class, 'restaurerLivre']);

    }, [GestionMiddleware::class]);

    // =====================================
    // ADMIN
    // =====================================

    $router->group('', function (Router $router) {
        // user
        $router->get('/user', [UtilisateurController::class, 'users']);
        $router->get('/user/@id:[0-9]+', [UtilisateurController::class, 'userDetail']);
        $router->post('/user/@id:[0-9]+/delete', [UtilisateurController::class, 'userDelete']);
        $router->post('/user/@id:[0-9]+/restore', [UtilisateurController::class, 'userRestore']);
        $router->get('/user/form', [UtilisateurController::class, 'userForm']);
        $router->post('/user/form', [UtilisateurController::class, 'userFormControl']);
        // $router->post('/gestion/adherents/@id:[0-9]+/supprimer', [AdherentController::class, 'destroy']);

        // Journal des actions (audit)
        $router->get('/admin/journal', [AuditLogController::class, 'index']);

        // Corbeille : restauration d'un utilisateur, suppressions définitives
        $router->post('/corbeille/utilisateurs/@id:[0-9]+/restaurer', [CorbeilleController::class, 'restaurerUtilisateur']);
        $router->post('/corbeille/livres/@id:[0-9]+/supprimer', [CorbeilleController::class, 'supprimerLivre']);
        $router->post('/corbeille/utilisateurs/@id:[0-9]+/supprimer', [CorbeilleController::class, 'supprimerUtilisateur']);
    }, [AdminMiddleware::class]);

    // =====================================
    // PASSWORD
    // =====================================
    $router->group('/password', function (Router $router) {
        $router->get('', [PasswordController::class, 'index']);
        $router->post('', [PasswordController::class, 'indexControl']);

        // Formulaire de modification
        $router->get('/form', [PasswordController::class, 'form']);
        $router->post('/form', [PasswordController::class, 'formControl']);
    });

    // =====================================
    // EMAIL
    // =====================================
    $router->group('/email', function (Router $router) {
        $router->get('/verify', [EmailController::class, 'verify']);
        $router->post('/ask-token', [EmailController::class, 'askEmailToken']);
    });

}, [SecurityHeadersMiddleware::class, ContexteVueMiddleware::class]);
