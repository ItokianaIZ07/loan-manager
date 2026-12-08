<?php

use app\controllers\AuthController;
use App\Controllers\DashboardController;
use app\controllers\EquipmentController;
use app\controllers\LoanController;
use App\Controllers\RequestController;
use App\Controllers\ReturnController;
use app\controllers\UserController;
use app\middlewares\SecurityHeadersMiddleware;
use app\services\AuthGuard;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function (Router $router) use ($app) {
    $db = Flight::db();
    
    $router->get('/', function () use ($app, $db) {
        $user = AuthGuard::currentUser($db, false);
        if ($user) {
            $app->redirect('/dashboard');
            return;
        }
        $controller = new AuthController($app, $db);
        $controller->login();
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
        $controller = new AuthController($app, $db);
        $controller->register();
    });

    $router->post('/register', function () use ($app, $db) {
        $controller = new AuthController($app, $db);
        $controller->store();
    });

    $router->post('/logout', function () use ($app, $db) {
        AuthGuard::requireAuth($db);
        $controller = new AuthController($app, $db);
        $controller->logout();
    });

    // =========================================================================
    // Tableau de bord (tout utilisateur connecté)
    // =========================================================================
    $router->get('/dashboard', function () use ($app, $db) {
        AuthGuard::requireAuth($db);
        $controller = new DashboardController($app, $db);
        $controller->index();
    });

    // =========================================================================
    // CRUD Personnes / Utilisateurs (gestion réservée à l'admin)
    // =========================================================================
    $router->group('/users', function (Router $router) use ($app, $db) {
        // Liste des personnes
        $router->get('', function () use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'admin');
            (new UserController($app, $db))->index($user);
        });

        // Formulaire création d'une personne
        $router->get('/create', function () use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'admin');
            (new UserController($app, $db))->createForm($user);
        });

        // Enregistrement d'une nouvelle personne
        $router->post('', function () use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'admin');
            (new UserController($app, $db))->store($user);
        });

        // Détail d'une personne
        $router->get('/@id:[0-9]+', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'admin');
            (new UserController($app, $db))->show((int) $id, $user);
        });

        // Formulaire modification d'une personne
        $router->get('/@id:[0-9]+/edit', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'admin');
            (new UserController($app, $db))->editForm((int) $id, $user);
        });

        // Mise à jour d'une personne (POST pour compatibilité formulaires HTML standards)
        $router->post('/@id:[0-9]+/update', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'admin');
            (new UserController($app, $db))->update((int) $id, $user);
        });

        // Suppression d'une personne
        $router->post('/@id:[0-9]+/delete', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'admin');
            (new UserController($app, $db))->delete((int) $id, $user);
        });
    });

    // =========================================================================
    // CRUD Matériels (lecture pour connectés, création/édition/archivage admin)
    // =========================================================================
    $router->group('/equipments', function (Router $router) use ($app, $db) {
        // Catalogue / Liste paginée, filtrée et triée
        $router->get('', function () use ($app, $db) {
            $user = AuthGuard::requireAuth($db);
            (new EquipmentController($app, $db))->index($user);
        });

        // Formulaire d'ajout d'un matériel (admin)
        $router->get('/create', function () use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new EquipmentController($app, $db))->create();
        });

        // Création d'un matériel (admin)
        $router->post('/create', function () use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'ADMINISTRATEUR');
            (new EquipmentController($app, $db))->store();
        });

        // Fiche détail d'un matériel + historique des prêts
        $router->get('/@id:[0-9]+', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireAuth($db);
            (new EquipmentController($app, $db))->show((int) $id, $user);
        });

        // Formulaire de modification d'un matériel (admin)
        $router->get('/@id:[0-9]+/edit', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'admin');
            (new EquipmentController($app, $db))->editForm((int) $id, $user);
        });

        // Mise à jour d'un matériel (admin)
        $router->post('/@id:[0-9]+/update', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'admin');
            (new EquipmentController($app, $db))->update((int) $id, $user);
        });

        // Archivage logique d'un matériel (admin)
        $router->post('/@id:[0-9]+/archive', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'admin');
            (new EquipmentController($app, $db))->archive((int) $id, $user);
        });

        // Restauration d'un matériel archivé (admin)
        $router->post('/@id:[0-9]+/restore', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireRole($db, 'admin');
            (new EquipmentController($app, $db))->restore((int) $id, $user);
        });
    });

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

    $router->group('/admin/returns', function (Router $router) use ($app, $db) {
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

    $app->map('notFound', function() use ($app){
        $app->response()->status(404);
        render_page('errors/404.php', ['title' => 'Page introuvable'], 'layouts/auth.php');
    });

}, [SecurityHeadersMiddleware::class]);