<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use PDOException;

class LoanStatusModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT id, label FROM " . TableNames::LOAN_STATUS . " ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id, label FROM " . TableNames::LOAN_STATUS . " WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getByLabel(string $label): ?array
    {
        $stmt = $this->db->prepare("SELECT id, label FROM " . TableNames::LOAN_STATUS . " WHERE label = :label");
        $stmt->execute([':label' => trim($label)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(string $label): int|false
    {
        try {
            $stmt = $this->db->prepare("INSERT INTO " . TableNames::LOAN_STATUS . " (label) VALUES (:label)");
            $stmt->execute([':label' => trim($label)]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }
}
