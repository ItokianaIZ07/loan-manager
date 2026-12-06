<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use PDOException;

class UserModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function save(string $username, string $password, ?int $idRole = null): bool
    {
        if ($this->existsByUsername($username)) {
            return false;
        }

        if ($idRole === null) {
            $roleStmt = $this->db->prepare("SELECT id FROM " . TableNames::ROLE . " WHERE label = 'member' LIMIT 1");
            $roleStmt->execute();
            $roleId = $roleStmt->fetchColumn();
            $idRole = $roleId !== false ? (int) $roleId : null;
        }

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO " . TableNames::USER . " (username, password, id_role) VALUES (:username, :password, :id_role)"
            );
            return $stmt->execute([
                ':username' => trim($username),
                ':password' => password_hash($password, PASSWORD_DEFAULT),
                ':id_role'  => $idRole,
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function verifyCredentials(string $username, string $password): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.username, u.password, u.id_role, r.label AS role_label
             FROM " . TableNames::USER . " u
             LEFT JOIN " . TableNames::ROLE . " r ON r.id = u.id_role
             WHERE u.username = :username
             LIMIT 1"
        );
        $stmt->execute([':username' => trim($username)]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            return null;
        }

        unset($user['password']);
        return $user;
    }

    public function updatePassword(int $userId, string $newPassword): bool
    {
        try {
            $stmt = $this->db->prepare("UPDATE " . TableNames::USER . " SET password = :password WHERE id = :id");
            return $stmt->execute([
                ':password' => password_hash($newPassword, PASSWORD_DEFAULT),
                ':id'       => $userId,
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function verifyCurrentPassword(int $userId, string $plainPassword): bool
    {
        $stmt = $this->db->prepare("SELECT password FROM " . TableNames::USER . " WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $hash = $stmt->fetchColumn();

        return is_string($hash) && password_verify($plainPassword, $hash);
    }

    public function updateUsername(int $userId, string $username): bool
    {
        try {
            $stmt = $this->db->prepare("UPDATE " . TableNames::USER . " SET username = :username WHERE id = :id");
            return $stmt->execute([
                ':username' => trim($username),
                ':id'       => $userId,
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT u.id, u.username, u.id_role, r.label AS role_label
             FROM " . TableNames::USER . " u
             LEFT JOIN " . TableNames::ROLE . " r ON r.id = u.id_role
             ORDER BY u.id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.username, u.id_role, r.label AS role_label
             FROM " . TableNames::USER . " u
             LEFT JOIN " . TableNames::ROLE . " r ON r.id = u.id_role
             WHERE u.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function existsByUsername(string $username): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM " . TableNames::USER . " WHERE username = :username");
        $stmt->execute([':username' => trim($username)]);
        return (int) $stmt->fetchColumn() > 0;
    }
}