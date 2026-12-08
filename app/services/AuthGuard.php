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

        $userConnected = $_SESSION['user'] ?? null;

        if($userConnected == null){
            return null;
        }


        $userId = $userConnected['id'] ?? null;


        if (!\is_int($userId) && !ctype_digit((string) $userId)) {
            return null;
        }
        $userId = (int) $userId;

        if ($refreshFromDb) {
            $userModel = new UserModel($db);
            $user = $userModel->getById($userId);
            if (!$user || (int) ($user['is_active'] ?? 0) !== 1) {
                unset($_SESSION['user'], $_SESSION['user_id'], $_SESSION['user_role']);
                return null;
            }
            $_SESSION['user'] = $user;

            return $user;
        }

        return $userConnected;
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

        if (!\in_array($role, $allowedRoles, true)) {
            Flight::response()->status(403);
            $_SESSION['flash_error'] = "Accès refusé : vous n'avez pas les droits nécessaires.";
            Flight::redirect('/dashboard');
            Flight::halt();
        }

        return $user;
    }
}