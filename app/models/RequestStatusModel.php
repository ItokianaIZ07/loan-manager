<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use PDOException;

class RequestStatusModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT id, name FROM " . TableNames::REQUEST_STATUS . " ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id, name FROM " . TableNames::REQUEST_STATUS . " WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getByName(string $name): ?array
    {
        $stmt = $this->db->prepare("SELECT id, name FROM " . TableNames::REQUEST_STATUS . " WHERE name = :name");
        $stmt->execute([':name' => trim($name)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(string $name): int|false
    {
        try {
            $stmt = $this->db->prepare("INSERT INTO " . TableNames::REQUEST_STATUS . " (name) VALUES (:name)");
            $stmt->execute([':name' => trim($name)]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }
}
