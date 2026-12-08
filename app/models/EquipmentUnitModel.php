<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use PDOException;

class EquipmentUnitModel
{
    public const CONDITIONS = ['NEUF', 'BON', 'ENDOMMAGE', 'HORS_SERVICE'];
    public const STATUSES   = ['DISPONIBLE', 'EMPRUNTE', 'MAINTENANCE', 'RETIRE'];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getByEquipmentId(int $equipmentId, ?string $status = null): array
    {
        $sql = "SELECT id, id_equipment, condition, status
                FROM " . TableNames::EQUIPMENT_UNIT . "
                WHERE id_equipment = :id_equipment";
        $params = [':id_equipment' => $equipmentId];

        if ($status !== null && in_array($status, self::STATUSES, true)) {
            $sql .= " AND status = :status";
            $params[':status'] = $status;
        }

        $stmt = $this->db->prepare($sql . " ORDER BY id ASC");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT eu.id, eu.id_equipment, eu.condition, eu.status, e.name AS equipment_name
             FROM " . TableNames::EQUIPMENT_UNIT . " eu
             INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = eu.id_equipment
             WHERE eu.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Unités DISPONIBLES (non endommagées / hors service) prêtes à être attribuées. */
    public function getAvailableByEquipmentId(int $equipmentId, ?int $limit = null): array
    {
        $sql = "SELECT id, id_equipment, condition, status
                FROM " . TableNames::EQUIPMENT_UNIT . "
                WHERE id_equipment = :id_equipment
                  AND status = 'DISPONIBLE'
                  AND condition IN ('NEUF', 'BON')
                ORDER BY id ASC";
        if ($limit !== null) {
            $sql .= " LIMIT :limit";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id_equipment', $equipmentId, PDO::PARAM_INT);
        if ($limit !== null) {
            $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countByStatus(int $equipmentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT status, COUNT(*) AS total
             FROM " . TableNames::EQUIPMENT_UNIT . "
             WHERE id_equipment = :id_equipment
             GROUP BY status"
        );
        $stmt->execute([':id_equipment' => $equipmentId]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function create(int $equipmentId, string $condition = 'BON', string $status = 'DISPONIBLE'): int|false
    {
        if (!in_array($condition, self::CONDITIONS, true) || !in_array($status, self::STATUSES, true)) {
            return false;
        }

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO " . TableNames::EQUIPMENT_UNIT . " (id_equipment, condition, status)
                 VALUES (:id_equipment, :condition, :status)"
            );
            $stmt->execute([
                ':id_equipment' => $equipmentId,
                ':condition'    => $condition,
                ':status'       => $status,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    /** Ajoute $quantity unités d'un coup. Retourne le nombre d'unités créées (0 si échec). */
    public function createMany(int $equipmentId, int $quantity, string $condition = 'BON'): int
    {
        if ($quantity < 1 || !in_array($condition, self::CONDITIONS, true)) {
            return 0;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO " . TableNames::EQUIPMENT_UNIT . " (id_equipment, condition, status)
                 VALUES (:id_equipment, :condition, 'DISPONIBLE')"
            );
            for ($i = 0; $i < $quantity; $i++) {
                $stmt->execute([':id_equipment' => $equipmentId, ':condition' => $condition]);
            }
            $this->db->commit();
            return $quantity;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Unable to add equipment units: ' . $e->getMessage());
            return 0;
        }
    }

    public function reconcileStock(int $equipmentId, int $targetQuantity, string $condition = 'BON'): bool
    {
        if ($equipmentId < 1 || $targetQuantity < 0 || $targetQuantity > 10000 ||
            !in_array($condition, ['NEUF', 'BON'], true)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $equipmentStmt = $this->db->prepare(
                "SELECT id FROM " . TableNames::EQUIPMENT . " WHERE id = :id AND archived_at IS NULL"
            );
            $equipmentStmt->execute([':id' => $equipmentId]);
            if ($equipmentStmt->fetchColumn() === false) {
                $this->db->rollBack();
                return false;
            }

            $countStmt = $this->db->prepare(
                "SELECT COUNT(*) FROM " . TableNames::EQUIPMENT_UNIT . "
                 WHERE id_equipment = :id AND status <> 'RETIRE'"
            );
            $countStmt->execute([':id' => $equipmentId]);
            $currentQuantity = (int) $countStmt->fetchColumn();
            $difference = $targetQuantity - $currentQuantity;

            if ($difference > 0) {
                $insertStmt = $this->db->prepare(
                    "INSERT INTO " . TableNames::EQUIPMENT_UNIT . " (id_equipment, condition, status)
                     VALUES (:id_equipment, :condition, 'DISPONIBLE')"
                );
                for ($i = 0; $i < $difference; $i++) {
                    $insertStmt->execute([':id_equipment' => $equipmentId, ':condition' => $condition]);
                }
            } elseif ($difference < 0) {
                $excess = -$difference;
                $availableStmt = $this->db->prepare(
                    "SELECT id FROM " . TableNames::EQUIPMENT_UNIT . "
                     WHERE id_equipment = :id AND status = 'DISPONIBLE'
                       AND condition IN ('NEUF', 'BON')
                     ORDER BY id DESC LIMIT :limit"
                );
                $availableStmt->bindValue(':id', $equipmentId, PDO::PARAM_INT);
                $availableStmt->bindValue(':limit', $excess, PDO::PARAM_INT);
                $availableStmt->execute();
                $unitIds = $availableStmt->fetchAll(PDO::FETCH_COLUMN);
                if (count($unitIds) !== $excess) {
                    $this->db->rollBack();
                    return false;
                }

                $retireStmt = $this->db->prepare(
                    "UPDATE " . TableNames::EQUIPMENT_UNIT . "
                     SET status = 'RETIRE' WHERE id = :id AND status = 'DISPONIBLE'"
                );
                foreach ($unitIds as $unitId) {
                    $retireStmt->execute([':id' => (int) $unitId]);
                    if ($retireStmt->rowCount() !== 1) {
                        $this->db->rollBack();
                        return false;
                    }
                }
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Unable to reconcile equipment stock: ' . $e->getMessage());
            return false;
        }
    }

    public function updateCondition(int $id, string $condition): bool
    {
        if (!in_array($condition, self::CONDITIONS, true)) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE " . TableNames::EQUIPMENT_UNIT . " SET condition = :condition WHERE id = :id");
        return $stmt->execute([':condition' => $condition, ':id' => $id]);
    }

    public function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, self::STATUSES, true)) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE " . TableNames::EQUIPMENT_UNIT . " SET status = :status WHERE id = :id");
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }

    public function updateInventoryState(int $id, string $condition, string $status): bool
    {
        $allowedStatuses = [
            'NEUF' => ['DISPONIBLE', 'MAINTENANCE', 'RETIRE'],
            'BON' => ['DISPONIBLE', 'MAINTENANCE', 'RETIRE'],
            'ENDOMMAGE' => ['MAINTENANCE', 'RETIRE'],
            'HORS_SERVICE' => ['RETIRE'],
        ];
        if ($id < 1 || !isset($allowedStatuses[$condition]) ||
            !in_array($status, $allowedStatuses[$condition], true)) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::EQUIPMENT_UNIT . "
             SET condition = :condition, status = :status
             WHERE id = :id AND status <> 'EMPRUNTE'
               AND NOT EXISTS (
                    SELECT 1 FROM " . TableNames::LOAN_ITEM . " li
                    WHERE li.id_equipment_unit = :unit_id
                      AND NOT EXISTS (SELECT 1 FROM " . TableNames::RETURN_ITEM . " ri
                                      WHERE ri.id_loan_item = li.id)
               )"
        );
        return $stmt->execute([
            ':condition' => $condition,
            ':status' => $status,
            ':id' => $id,
            ':unit_id' => $id,
        ]) && $stmt->rowCount() > 0;
    }

    /** Retire une unité du parc (soft delete) : impossible si elle est empruntée. */
    public function retire(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::EQUIPMENT_UNIT . " SET status = 'RETIRE'
             WHERE id = :id AND status <> 'EMPRUNTE'"
        );
        return $stmt->execute([':id' => $id]) && $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM " . TableNames::EQUIPMENT_UNIT . " WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            return false; // RESTRICT si l'unité apparaît dans un prêt
        }
    }
}
