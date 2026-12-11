<?php

declare(strict_types=1);

namespace App\Controllers;

use app\models\UserModel;
use Flight;
use PDO;

class ProfileController
{
    private UserModel $userModel;

    public function __construct(PDO $db)
    {
        $this->userModel = new UserModel($db);
    }

    public function edit(array $user): void
    {
        render_page('profile/edit.php', [
            'title' => 'Mon profil',
            'pageHeading' => 'Mon profil',
            'currentUser' => $user,
            'user' => $user,
        ]);
    }

    public function update(array $user): void
    {
        $userId = (int) $user['id'];
        $email = trim($_POST['email'] ?? '');
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');

        if ($email === '' || $firstName === '' || $lastName === '') {
            $this->redirectWithError('Veuillez remplir tous les champs obligatoires.');
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redirectWithError('Adresse e-mail invalide.');
            return;
        }

        if ($email !== $user['email'] && $this->userModel->existsByEmail($email)) {
            $this->redirectWithError('Cette adresse e-mail est déjà utilisée.');
            return;
        }

        if (!$this->userModel->updateProfile(
            $userId,
            $email,
            $firstName,
            $lastName,
            $user['phone'] !== null ? (string) $user['phone'] : null,
            $user['student_number'] !== null ? (string) $user['student_number'] : null,
            $user['id_department'] !== null ? (int) $user['id_department'] : null
        )) {
            $this->redirectWithError('Impossible de modifier votre profil.');
            return;
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['flash_success'] = 'Votre profil a été mis à jour.';
        Flight::redirect('/profile');
    }

    public function updatePassword(array $user): void
    {
        $userId = (int) $user['id'];
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmation = $_POST['password_confirmation'] ?? '';

        if ($currentPassword === '' || !$this->userModel->verifyCurrentPassword($userId, $currentPassword)) {
            $this->redirectWithError('Mot de passe actuel incorrect.');
            return;
        }

        if (\strlen($newPassword) < 8) {
            $this->redirectWithError('Le nouveau mot de passe doit contenir au moins 8 caractères.');
            return;
        }

        if ($newPassword !== $confirmation) {
            $this->redirectWithError('Les nouveaux mots de passe ne correspondent pas.');
            return;
        }

        if (!$this->userModel->updatePassword($userId, $newPassword)) {
            $this->redirectWithError('Impossible de modifier votre mot de passe.');
            return;
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['flash_success'] = 'Votre mot de passe a été modifié.';
        Flight::redirect('/profile');
    }

    private function redirectWithError(string $message): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['flash_error'] = $message;
        Flight::redirect('/profile');
    }
}
