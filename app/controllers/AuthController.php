<?php
declare(strict_types=1);
namespace App\Controllers;

use app\models\UserModel;
use flight\Engine;
use PDO;

class AuthController
{
    private PDO $db;
    private Engine $app;

    public function __construct($app, $db){
        $this->db = $db;
        $this->app = $app;
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }
    public function login(): void
    {
        $formState = $this->consumeFormState('auth:login');
        render_page('auth/login.php', [
            'title' => 'Connexion',
            'oldInput' => $formState['data'],
            'errors' => $formState['errors'],
        ], 'layouts/auth.php');
    }

    public function authenticate(): void
    {
        $email = \is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $password = \is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $errors = [];

        if ($email === '') {
            $errors['email'] = 'Saisissez votre adresse e-mail ou nom d’utilisateur.';
        }
        if ($password === '') {
            $errors['password'] = 'Saisissez votre mot de passe.';
        }
        if ($errors === []) {
            $user = (new UserModel($this->db))->verifyCredentials($email, $password);
            if ($user === null) {
                $errors['password'] = 'Identifiant ou mot de passe incorrect.';
            } else {
                $_SESSION['user'] = $user;
                $this->app->redirect('/dashboard');
                return;
            }
        }

        $this->saveFormState('auth:login', ['email' => $email], $errors);
        $this->app->redirect('/');
    }

    public function register(): void
    {
        $formState = $this->consumeFormState('auth:register');
        render_page('auth/register.php', [
            'title' => 'Créer un compte',
            'oldInput' => $formState['data'],
            'errors' => $formState['errors'],
        ], 'layouts/auth.php');
    }

    public function store(): void
    {
        $input = [
            'username' => \is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '',
            'first_name' => \is_string($_POST['first_name'] ?? null) ? trim($_POST['first_name']) : '',
            'last_name' => \is_string($_POST['last_name'] ?? null) ? trim($_POST['last_name']) : '',
            'email' => \is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '',
            'student_number' => \is_string($_POST['student_number'] ?? null) ? trim($_POST['student_number']) : '',
        ];
        $password = \is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmation = \is_string($_POST['password_confirmation'] ?? null)
            ? $_POST['password_confirmation']
            : '';
        $errors = [];
        $model = new UserModel($this->db);

        if ($input['username'] === '' || strlen($input['username']) > 50) {
            $errors['username'] = 'Le nom d’utilisateur est obligatoire (50 caractères maximum).';
        } elseif ($model->existsByUsername($input['username'])) {
            $errors['username'] = 'Ce nom d’utilisateur existe déjà.';
        }
        if ($input['first_name'] === '' || strlen($input['first_name']) > 100) {
            $errors['first_name'] = 'Le prénom est obligatoire (100 caractères maximum).';
        }
        if ($input['last_name'] === '' || strlen($input['last_name']) > 100) {
            $errors['last_name'] = 'Le nom est obligatoire (100 caractères maximum).';
        }
        if (strlen($input['email']) > 254 || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide (254 caractères maximum).';
        } elseif ($model->existsByEmail($input['email'])) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if (strlen($input['student_number']) > 50) {
            $errors['student_number'] = 'Le numéro étudiant ne peut pas dépasser 50 caractères.';
        } elseif ($input['student_number'] !== '' && $model->existsByStudentNumber($input['student_number'])) {
            $errors['student_number'] = 'Ce numéro étudiant est déjà utilisé.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $confirmation) {
            $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            $this->saveFormState('auth:register', $input, $errors);
            $this->app->redirect('/register');
            return;
        }

        $created = $model->save(
            $input['username'],
            $input['email'],
            $password,
            $input['first_name'],
            $input['last_name'],
            null,
            $input['student_number'] !== '' ? $input['student_number'] : null
        );
        if ($created === false) {
            $this->saveFormState('auth:register', $input, [
                'form' => 'Le compte n’a pas pu être créé. Vérifiez les informations et réessayez.',
            ]);
            $this->app->redirect('/register');
            return;
        }

        $_SESSION['flash_success'] = 'Votre compte a été créé. Vous pouvez maintenant vous connecter.';
        $this->app->redirect('/');
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
        $this->app->redirect('/login');
    }

    private function saveFormState(string $key, array $data, array $errors): void
    {
        $_SESSION['auth_form_state'][$key] = ['data' => $data, 'errors' => $errors];
    }

    private function consumeFormState(string $key): array
    {
        $state = $_SESSION['auth_form_state'][$key] ?? ['data' => [], 'errors' => []];
        unset($_SESSION['auth_form_state'][$key]);
        return $state;
    }
}
