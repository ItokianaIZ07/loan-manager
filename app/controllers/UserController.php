<?php

declare(strict_types=1);

namespace App\Controllers;

use app\models\DepartmentModel;
use app\models\UserModel;
use app\models\RoleModel;
use Flight;
use PDO;
use flight\Engine;
use \app\services\AuthGuard;

class UserController
{
    private Engine $app;
    private PDO $db;
    private UserModel $userModel;
    private RoleModel $roleModel;
    private DepartmentModel $departmentModel;
    private array $currentUser;

    public function __construct($app, $db)
    {
        $this->db = $db;
        $this->app = $app;
        $this->userModel = new UserModel($db);
        $this->roleModel = new RoleModel($db);
        $this->departmentModel = new DepartmentModel($db);
        $this->currentUser = AuthGuard::currentUser($this->db, true);
        
    }
    public function index(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $perPage = (int) ($_GET['per_page'] ?? 10);

        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'role_id' => $_GET['role_id'] ?? '',
            'department_id' => $_GET['department_id'] ?? '',
            'is_active' => $_GET['is_active'] ?? ''
        ];

        // Récupération des utilisateurs paginés
        $result = $this->userModel->getPaginated(
            $filters,
            $page,
            $perPage
        );

        // Récupération des options des filtres
        $roles = $this->roleModel->getAll();
        $departments = $this->departmentModel->getAll();

