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

    public function updateDetails(int $id, int $equipmentUnitId, ?string $notes): bool
    {
        if ($id < 1 || $equipmentUnitId < 1 || ($notes !== null && strlen($notes) > 1000)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $loanItemStmt = $this->db->prepare(
                "SELECT li.id_loan, li.id_equipment, li.id_equipment_unit, li.notes,
                        eu.condition AS unit_condition, eu.status AS unit_status,
                        EXISTS (SELECT 1 FROM " . TableNames::RETURN_ITEM . " ri
                                WHERE ri.id_loan_item = li.id) AS is_returned
                 FROM " . TableNames::LOAN_ITEM . " li
                 INNER JOIN " . TableNames::EQUIPMENT_UNIT . " eu ON eu.id = li.id_equipment_unit
                 WHERE li.id = :id"
            );
            $loanItemStmt->execute([':id' => $id]);
            $loanItem = $loanItemStmt->fetch(PDO::FETCH_ASSOC);
            if (!$loanItem) {
                $this->db->rollBack();
                return false;
            }

            if ((bool) $loanItem['is_returned']) {
                if ((int) $loanItem['id_equipment_unit'] !== $equipmentUnitId) {
                    $this->db->rollBack();
                    return false;
                }
                $updateNotes = $this->db->prepare(
                    "UPDATE " . TableNames::LOAN_ITEM . " SET notes = :notes WHERE id = :id"
                );
                $updateNotes->execute([
                    ':notes' => ($notes !== null && trim($notes) !== '') ? trim($notes) : null,
                    ':id' => $id,
                ]);
                $this->db->commit();
                return true;
            }

            if ($loanItem['unit_status'] !== 'EMPRUNTE') {
                $this->db->rollBack();
                return false;
            }

            if ((int) $loanItem['id_equipment_unit'] === $equipmentUnitId) {
                $updateNotes = $this->db->prepare(
                    "UPDATE " . TableNames::LOAN_ITEM . " SET notes = :notes WHERE id = :id"
                );
                $updateNotes->execute([
                    ':notes' => ($notes !== null && trim($notes) !== '') ? trim($notes) : null,
                    ':id' => $id,
                ]);
                $this->db->commit();
                return true;
            }

            $targetStmt = $this->db->prepare(
                "SELECT id FROM " . TableNames::EQUIPMENT_UNIT . "
                 WHERE id = :id AND id_equipment = :id_equipment
                   AND status = 'DISPONIBLE' AND condition IN ('NEUF', 'BON')"
            );
            $targetStmt->execute([
                ':id' => $equipmentUnitId,
                ':id_equipment' => (int) $loanItem['id_equipment'],
            ]);
            if ($targetStmt->fetchColumn() === false) {
                $this->db->rollBack();
                return false;
            }

            $updateOldUnit = $this->db->prepare(
                "UPDATE " . TableNames::EQUIPMENT_UNIT . "
                 SET status = :status WHERE id = :id AND status = 'EMPRUNTE'"
            );
            $oldUnitStatus = match ((string) $loanItem['unit_condition']) {
                'ENDOMMAGE' => 'MAINTENANCE',
                'HORS_SERVICE' => 'RETIRE',
                default => 'DISPONIBLE',
            };
            $updateOldUnit->execute([
                ':status' => $oldUnitStatus,
                ':id' => (int) $loanItem['id_equipment_unit'],
            ]);
            if ($updateOldUnit->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $updateTarget = $this->db->prepare(
                "UPDATE " . TableNames::EQUIPMENT_UNIT . "
                 SET status = 'EMPRUNTE'
                 WHERE id = :id AND id_equipment = :id_equipment
                   AND status = 'DISPONIBLE' AND condition IN ('NEUF', 'BON')"
            );
            $updateTarget->execute([
                ':id' => $equipmentUnitId,
                ':id_equipment' => (int) $loanItem['id_equipment'],
            ]);
            if ($updateTarget->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $updateItem = $this->db->prepare(
                "UPDATE " . TableNames::LOAN_ITEM . "
                 SET id_equipment_unit = :unit_id, notes = :notes WHERE id = :id"
            );
            $updateItem->execute([
                ':unit_id' => $equipmentUnitId,
                ':notes' => ($notes !== null && trim($notes) !== '') ? trim($notes) : null,
                ':id' => $id,
            ]);
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Unable to update loan item: ' . $e->getMessage());
            return false;
        }
    }
}
