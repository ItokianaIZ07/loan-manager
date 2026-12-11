<?php

use app\controllers\AuthController;
use App\Controllers\DashboardController;
use app\controllers\EquipmentController;
use app\controllers\LoanController;
use App\Controllers\ManagementController;
use App\Controllers\ProfileController;
use App\Controllers\RequestController;
use App\Controllers\ReturnController;
use app\controllers\UserController;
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
        // session_start();
        $controller = new AuthController($app, $db);
        $controller->authenticate();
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
        if (!$user) {
            $app->redirect('/login');
            return;
        }
        $dashboardController = new DashboardController($app, $db);
        if ((int) $user['id_role'] === 4) {
            $dashboardController->admin();
        } else {
            $dashboardController->index();
        }
    });

    // =========================================================================
    // Profil personnel (tout utilisateur connecté)
    // =========================================================================
    $router->get('/profile', function () use ($db) {
        $user = AuthGuard::requireAuth($db);
        (new ProfileController($db))->edit($user);
    });

    $router->post('/profile', function () use ($db) {
        $user = AuthGuard::requireAuth($db);
        (new ProfileController($db))->update($user);
    });

    $router->post('/profile/password', function () use ($db) {
        $user = AuthGuard::requireAuth($db);
        (new ProfileController($db))->updatePassword($user);
    });

    // Responsable matériel + admin
    // $router->get('/dashboard', function () use ($app, $db) {
    //     AuthGuard::requireAuth($db);
    //     (new DashboardController($app, $db))->index();
    // });

    // =========================================================================
    // Utilisateurs (ADMINISTRATEUR uniquement)
    // =========================================================================
    $router->group('/users', function (Router $router) use ($app, $db) {
        $router->get('', function () use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new UserController($app, $db))->index();
        });

        $router->get('/create', function () use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new UserController($app, $db))->createForm();
        });

        $router->post('', function () use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new UserController($app, $db))->store();
        });

        $router->get('/@id:[0-9]+', function (string $id) use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new UserController($app, $db))->show((int) $id);
        });

        $router->get('/@id:[0-9]+/edit', function (string $id) use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new UserController($app, $db))->editForm((int) $id);
        });

        $router->post('/@id:[0-9]+/update', function (string $id) use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new UserController($app, $db))->update((int) $id);
        });

        $router->post('/@id:[0-9]+/delete', function (string $id) use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMINISTRATEUR');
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
            $user = AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new EquipmentController($app, $db))->create();
        });

        // Création d'un matériel (admin)
        $router->post('/create', function () use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'ADMINISTRATEUR');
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

        $router->post('/@id:[0-9]+/units', function (string $id) use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new EquipmentController($app, $db))->addUnits((int) $id);
        });

        $router->post('/@id:[0-9]+/stock', function (string $id) use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new EquipmentController($app, $db))->adjustStock((int) $id);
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

        $router->post('/@id:[0-9]+/delete-permanently', function (string $id) use ($app, $db) {
            AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new EquipmentController($app, $db))->deletePermanently((int) $id);
        });
    });

    // // Inventaire global de tous les exemplaires (menu admin)
    // $router->get('/units', function () use ($app, $db) {
    //     AuthGuard::requireStaff($db);
    //     (new EquipmentController($app, $db))->units();
    // });

    // =========================================================================
    // Demandes de prêt (tout utilisateur connecté) et traitement administrateur
    // =========================================================================
    $router->group('/requests', function (Router $router) use ($app, $db) {
        $router->get('', function () use ($app, $db) {
            $user = AuthGuard::requireAuth($db);
            (new RequestController($app, $db))->index($user);
        });

        $router->get('/create', function () use ($app, $db) {
            $user = AuthGuard::requireAuth($db);
            (new RequestController($app, $db))->create($user);
        });

        $router->post('', function () use ($app, $db) {
            $user = AuthGuard::requireAuth($db);
            (new RequestController($app, $db))->store($user);
        });

        $router->get('/@id:[0-9]+', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireAuth($db);
            (new RequestController($app, $db))->show((int) $id, $user);
        });
        $router->post('/@id:[0-9]+/cancel', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireAuth($db);
            (new RequestController($app, $db))->cancel((int) $id, $user);
        });

        $router->get('/manage', function () use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new RequestController($app, $db))->review($user);
        });
        $router->post('/@id:[0-9]+/decision', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new RequestController($app, $db))->decision((int) $id, $user);
        });
    });



    // =========================================================================
    // Prêts et retours
    // =========================================================================
    $router->group('/loans', function (Router $router) use ($app, $db) {
        $router->get('', function () use ($app, $db) {
            $user = AuthGuard::requireAuth($db);
            (new LoanController($app, $db))->index($user);
        });

        $router->get('/create', function () use ($app, $db) {
            AuthGuard::requireAuth($db);
            (new LoanController($app, $db))->createForm();
        });

        $router->get('/@id:[0-9]+', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireAuth($db);
            (new LoanController($app, $db))->show((int) $id, $user);
        });

        $router->post('/@id:[0-9]+/update', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireAuth($db);
            (new LoanController($app, $db))->updateDueDate((int) $id, $user);
        });
    });

    $router->group('/returns', function (Router $router) use ($app, $db) {
        $router->get('', function () use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new ReturnController($app, $db))->index($user);
        });

        $router->get('/create', function () use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new ReturnController($app, $db))->create($user);
        });

        $router->post('', function () use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new ReturnController($app, $db))->store($user);
        });
    });

    // =========================================================================
    // Corrections des données métier (responsable matériel + admin)
    // =========================================================================
    $router->group('/management', function (Router $router) use ($app, $db) {
        $router->get('', function () use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new ManagementController($app, $db))->index();
        });

        $router->get('/@entity', function (string $entity) use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new ManagementController($app, $db))->records($entity);
        });

        $router->get('/@entity/@id:[0-9]+/edit', function (string $entity, string $id) use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new ManagementController($app, $db))->editForm($entity, (int) $id);
        });

        $router->post('/@entity/@id:[0-9]+/update', function (string $entity, string $id) use ($app, $db) {
            AuthGuard::requireStaff($db);
            (new ManagementController($app, $db))->update($entity, (int) $id);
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