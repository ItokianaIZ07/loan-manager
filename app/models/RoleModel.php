<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use PDOException;

class RoleModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT id, label FROM " . TableNames::ROLE . " ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id, label FROM " . TableNames::ROLE . " WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getByLabel(string $label): ?array
    {
        $stmt = $this->db->prepare("SELECT id, label FROM " . TableNames::ROLE . " WHERE label = :label");
        $stmt->execute([':label' => trim($label)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(string $label): int|false
    {
        try {
            $stmt = $this->db->prepare("INSERT INTO " . TableNames::ROLE . " (label) VALUES (:label)");
            $stmt->execute([':label' => trim($label)]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function update(int $id, string $label): bool
    {
        try {
            $stmt = $this->db->prepare("UPDATE " . TableNames::ROLE . " SET label = :label WHERE id = :id");
            return $stmt->execute([':label' => trim($label), ':id' => $id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function delete(int $id): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM " . TableNames::ROLE . " WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            return false; // ON DELETE RESTRICT si des utilisateurs ont ce rôle
        }
    }
}
