<?php

namespace app\services;

/** Aides de contrôle d'accès basées sur le rôle stocké en session. */
class Access
{
    public const ADMIN_ROLE  = 'ADMINISTRATEUR';
    public const STAFF_ROLES = ['RESPONSABLE_MATERIEL', 'ADMINISTRATEUR'];

    private static function role(?array $user): string
    {
        return strtoupper((string) ($user['role_label'] ?? ($user['role'] ?? '')));
    }

    /** Responsable matériel ou administrateur. */
    public static function isStaff(?array $user): bool
    {
        return $user !== null && in_array(self::role($user), self::STAFF_ROLES, true);
    }

    /** Administrateur uniquement. */
    public static function isAdmin(?array $user): bool
    {
        return $user !== null && self::role($user) === self::ADMIN_ROLE;
    }
}
