<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;

class ReturnItemModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getByReturnId(int $returnId): array
    {
        $stmt = $this->db->prepare(
            "SELECT ri.id, ri.id_return, ri.id_loan_item, ri.condition_on_return, ri.notes,
                    li.id_equipment, li.id_equipment_unit, e.name AS equipment_name
             FROM " . TableNames::RETURN_ITEM . " ri
             INNER JOIN " . TableNames::LOAN_ITEM . " li ON li.id = ri.id_loan_item
             INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = li.id_equipment
             WHERE ri.id_return = :id_return
             ORDER BY ri.id ASC"
        );
        $stmt->execute([':id_return' => $returnId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByLoanItemId(int $loanItemId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM " . TableNames::RETURN_ITEM . " WHERE id_loan_item = :id");
        $stmt->execute([':id' => $loanItemId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM " . TableNames::RETURN_ITEM . " WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Historique d'état d'un équipement à chaque retour (utile pour le suivi des dégâts). */
    public function getConditionHistoryByEquipmentId(int $equipmentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT rr.returned_at, ri.condition_on_return, ri.notes, li.id_equipment_unit
             FROM " . TableNames::RETURN_ITEM . " ri
             INNER JOIN " . TableNames::RETURN_RECORD . " rr ON rr.id = ri.id_return
             INNER JOIN " . TableNames::LOAN_ITEM . " li ON li.id = ri.id_loan_item
             WHERE li.id_equipment = :id_equipment
             ORDER BY rr.returned_at DESC"
        );
        $stmt->execute([':id_equipment' => $equipmentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
