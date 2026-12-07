<?php
declare(strict_types=1);
namespace App\Controllers;

class AuthController
{
    public function login(): void
    {
        render_page('auth/login.php', ['title' => 'Connexion'], 'layouts/auth.php');
    }

    public function authenticate(): void
    {
        // TODO : vérifier l'utilisateur avec password_verify() et créer la session.
        $_SESSION['user'] = [
            'id' => 1, 'first_name' => 'Utilisateur', 'last_name' => 'Démo',
            'email' => $_POST['email'] ?? '', 'role' => 'ETUDIANT'
        ];
        Flight::redirect('/dashboard');
    }

    public function register(): void
    {
        render_page('auth/register.php', ['title' => 'Créer un compte'], 'layouts/auth.php');
    }

    public function store(): void
    {
        // TODO : valider les champs, hasher le mot de passe et insérer dans SQLite.
        Flight::redirect('/login');
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
        Flight::redirect('/login');
    }
}
