<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;

class ReturnItemModel
{
    private const UNIT_STATUS_BY_CONDITION = [
        'NEUF' => 'DISPONIBLE',
        'BON' => 'DISPONIBLE',
        'ENDOMMAGE' => 'MAINTENANCE',
        'HORS_SERVICE' => 'RETIRE',
    ];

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

    public function updateDetails(int $id, string $condition, ?string $notes): bool
    {
        if ($id < 1 || !isset(self::UNIT_STATUS_BY_CONDITION[$condition]) ||
            ($notes !== null && strlen($notes) > 1000)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT ri.condition_on_return, li.id_loan, li.id_equipment_unit,
                        rr.returned_at, eu.condition AS unit_condition, eu.status AS unit_status
                 FROM " . TableNames::RETURN_ITEM . " ri
                 INNER JOIN " . TableNames::RETURN_RECORD . " rr ON rr.id = ri.id_return
                 INNER JOIN " . TableNames::LOAN_ITEM . " li ON li.id = ri.id_loan_item
                 INNER JOIN " . TableNames::EQUIPMENT_UNIT . " eu ON eu.id = li.id_equipment_unit
                 WHERE ri.id = :id"
            );
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $this->db->rollBack();
                return false;
            }

            if ($condition === $row['condition_on_return']) {
                $updateNotes = $this->db->prepare(
                    "UPDATE " . TableNames::RETURN_ITEM . " SET notes = :notes WHERE id = :id"
                );
                $updateNotes->execute([
                    ':notes' => ($notes !== null && trim($notes) !== '') ? trim($notes) : null,
                    ':id' => $id,
                ]);
                $this->db->commit();
                return true;
            }

            if ($row['unit_condition'] !== $row['condition_on_return'] ||
                $row['unit_status'] !== self::UNIT_STATUS_BY_CONDITION[$row['condition_on_return']]) {
                $this->db->rollBack();
                return false;
            }

            $laterUseStmt = $this->db->prepare(
                "SELECT COUNT(*)
                 FROM " . TableNames::LOAN_ITEM . " later_item
                 INNER JOIN " . TableNames::LOAN . " later_loan ON later_loan.id = later_item.id_loan
                 WHERE later_item.id_equipment_unit = :unit_id
                   AND later_item.id <> (
                       SELECT id_loan_item FROM " . TableNames::RETURN_ITEM . " WHERE id = :return_id
                   )
                   AND datetime(later_loan.borrowed_at) >= datetime(:returned_at)"
            );
            $laterUseStmt->execute([
                ':unit_id' => (int) $row['id_equipment_unit'],
                ':return_id' => $id,
                ':returned_at' => (string) $row['returned_at'],
            ]);
            if ((int) $laterUseStmt->fetchColumn() > 0) {
                $this->db->rollBack();
                return false;
            }

            $updateItem = $this->db->prepare(
                "UPDATE " . TableNames::RETURN_ITEM . "
                 SET condition_on_return = :condition, notes = :notes WHERE id = :id"
            );
            $updateItem->execute([
                ':condition' => $condition,
                ':notes' => ($notes !== null && trim($notes) !== '') ? trim($notes) : null,
                ':id' => $id,
            ]);

            $updateUnit = $this->db->prepare(
                "UPDATE " . TableNames::EQUIPMENT_UNIT . "
                 SET condition = :condition, status = :status
                 WHERE id = :id AND condition = :old_condition AND status = :old_status"
            );
            $updateUnit->execute([
                ':condition' => $condition,
                ':status' => self::UNIT_STATUS_BY_CONDITION[$condition],
                ':id' => (int) $row['id_equipment_unit'],
                ':old_condition' => (string) $row['unit_condition'],
                ':old_status' => (string) $row['unit_status'],
            ]);
            if ($updateUnit->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $loanStatusLabel = ((int) $this->countPendingItems((int) $row['id_loan']) === 0)
                ? 'TERMINE'
                : 'EN_COURS';
            $updateLoan = $this->db->prepare(
                "UPDATE " . TableNames::LOAN . " SET id_status = (
                    SELECT id FROM " . TableNames::LOAN_STATUS . " WHERE label = :label
                 ) WHERE id = :id
                   AND EXISTS (SELECT 1 FROM " . TableNames::LOAN_STATUS . " WHERE label = :label_check)"
            );
            $updateLoan->execute([
                ':label' => $loanStatusLabel,
                ':id' => (int) $row['id_loan'],
                ':label_check' => $loanStatusLabel,
            ]);
            if ($updateLoan->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Unable to update return item: ' . $e->getMessage());
            return false;
        }
    }

    private function countPendingItems(int $loanId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM " . TableNames::LOAN_ITEM . " li
             WHERE li.id_loan = :id_loan
               AND NOT EXISTS (SELECT 1 FROM " . TableNames::RETURN_ITEM . " ri
                               WHERE ri.id_loan_item = li.id)"
        );
        $stmt->execute([':id_loan' => $loanId]);
        return (int) $stmt->fetchColumn();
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
