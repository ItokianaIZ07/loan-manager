<?php

namespace app\models;

use PDO;
use PDOException;

class StatusModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT id, name FROM status ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id, name FROM status WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getByName(string $name): ?array
    {
        $stmt = $this->db->prepare("SELECT id, name FROM status WHERE name = :name");
        $stmt->execute([':name' => trim($name)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(string $name): int|false
    {
        try {
            $stmt = $this->db->prepare("INSERT INTO status (name) VALUES (:name)");
            $stmt->execute([':name' => trim($name)]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }
}