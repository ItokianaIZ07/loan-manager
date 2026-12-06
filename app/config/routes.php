<?php

use app\controllers\FormationController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {

    // $router->get('/', [ UserController::class, 'getTrajets' ]);
    // $router->get('/', function() use($app){
    //     $app->render('login', []);
    // });

    // $router->post('/register', function() use($app){
    //     $username = $_POST["username"];
    //     $email = $_POST["email"];
    //     $password = $_POST["password"];
    //     $confirm = $_POST["confirm_password"];
    //     if($confirm !== $password){
    //         $app->redirect("/");
    //     }
    //     $server_response = UserController::addUser($username,$email,$password);
    //     if($server_response == "ok"){
    //         $id = UserController::getIdOf($username)[0]["id"];
    //         var_dump($id);
    //         $app->redirect("/messages/$id");
    //     }else{  
    //         $app->redirect("/");
    //     }
    // });
    
    // $router->get('/messages/@id', function($id) use ($app){
    //     $listUsers = UserController::getUsers();
    //     $app->render('messages', [
    //         "id"=>$id,
    //         "users"=>$listUsers
    //     ]);
    // });
    $router->get('/', function() use ($app){
        $app->render("index");
    });

    $router->group('/api', function() use ($router, $app) {
        $router->get('/formations', function() use($app){
            FormationController::findAll();
        });
        $router->post('/formations', function(){
            FormationController::save(file_get_contents("php://input"));
        });
    });

})/*, [ SecurityHeadersMiddleware::class ])*/;