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
    private static function normalize(array $user): array
    {
        $user['role'] = $user['role_label'] ?? ($user['role'] ?? '');
        return $user;
    }

    public static function currentUser(PDO $db, bool $refreshFromDb = true): ?array
    {
        self::startSession();

        $userConnected = $_SESSION['user'] ?? null;
        if ($userConnected === null) {
            return null;
        }

        $userId = $userConnected['id'] ?? null;
        if (!is_int($userId) && !ctype_digit((string) $userId)) {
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

            $user = self::normalize($user);
            $_SESSION['user'] = $user;
            return $user;
        }

        return self::normalize($userConnected);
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

    /** Autorise uniquement les rôles listés (comparaison insensible à la casse). */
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

    /** Autorise les rôles de gestion du matériel définis dans Access::STAFF_ROLES. */
    public static function requireStaff(PDO $db): array
    {
        $user = self::requireAuth($db);

        if (!Access::isStaff($user)) {
            self::deny();
        }

        return $user;
    }

    private static function deny(): void
    {
        $_SESSION['flash_error'] = "Accès refusé : vous n'avez pas les droits nécessaires.";
        Flight::redirect('/dashboard');
        Flight::halt();
    }
}