        render_page('users/index.php', [
            'title' => 'Utilisateurs',
            'pageHeading' => 'Utilisateurs',
            'currentUser' => $this->currentUser,

            'users' => $result['users'],
            'total' => $result['total'],
            'page' => $result['page'],
            'perPage' => $result['perPage'],
            'totalPages' => $result['totalPages'],

            'filters' => $filters,
            'roles' => $roles,
            'departments' => $departments
        ]);
    }


    public function createForm(): void
    {
        $roles = $this->roleModel->getAll();
        $departments = $this->departmentModel->getAll();
        $formState = $this->consumeFormState('user:create');

        render_page('users/create.php', [
            'title' => 'Ajouter un utilisateur',
            'roles' => $roles,
            'departments' => $departments,
            'pageHeading' => 'Nouvel utilisateur',
            'currentUser' => $this->currentUser,
            'oldInput' => $formState['data'],
            'errors' => $formState['errors'],
        ], 'layouts/admin.php');
    }

    public function store(): void
    {
        $input = $this->accountFormInput();
        $password = $this->postPassword('password');
        $confirmation = $this->postPassword('password_confirmation');
        $errors = $this->validateAccountInput($input, true, $password, $confirmation);
        if ($errors !== []) {
            $this->redirectWithFormErrors('user:create', '/users/create', $input, $errors);
            return;
        }
        $result = $this->userModel->save(
            $input['username'],
            $input['email'],
            $password,
            $input['first_name'],
            $input['last_name'],
            $input['phone'] !== '' ? $input['phone'] : null,
            $input['student_number'] !== '' ? $input['student_number'] : null,
            (int) $input['id_role'],
            $input['id_department'] !== '' ? (int) $input['id_department'] : null,
            $input['is_active'] === '1'
        );

        if ($result === false) {
            $this->redirectWithFormErrors('user:create', '/users/create', $input, [
                'form' => 'Impossible de créer cet utilisateur. Vérifiez les informations et réessayez.',
            ]);
            return;
        }

        $_SESSION['flash_success'] = 'Le compte a été créé.';
        Flight::redirect('/users');
    }

    public function show(int $id): void
    {
        $currentUser = AuthGuard::currentUser($this->db, true);
        $user = $this->userModel->getById($id);

        if ($user === null) {
            Flight::halt(404, 'Utilisateur introuvable.');
            return;
        }

        render_page('users/show.php', [
            'title' => 'Profil utilisateur',
            'pageHeading' => 'Profil utilisateur',
            'currentUser' => $currentUser,
            'user' => $user
        ]);
    }

    public function editForm(int $id): void
    {
        $user = $this->userModel->getById($id);

        if ($user === null) {
            Flight::halt(404, 'Utilisateur introuvable.');
            return;
        }

        $formState = $this->consumeFormState('user:edit:' . $id);
        render_page('users/edit.php', [
            'title' => 'Modifier un utilisateur',
            'pageHeading' => 'Modification utilisateur',
            'currentUser' => $this->currentUser,
            'user' => $user,
            'roles' => $this->roleModel->getAll(),
            'departments' => $this->departmentModel->getAll(),
            'oldInput' => $formState['data'],
            'errors' => $formState['errors'],
        ]);
    }

    public function update(int $id): void
    {
        $user = $this->userModel->getById($id);

        if ($user === null) {
            Flight::halt(404, 'Utilisateur introuvable.');
            return;
        }

        $input = $this->accountFormInput();
        $errors = $this->validateAccountInput($input, false, '', '', $id);
        if ((int) ($this->currentUser['id'] ?? 0) === $id && $input['is_active'] === '0') {
            $errors['is_active'] = 'Vous ne pouvez pas désactiver votre propre compte.';
        }
        if ($errors !== []) {
            $this->redirectWithFormErrors('user:edit:' . $id, "/users/$id/edit", $input, $errors);
            return;
        }

        $success = $this->userModel->updateAccount(
            $id,
            $input['username'],
            $input['email'],
            $input['first_name'],
            $input['last_name'],
            $input['phone'] !== '' ? $input['phone'] : null,
            $input['student_number'] !== '' ? $input['student_number'] : null,
            (int) $input['id_role'],
            $input['id_department'] !== '' ? (int) $input['id_department'] : null,
            $input['is_active'] === '1'
        );

        if (!$success) {
            $this->redirectWithFormErrors('user:edit:' . $id, "/users/$id/edit", $input, [
                'form' => 'Impossible de modifier cet utilisateur. Vérifiez les informations et réessayez.',
            ]);
            return;
        }

        $_SESSION['flash_success'] = 'Le compte a été mis à jour.';
        Flight::redirect("/users/$id");
    }

    /**
     * Désactiver un utilisateur.
     */
    public function delete(int $id): void
    {
        if ((int) ($this->currentUser['id'] ?? 0) === $id) {
            $this->redirectWithError('/users', 'Vous ne pouvez pas désactiver votre propre compte.');
            return;
        }

        $user = $this->userModel->getById($id);

        if ($user === null) {
            Flight::halt(404, 'Utilisateur introuvable.');
            return;
        }

        if (!$this->userModel->setActive($id, false)) {
            $this->redirectWithError('/users', 'Impossible de désactiver cet utilisateur.');
            return;
        }

        Flight::redirect('/users');
    }

    public function activate(int $id): void
    {
        $user = $this->userModel->getById($id);

        if ($user === null) {
            Flight::halt(404, 'Utilisateur introuvable.');
            return;
        }

        if (!$this->userModel->setActive($id, true)) {
            $this->redirectWithError('/users', 'Impossible de réactiver cet utilisateur.');
            return;
        }

        Flight::redirect('/users');
    }

    public function updateRole(int $id): void
    {
        $idRole = filter_var(
            $_POST['id_role'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($idRole === false || $idRole === null || $idRole <= 0) {
            $this->redirectWithError("/users/$id/edit", 'Rôle invalide.');
            return;
        }

        if (!$this->userModel->updateRole($id, $idRole)) {
            $this->redirectWithError("/users/$id/edit", 'Impossible de modifier le rôle.');
            return;
        }

        Flight::redirect("/users/$id");
    }

    public function updateUsername(int $id): void
    {
        $username = trim($_POST['username'] ?? '');

        if ($username === '') {
            $this->redirectWithError("/users/$id/edit", 'Nom utilisateur obligatoire.');
            return;
        }

        if (
            $this->userModel->existsByUsername($username) &&
            $username !== ($this->userModel->getById($id)['username'] ?? null)
        ) {
            $this->redirectWithError("/users/$id/edit", 'Ce nom utilisateur est déjà utilisé.');
            return;
        }

        if (!$this->userModel->updateUsername($id, $username)) {
            $this->redirectWithError("/users/$id/edit", 'Impossible de modifier le nom utilisateur.');
            return;
        }

        Flight::redirect("/users/$id");
    }

    public function updatePassword(int $id): void
    {
        $password = $_POST['password'] ?? '';
        $confirmation = $_POST['password_confirmation'] ?? '';

        if (strlen($password) < 8) {
            $this->redirectWithError("/users/$id/edit", 'Le mot de passe doit contenir au moins 8 caractères.');
            return;
        }

        if ($password !== $confirmation) {
            $this->redirectWithError("/users/$id/edit", 'Les mots de passe ne correspondent pas.');
            return;
        }

        if (!$this->userModel->updatePassword($id, $password)) {
            $this->redirectWithError("/users/$id/edit", 'Impossible de modifier le mot de passe.');
            return;
        }

        Flight::redirect("/users/$id");
    }

    public function verifyPassword(int $id): void
    {
        $password = $_POST['current_password'] ?? '';

        if (!$this->userModel->verifyCurrentPassword($id, $password)) {
            $this->redirectWithError("/users/$id/edit", 'Mot de passe actuel incorrect.');
            return;
        }

        Flight::redirect("/users/$id/edit");
    }

    private function redirectWithError(string $url, string $message): void
    {
        $_SESSION['flash_error'] = $message;
        Flight::redirect($url);
    }

    private function postString(string $key): string
    {
        return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    }

    private function postPassword(string $key): string
    {
        return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    }

    private function accountFormInput(): array
    {
        return [
            'username' => $this->postString('username'),
            'email' => $this->postString('email'),
            'first_name' => $this->postString('first_name'),
            'last_name' => $this->postString('last_name'),
            'phone' => $this->postString('phone'),
            'student_number' => $this->postString('student_number'),
            'id_role' => $this->postString('id_role'),
            'id_department' => $this->postString('id_department'),
            'is_active' => $this->postString('is_active'),
        ];
    }

    private function validateAccountInput(
        array $input,
        bool $isCreate,
        string $password = '',
        string $confirmation = '',
        ?int $userId = null
    ): array {
        $errors = [];
        $existing = null;
        if (!$isCreate && $userId !== null) {
            $existing = $this->userModel->getById($userId);
        }

        if ($input['username'] === '' || strlen($input['username']) > 50) {
            $errors['username'] = 'Le nom d’utilisateur est obligatoire (50 caractères maximum).';
        } elseif ($this->userModel->existsByUsername($input['username']) &&
            ($isCreate || $input['username'] !== ($existing['username'] ?? null))) {
            $errors['username'] = 'Ce nom d’utilisateur existe déjà.';
        }
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL) || strlen($input['email']) > 254) {
            $errors['email'] = 'Saisissez une adresse e-mail valide (254 caractères maximum).';
        } elseif ($this->userModel->existsByEmail($input['email']) &&
            ($isCreate || $input['email'] !== ($existing['email'] ?? null))) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        foreach (['first_name' => 'prénom', 'last_name' => 'nom'] as $field => $label) {
            if ($input[$field] === '' || strlen($input[$field]) > 100) {
                $errors[$field] = 'Le ' . $label . ' est obligatoire (100 caractères maximum).';
            }
        }
        if (strlen($input['phone']) > 50) {
            $errors['phone'] = 'Le téléphone ne peut pas dépasser 50 caractères.';
        }
        if (strlen($input['student_number']) > 50) {
            $errors['student_number'] = 'Le numéro étudiant ne peut pas dépasser 50 caractères.';
        } elseif ($input['student_number'] !== '' &&
            $this->userModel->existsByStudentNumber($input['student_number']) &&
            ($isCreate || $input['student_number'] !== ($existing['student_number'] ?? null))) {
            $errors['student_number'] = 'Ce numéro étudiant est déjà utilisé.';
        }

        $roleId = filter_var($input['id_role'], FILTER_VALIDATE_INT);
        if ($roleId === false || $roleId < 1 || $this->roleModel->getById($roleId) === null) {
            $errors['id_role'] = 'Choisissez un rôle existant.';
        }
        if ($input['id_department'] !== '') {
            $departmentId = filter_var($input['id_department'], FILTER_VALIDATE_INT);
            if ($departmentId === false || $departmentId < 1 ||
                $this->departmentModel->getById($departmentId) === null) {
                $errors['id_department'] = 'Choisissez un département existant ou aucun.';
            }
        }
        if (!in_array($input['is_active'], ['0', '1'], true)) {
            $errors['is_active'] = 'Choisissez un état de compte valide.';
        }
        if ($isCreate) {
            if (strlen($password) < 8) {
                $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
            }
            if ($password !== $confirmation) {
                $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
            }
        }
        return $errors;
    }

    private function redirectWithFormErrors(string $key, string $url, array $input, array $errors): void
    {
        $_SESSION['user_form_state'][$key] = ['data' => $input, 'errors' => $errors];
        if (isset($errors['form'])) {
            $_SESSION['flash_error'] = $errors['form'];
        } else {
            unset($_SESSION['flash_error']);
        }
        Flight::redirect($url);
    }

    private function consumeFormState(string $key): array
    {
        $state = $_SESSION['user_form_state'][$key] ?? ['data' => [], 'errors' => []];
        unset($_SESSION['user_form_state'][$key]);
        return $state;
    }
}
