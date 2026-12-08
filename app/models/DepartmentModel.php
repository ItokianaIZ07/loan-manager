<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use PDOException;

class DepartmentModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT d.id, d.name, d.description, COUNT(u.id) AS user_count
             FROM " . TableNames::DEPARTMENT . " d
             LEFT JOIN " . TableNames::USER . " u ON u.id_department = d.id
             GROUP BY d.id, d.name, d.description
             ORDER BY d.name ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id, name, description FROM " . TableNames::DEPARTMENT . " WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(string $name, ?string $description = null): int|false
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO " . TableNames::DEPARTMENT . " (name, description) VALUES (:name, :description)"
            );
            $stmt->execute([
                ':name'        => trim($name),
                ':description' => $description !== null ? trim($description) : null,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function update(int $id, string $name, ?string $description = null): bool
    {
        try {
            $stmt = $this->db->prepare(
                "UPDATE " . TableNames::DEPARTMENT . " SET name = :name, description = :description WHERE id = :id"
            );
            return $stmt->execute([
                ':name'        => trim($name),
                ':description' => $description !== null ? trim($description) : null,
                ':id'          => $id,
            ]) && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function delete(int $id): bool
    {
        try {
            // ON DELETE SET NULL : les utilisateurs du département sont détachés
            $stmt = $this->db->prepare("DELETE FROM " . TableNames::DEPARTMENT . " WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            return false;
        }
    }
}
