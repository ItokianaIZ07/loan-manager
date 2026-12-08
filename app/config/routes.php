<?php

use app\controllers\AuthController;
use App\Controllers\DashboardController;
use app\controllers\EquipmentController;
use app\controllers\LoanController;
use app\controllers\UserController;
use app\controllers\RequestController;
use app\controllers\ReturnController;
use app\middlewares\SecurityHeadersMiddleware;
use app\services\Access;
use app\services\AuthGuard;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function (Router $router) use ($app) {
    $db = Flight::db();

    // =========================================================================
    // Authentification
    // =========================================================================
    $router->get('/', function () use ($app, $db) {
        if (AuthGuard::currentUser($db, false)) {
            $app->redirect('/dashboard');
            return;
        }
        (new AuthController($app, $db))->login();
    });

    $router->get('/login', function () use ($app, $db) {
        if (AuthGuard::currentUser($db, false)) {
            $app->redirect('/dashboard');
            return;
        }
        $app->redirect('/');
    });

    $router->post('/login', function () use ($app, $db) {
        AuthGuard::startSession();
        (new AuthController($app, $db))->authenticate();
    });

    $router->get('/register', function () use ($app, $db) {
        (new AuthController($app, $db))->register();
    });

    $router->post('/register', function () use ($app, $db) {
        (new AuthController($app, $db))->store();
    });

    $router->post('/logout', function () use ($app, $db) {
        AuthGuard::requireAuth($db);
        (new AuthController($app, $db))->logout();
    });

    // =========================================================================
    // Tableaux de bord
    // =========================================================================
    // Tout utilisateur connecté (un responsable est envoyé vers son espace admin)
    $router->get('/dashboard', function () use ($app, $db) {
        $user = AuthGuard::requireAuth($db);
        if (Access::isStaff($user)) {
            $app->redirect('/admin/dashboard');
            return;
        }
        (new DashboardController($app, $db))->index();
    });

    // Responsable matériel + admin
    $router->get('/admin/dashboard', function () use ($app, $db) {
        AuthGuard::requireStaff($db);
        (new DashboardController($app, $db))->admin();
    });

    // =========================================================================
    // Utilisateurs (ADMIN uniquement)
    // =========================================================================
    $router->group('/users', function (Router $router) use ($app, $db) {
        $router->get('', function () use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMIN');
            (new UserController($app, $db))->index();
        });

        $router->get('/create', function () use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMIN');
            (new UserController($app, $db))->createForm();
        });

        $router->post('', function () use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMIN');
            (new UserController($app, $db))->store();
        });

        $router->get('/@id:[0-9]+', function (string $id) use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMIN');
            (new UserController($app, $db))->show((int) $id);
        });

        $router->get('/@id:[0-9]+/edit', function (string $id) use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMIN');
            (new UserController($app, $db))->editForm((int) $id);
        });

        $router->post('/@id:[0-9]+/update', function (string $id) use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMIN');
            (new UserController($app, $db))->update((int) $id);
        });

        $router->post('/@id:[0-9]+/delete', function (string $id) use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMIN');
            (new UserController($app, $db))->delete((int) $id);
        });
    });

    // =========================================================================
    // Matériels (lecture : tout connecté ; gestion : responsable + admin)
    // =========================================================================
    $router->group('/equipments', function (Router $router) use ($app, $db) {
        // Catalogue
        $router->get('', function () use ($app, $db) {
            AuthGuard::requireAuth($db);
            (new EquipmentController($app, $db))->index();
        });

        $router->get('/create', function () use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new EquipmentController($app, $db))->createForm();
        });

        $router->post('', function () use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new EquipmentController($app, $db))->store();
        });

        // Fiche détail
        $router->get('/@id:[0-9]+', function (string $id) use ($app, $db) {
            AuthGuard::requireAuth($db);
            (new EquipmentController($app, $db))->show((int) $id);
        });

        // Exemplaires physiques d'un équipement
        $router->get('/@id:[0-9]+/units', function (string $id) use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new EquipmentController($app, $db))->units((int) $id);
        });

        $router->get('/@id:[0-9]+/edit', function (string $id) use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new EquipmentController($app, $db))->editForm((int) $id);
        });

        $router->post('/@id:[0-9]+/update', function (string $id) use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new EquipmentController($app, $db))->update((int) $id);
        });

        $router->post('/@id:[0-9]+/archive', function (string $id) use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new EquipmentController($app, $db))->archive((int) $id);
        });

        $router->post('/@id:[0-9]+/restore', function (string $id) use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new EquipmentController($app, $db))->restore((int) $id);
        });
    });

    // Inventaire global de tous les exemplaires (menu admin)
    $router->get('/admin/units', function () use ($app, $db) {
        AuthGuard::requireStaff($db);
        (new EquipmentController($app, $db))->units();
    });

    // =========================================================================
    // Demandes de prêt (côté utilisateur)
    // =========================================================================
    $router->group('/requests', function (Router $router) use ($app, $db) {
        $router->get('', function () use ($app, $db) {
            AuthGuard::requireAuth($db);
            (new RequestController($app, $db))->index();
        });

        $router->get('/create', function () use ($app, $db) {
            AuthGuard::requireAuth($db);
            (new RequestController($app, $db))->create();
        });

        $router->post('', function () use ($app, $db) {
            AuthGuard::requireAuth($db);
            (new RequestController($app, $db))->store();
        });

        // Propriétaire ou responsable (vérifié dans le contrôleur)
        $router->get('/@id:[0-9]+', function (string $id) use ($app, $db) {
            AuthGuard::requireAuth($db);
            (new RequestController($app, $db))->show((int) $id);
        });
    });

    // =========================================================================
    // Demandes de prêt (côté responsable : traitement)
    // =========================================================================
    $router->group('/admin/requests', function (Router $router) use ($app, $db) {
        $router->get('', function () use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new RequestController($app, $db))->review();
        });

        // Accepter (crée le prêt) / refuser
        $router->post('/@id:[0-9]+/decision', function (string $id) use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new RequestController($app, $db))->decision((int) $id);
        });
    });

    // =========================================================================
    // Emprunts (utilisateur : les siens ; responsable : tous)
    // =========================================================================
    $router->group('/loans', function (Router $router) use ($app, $db) {
        $router->get('', function () use ($app, $db) {
            AuthGuard::requireAuth($db);
            (new LoanController($app, $db))->index();
        });

        $router->get('/@id:[0-9]+', function (string $id) use ($app, $db) {
            AuthGuard::requireAuth($db);
            (new LoanController($app, $db))->show((int) $id);
        });
    });

    // =========================================================================
    // Retours de matériel (responsable + admin)
    // =========================================================================
    $router->group('/admin/returns', function (Router $router) use ($app, $db) {
        $router->get('', function () use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new ReturnController($app, $db))->index();
        });

        $router->get('/create', function () use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new ReturnController($app, $db))->create();
        });

        $router->post('', function () use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new ReturnController($app, $db))->store();
        });
    });

    // =========================================================================
    // Page introuvable
    // =========================================================================
    $app->map('notFound', function () use ($app) {
        $app->response()->status(404);
        render_page('errors/404.php', ['title' => 'Page introuvable'], 'layouts/auth.php');
    });

}, [SecurityHeadersMiddleware::class]);