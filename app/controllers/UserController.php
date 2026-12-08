<?php

declare(strict_types=1);

namespace App\Controllers;

use app\models\DepartmentModel;
use app\models\UserModel;
use app\models\RoleModel;
use Flight;
use Throwable;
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

        render_page('users/create.php', [
            'title' => 'Ajouter un utilisateur',
            'roles' => $roles,
            'departments' => $departments,
            'pageHeading' => 'Nouvel utilisateur',
            'currentUser' => $this->currentUser,
        ], 'layouts/admin.php');
    }

    public function store(): void
    {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');

        $phone = trim($_POST['phone'] ?? '');
        $studentNumber = trim($_POST['student_number'] ?? '');

        $idRole = filter_var(
            $_POST['id_role'] ?? null,
            FILTER_VALIDATE_INT
        );

        $idDepartment = filter_var(
            $_POST['id_department'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $username === '' ||
            $email === '' ||
            $password === '' ||
            $firstName === '' ||
            $lastName === ''
        ) {
            $this->redirectWithError('/users/create', 'Tous les champs obligatoires doivent être remplis.');
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redirectWithError('/users/create', 'Adresse email invalide.');
            return;
        }

        if (strlen($password) < 8) {
            $this->redirectWithError('/users/create', 'Le mot de passe doit contenir au moins 8 caractères.');
            return;
        }

        if ($this->userModel->existsByUsername($username)) {
            $this->redirectWithError('/users/create', 'Ce nom d’utilisateur existe déjà.');
            return;
        }

        if ($this->userModel->existsByEmail($email)) {
            $this->redirectWithError('/users/create', 'Cette adresse email existe déjà.');
            return;
        }

        if (
            $studentNumber !== '' &&
            $this->userModel->existsByStudentNumber($studentNumber)
        ) {
            $this->redirectWithError('/users/create', 'Ce numéro étudiant existe déjà.');
            return;
        }

        if ($idRole === false || $idRole === null || $idRole <= 0) {
            $this->redirectWithError('/users/create', 'Veuillez sélectionner un rôle valide.');
            return;
        }

        if ($idDepartment === false || $idDepartment === 0) {
            $this->redirectWithError('/users/create', 'Département invalide.');
            return;
        }

        $result = $this->userModel->save(
            $username,
            $email,
            $password,
            $firstName,
            $lastName,
            $phone !== '' ? $phone : null,
            $studentNumber !== '' ? $studentNumber : null,
            $idRole,
            $idDepartment ?: null
        );

        if ($result === false) {
            $this->redirectWithError('/users/create', 'Impossible de créer cet utilisateur.');
            return;
        }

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

        render_page('users/edit.php', [
            'title' => 'Modifier un utilisateur',
            'pageHeading' => 'Modification utilisateur',
            'currentUser' => $this->currentUser,
            'user' => $user
        ]);
    }

    public function update(int $id): void
    {
        $user = $this->userModel->getById($id);

        if ($user === null) {
            Flight::halt(404, 'Utilisateur introuvable.');
            return;
        }

        $email = trim($_POST['email'] ?? '');
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');

        $phone = trim($_POST['phone'] ?? '');
        $studentNumber = trim($_POST['student_number'] ?? '');

        $idDepartment = filter_var(
            $_POST['id_department'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($email === '' || $firstName === '' || $lastName === '') {
            $this->redirectWithError("/users/$id/edit", 'Veuillez remplir tous les champs obligatoires.');
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redirectWithError("/users/$id/edit", 'Adresse email invalide.');
            return;
        }

        if ($this->userModel->existsByEmail($email) && $email !== $user['email']) {
            $this->redirectWithError("/users/$id/edit", 'Cette adresse email est déjà utilisée.');
            return;
        }

        if (
            $studentNumber !== '' &&
            $this->userModel->existsByStudentNumber($studentNumber) &&
            $studentNumber !== ($user['student_number'] ?? '')
        ) {
            $this->redirectWithError("/users/$id/edit", 'Ce numéro étudiant est déjà utilisé.');
            return;
        }

        if ($idDepartment === false) {
            $this->redirectWithError("/users/$id/edit", 'Département invalide.');
            return;
        }

        $success = $this->userModel->updateProfile(
            $id,
            $email,
            $firstName,
            $lastName,
            $phone !== '' ? $phone : null,
            $studentNumber !== '' ? $studentNumber : null,
            $idDepartment ?: null
        );

        if (!$success) {
            $this->redirectWithError("/users/$id/edit", 'Impossible de modifier cet utilisateur.');
            return;
        }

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
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $_SESSION['error'] = $message;

        Flight::redirect($url);
    }
}
