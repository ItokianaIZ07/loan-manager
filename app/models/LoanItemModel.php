<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;

class LoanItemModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getByLoanId(int $loanId): array
    {
        $stmt = $this->db->prepare(
            "SELECT li.id, li.id_loan, li.id_request_item, li.id_equipment, li.id_equipment_unit, li.notes,
                    e.name AS equipment_name,
                    eu.condition AS unit_condition, eu.status AS unit_status,
                    (SELECT COUNT(*) FROM " . TableNames::RETURN_ITEM . " ri WHERE ri.id_loan_item = li.id) AS is_returned
             FROM " . TableNames::LOAN_ITEM . " li
             INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = li.id_equipment
             INNER JOIN " . TableNames::EQUIPMENT_UNIT . " eu ON eu.id = li.id_equipment_unit
             WHERE li.id_loan = :id_loan
             ORDER BY li.id ASC"
        );
        $stmt->execute([':id_loan' => $loanId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT li.*, e.name AS equipment_name
             FROM " . TableNames::LOAN_ITEM . " li
             INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = li.id_equipment
             WHERE li.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Lignes de prêt dont l'unité n'a pas encore été rendue. */
    public function getPendingReturnByLoanId(int $loanId): array
    {
        $stmt = $this->db->prepare(
            "SELECT li.id, li.id_equipment, li.id_equipment_unit, e.name AS equipment_name
             FROM " . TableNames::LOAN_ITEM . " li
             INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = li.id_equipment
             WHERE li.id_loan = :id_loan
               AND NOT EXISTS (SELECT 1 FROM " . TableNames::RETURN_ITEM . " ri WHERE ri.id_loan_item = li.id)
             ORDER BY li.id ASC"
        );
        $stmt->execute([':id_loan' => $loanId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateNotes(int $id, ?string $notes): bool
    {
        $stmt = $this->db->prepare("UPDATE " . TableNames::LOAN_ITEM . " SET notes = :notes WHERE id = :id");
        return $stmt->execute([
            ':notes' => ($notes !== null && trim($notes) !== '') ? trim($notes) : null,
            ':id'    => $id,
        ]);
    }
}
