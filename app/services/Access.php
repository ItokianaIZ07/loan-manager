<?php

namespace app\services;

/** Aides de contrôle d'accès basées sur le rôle stocké en session. */
class Access
{
    public const STAFF_ROLES = ['RESPONSABLE_DEPARTEMENT', 'ADMINISTRATEUR'];

    /** $user = $_SESSION['user'] (retourné par UserModel::verifyCredentials). */
    public static function isStaff(?array $user): bool
    {
        return $user !== null && \in_array((string) ($user['role_label'] ?? ''), self::STAFF_ROLES, true);
    }
}
