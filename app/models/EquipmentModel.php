<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use PDOException;

/**
 * Un "equipment" est un type de matériel (ex. "Projecteur Epson").
 * Les exemplaires physiques sont dans equipment_unit (voir EquipmentUnitModel).
 * Les quantités sont donc CALCULÉES à partir des unités :
 *   - total_quantity     = unités non RETIRE
 *   - available_quantity = unités DISPONIBLE
 */
class EquipmentModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    private function quantityColumns(): string
    {
        return "(SELECT COUNT(*) FROM " . TableNames::EQUIPMENT_UNIT . " eu
                 WHERE eu.id_equipment = e.id AND eu.status <> 'RETIRE') AS total_quantity,
                (SELECT COUNT(*) FROM " . TableNames::EQUIPMENT_UNIT . " eu
                 WHERE eu.id_equipment = e.id AND eu.status = 'DISPONIBLE'
                   AND eu.condition IN ('NEUF', 'BON')) AS available_quantity";
    }

    public function searchPaginated(
        string $search = '',
        ?int $categoryId = null,
        ?bool $onlyAvailable = null,
        bool $includeArchived = false,
        string $sortBy = 'id',
        string $sortDir = 'DESC',
        int $page = 1,
        int $perPage = 10
    ): array {
        $allowedSort = [
            'id'                 => 'e.id',
            'name'               => 'e.name',
            'category_name'      => 'c.name',
            'purchase_date'      => 'e.purchase_date',
            'purchase_price'     => 'e.purchase_price',
            'total_quantity'     => 'total_quantity',
            'available_quantity' => 'available_quantity',
        ];
        $orderCol = $allowedSort[$sortBy] ?? 'e.id';
        $orderDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';

        $where = [];
        $params = [];

        if (!$includeArchived) {
            $where[] = "e.archived_at IS NULL";
        }

        if ($search !== '') {
            $where[] = "e.name LIKE :search";
            $params[':search'] = '%' . trim($search) . '%';
        }

        if ($categoryId !== null && $categoryId > 0) {
            $where[] = "e.id_category = :category_id";
            $params[':category_id'] = $categoryId;
        }

        $availableExists = "EXISTS (SELECT 1 FROM " . TableNames::EQUIPMENT_UNIT . " eu
                                    WHERE eu.id_equipment = e.id AND eu.status = 'DISPONIBLE'
                                      AND eu.condition IN ('NEUF', 'BON'))";
        if ($onlyAvailable === true) {
            $where[] = $availableExists;
        } elseif ($onlyAvailable === false) {
            $where[] = "NOT $availableExists";
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM " . TableNames::EQUIPMENT . " e
             LEFT JOIN " . TableNames::CATEGORY . " c ON c.id = e.id_category $whereSql"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, min(100, $perPage));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT e.*, c.name AS category_name, " . $this->quantityColumns() . "
                FROM " . TableNames::EQUIPMENT . " e
                LEFT JOIN " . TableNames::CATEGORY . " c ON c.id = e.id_category
                $whereSql
                ORDER BY $orderCol $orderDir
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'       => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => (int) ceil($total / $perPage),
        ];
    }

    public function getById(int $id, bool $includeArchived = false): ?array
    {
        $archiveCond = $includeArchived ? '' : 'AND e.archived_at IS NULL';
        $stmt = $this->db->prepare(
            "SELECT e.*, c.name AS category_name, " . $this->quantityColumns() . "
             FROM " . TableNames::EQUIPMENT . " e
             LEFT JOIN " . TableNames::CATEGORY . " c ON c.id = e.id_category
             WHERE e.id = :id $archiveCond"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getBorrowableEquipment(): array
    {
        $stmt = $this->db->query(
            "SELECT e.id, e.name,
                    (SELECT COUNT(*) FROM " . TableNames::EQUIPMENT_UNIT . " eu
                     WHERE eu.id_equipment = e.id
                       AND eu.status = 'DISPONIBLE'
                       AND eu.condition IN ('NEUF', 'BON')) AS available_quantity
             FROM " . TableNames::EQUIPMENT . " e
             WHERE e.archived_at IS NULL
               AND EXISTS (SELECT 1 FROM " . TableNames::EQUIPMENT_UNIT . " eu
                           WHERE eu.id_equipment = e.id
                             AND eu.status = 'DISPONIBLE'
                             AND eu.condition IN ('NEUF', 'BON'))
             ORDER BY e.name ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFilterOptions(): array
    {
        $stmt = $this->db->query(
            "SELECT id, name FROM " . TableNames::EQUIPMENT . " ORDER BY name ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Crée l'équipement et, si $initialUnits > 0, autant d'unités (condition NEUF/BON, DISPONIBLE). */
    public function create(
        string $name,
        ?string $purchaseDate = null,
        ?float $purchasePrice = null,
        ?int $idCategory = null,
        int $initialUnits = 0,
        string $unitCondition = 'BON'
    ): int|false {
        if ($purchasePrice !== null && $purchasePrice < 0) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO " . TableNames::EQUIPMENT . " (name, purchase_date, purchase_price, id_category)
                 VALUES (:name, :purchase_date, :purchase_price, :id_category)"
            );
            $stmt->execute([
                ':name'           => trim($name),
                ':purchase_date'  => $purchaseDate ?: null,
                ':purchase_price' => $purchasePrice,
                ':id_category'    => $idCategory,
            ]);
            $equipmentId = (int) $this->db->lastInsertId();

            if ($initialUnits > 0) {
                $unitStmt = $this->db->prepare(
                    "INSERT INTO " . TableNames::EQUIPMENT_UNIT . " (id_equipment, condition, status)
                     VALUES (:id_equipment, :condition, 'DISPONIBLE')"
                );
                for ($i = 0; $i < $initialUnits; $i++) {
                    $unitStmt->execute([':id_equipment' => $equipmentId, ':condition' => $unitCondition]);
                }
            }

            $this->db->commit();
            return $equipmentId;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    public function update(
        int $id,
        string $name,
        ?string $purchaseDate = null,
        ?float $purchasePrice = null,
        ?int $idCategory = null
    ): bool {
        if ($purchasePrice !== null && $purchasePrice < 0) {
            return false;
        }

        try {
            $stmt = $this->db->prepare(
                "UPDATE " . TableNames::EQUIPMENT . "
                 SET name = :name, purchase_date = :purchase_date,
                     purchase_price = :purchase_price, id_category = :id_category
                 WHERE id = :id"
            );
            return $stmt->execute([
                ':name'           => trim($name),
                ':purchase_date'  => $purchaseDate ?: null,
                ':purchase_price' => $purchasePrice,
                ':id_category'    => $idCategory,
                ':id'             => $id,
            ]) && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    /** Archive l'équipement, sauf si une de ses unités est actuellement empruntée. */
    public function archive(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::EQUIPMENT . "
             SET archived_at = CURRENT_TIMESTAMP
             WHERE id = :id AND archived_at IS NULL
               AND NOT EXISTS (SELECT 1 FROM " . TableNames::EQUIPMENT_UNIT . " eu
                               WHERE eu.id_equipment = :id_check AND eu.status = 'EMPRUNTE')"
        );
        return $stmt->execute([':id' => $id, ':id_check' => $id]) && $stmt->rowCount() > 0;
    }

    public function restore(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::EQUIPMENT . "
             SET archived_at = NULL
             WHERE id = :id AND archived_at IS NOT NULL"
        );
        return $stmt->execute([':id' => $id]) && $stmt->rowCount() > 0;
    }

    public function deletePermanently(int $id): bool
    {
        try {
            $stmt = $this->db->prepare(
                "DELETE FROM " . TableNames::EQUIPMENT . "
                 WHERE id = :id AND archived_at IS NOT NULL
                   AND NOT EXISTS (SELECT 1 FROM " . TableNames::EQUIPMENT_UNIT . " eu
                                   WHERE eu.id_equipment = :unit_equipment_id)
                   AND NOT EXISTS (SELECT 1 FROM " . TableNames::LOAN_REQUEST_ITEM . " ri
                                   WHERE ri.id_equipment = :request_equipment_id)
                   AND NOT EXISTS (SELECT 1 FROM " . TableNames::LOAN_ITEM . " li
                                   WHERE li.id_equipment = :loan_equipment_id)"
            );
            return $stmt->execute([
                ':id' => $id,
                ':unit_equipment_id' => $id,
                ':request_equipment_id' => $id,
                ':loan_equipment_id' => $id,
            ]) && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getDashboardStats(): array
    {
        $stmt = $this->db->query(
            "SELECT
                (SELECT COUNT(*) FROM " . TableNames::EQUIPMENT . ") AS total_equipments,
                (SELECT COUNT(*) FROM " . TableNames::EQUIPMENT . " e
                  WHERE e.archived_at IS NULL
                    AND EXISTS (SELECT 1 FROM " . TableNames::EQUIPMENT_UNIT . " eu
                                WHERE eu.id_equipment = e.id AND eu.status = 'DISPONIBLE')) AS available_equipments,
                (SELECT COUNT(*) FROM " . TableNames::EQUIPMENT . " WHERE archived_at IS NOT NULL) AS archived_equipments,
                (SELECT COUNT(*) FROM " . TableNames::EQUIPMENT_UNIT . " eu
                  INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = eu.id_equipment
                  WHERE e.archived_at IS NULL AND eu.status = 'DISPONIBLE') AS total_available_units"
        );
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}
