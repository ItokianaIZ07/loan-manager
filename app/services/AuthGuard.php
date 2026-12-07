<?php

namespace app\services;

use app\models\UserModel;
use Flight;
use PDO;

class AuthGuard
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function currentUser(PDO $db, bool $refreshFromDb = true): ?array
    {
        self::startSession();

        $userId = $_SESSION['user_id'] ?? null;
        if (!is_int($userId) && !ctype_digit((string) $userId)) {
            return null;
        }
        $userId = (int) $userId;

        if ($refreshFromDb) {
            $userModel = new UserModel($db);
            $user = $userModel->getById($userId);
            if (!$user) {
                unset($_SESSION['user_id'], $_SESSION['user_role']);
                return null;
            }
            $_SESSION['user_role'] = $user['role_label'] ?? 'member';
            return $user;
        }

        return [
            'id'         => $userId,
            'username'   => $_SESSION['username'] ?? '',
            'role_label' => $_SESSION['user_role'] ?? 'member',
        ];
    }

    public static function requireAuth(PDO $db): array
    {
        $user = self::currentUser($db, true);
        if (!$user) {
            $_SESSION['flash_error'] = "Veuillez vous connecter pour accéder à cette page.";
            Flight::redirect('/login');
            Flight::halt();
        }
        return $user;
    }

    public static function requireRole(PDO $db, string ...$allowedRoles): array
    {
        $user = self::requireAuth($db);
        $role = $user['role_label'] ?? '';

        if (!in_array($role, $allowedRoles, true)) {
            Flight::response()->status(403);
            $_SESSION['flash_error'] = "Accès refusé : vous n'avez pas les droits nécessaires.";
            Flight::redirect('/dashboard');
            Flight::halt();
        }

        return $user;
    }
}