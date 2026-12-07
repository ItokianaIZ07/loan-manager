<?php
declare(strict_types=1);
namespace App\Controllers;

use app\models\UserModel;
use Exception;
use Flight;
use flight\Engine;
use PDO;

class AuthController
{
    private PDO $db;
    private Engine $app;

    public function __construct($app, $db){
        $this->db = $db;
        $this->app = $app;
    }
    public function login(): void
    {
        render_page('auth/login.php', ['title' => 'Connexion'], 'layouts/auth.php');
    }

    public function authenticate(): void
    {
        try{
            $email = $_POST["email"];
            $password = $_POST["password"];
            
            
            $model = new UserModel($this->db);
            
            $user = $model->verifyCredentials($email, $password);

            if($user == null){
                $this->app->redirect('/');
                return;
            }

            $_SESSION['user'] = $user;
    
            $this->app->redirect('/dashboard');
        }catch(Exception $e){
            throw $e;
        }

    }

    public function register(): void
    {
        render_page('auth/register.php', ['title' => 'Créer un compte'], 'layouts/auth.php');
    }

    public function store(): void
    {
        // TODO : valider les champs, hasher le mot de passe et insérer dans SQLite.
        $this->app->redirect('/login');
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
        $this->app->redirect('/login');
    }
}
