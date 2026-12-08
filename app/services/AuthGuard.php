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
            $user = (new UserModel($db))->getById($userId);

            // Compte supprimé ou désactivé depuis la connexion -> on coupe la session
            if (!$user || (int) $user['is_active'] !== 1) {
                unset($_SESSION['user']);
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
        $role = strtoupper((string) ($user['role_label'] ?? ''));
        $allowed = array_map('strtoupper', $allowedRoles);

        if (!in_array($role, $allowed, true)) {
            self::deny();
        }

        return $user;
    }

    /** Autorise RESPONSABLE_MATERIEL et ADMIN (voir Access::STAFF_ROLES). */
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