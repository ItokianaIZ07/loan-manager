<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use PDOException;

class CategoryModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT c.id, c.name, COUNT(e.id) AS equipment_count
             FROM " . TableNames::CATEGORY . " c
             LEFT JOIN " . TableNames::EQUIPMENT . " e ON e.id_category = c.id AND e.archived_at IS NULL
             GROUP BY c.id, c.name
             ORDER BY c.name ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id, name FROM " . TableNames::CATEGORY . " WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(string $name): int|false
    {
        try {
            $stmt = $this->db->prepare("INSERT INTO " . TableNames::CATEGORY . " (name) VALUES (:name)");
            $stmt->execute([':name' => trim($name)]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function update(int $id, string $name): bool
    {
        try {
            $stmt = $this->db->prepare("UPDATE " . TableNames::CATEGORY . " SET name = :name WHERE id = :id");
            return $stmt->execute([':name' => trim($name), ':id' => $id]) && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function delete(int $id): bool
    {
        try {
            // ON DELETE SET NULL : les équipements de la catégorie ne sont pas supprimés
            $stmt = $this->db->prepare("DELETE FROM " . TableNames::CATEGORY . " WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            return false;
        }
    }
}
