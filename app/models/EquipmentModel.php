<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use PDOException;

class EquipmentModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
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
            'total_quantity'     => 'e.total_quantity',
            'available_quantity' => 'e.available_quantity',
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

        if ($onlyAvailable === true) {
            $where[] = "e.available_quantity > 0";
        } elseif ($onlyAvailable === false) {
            $where[] = "e.available_quantity <= 0";
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM " . TableNames::EQUIPMENT . " e LEFT JOIN " . TableNames::CATEGORY . " c ON c.id = e.id_category $whereSql"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, min(100, $perPage));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT e.*, c.name AS category_name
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
            "SELECT e.*, c.name AS category_name
             FROM " . TableNames::EQUIPMENT . " e
             LEFT JOIN " . TableNames::CATEGORY . " c ON c.id = e.id_category
             WHERE e.id = :id $archiveCond"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(string $name, int $totalQuantity, ?int $idCategory = null): int|false
    {
        $qty = max(1, $totalQuantity);
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO " . TableNames::EQUIPMENT . " (name, total_quantity, available_quantity, archived_at, id_category)
                 VALUES (:name, :total_qty, :avail_qty, NULL, :id_category)"
            );
            $stmt->execute([
                ':name'        => trim($name),
                ':total_qty'   => $qty,
                ':avail_qty'   => $qty,
                ':id_category' => $idCategory,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function update(int $id, string $name, int $totalQuantity, int $availableQuantity, ?int $idCategory = null): bool
    {
        if ($totalQuantity < 1 || $availableQuantity < 0 || $availableQuantity > $totalQuantity) {
            return false;
        }

        try {
            $stmt = $this->db->prepare(
                "UPDATE " . TableNames::EQUIPMENT . "
                 SET name = :name,
                     total_quantity = :total_qty,
                     available_quantity = :avail_qty,
                     id_category = :id_category
                 WHERE id = :id"
            );
            return $stmt->execute([
                ':name'        => trim($name),
                ':total_qty'   => $totalQuantity,
                ':avail_qty'   => $availableQuantity,
                ':id_category' => $idCategory,
                ':id'          => $id,
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function archive(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::EQUIPMENT . "
             SET archived_at = CURRENT_TIMESTAMP
             WHERE id = :id AND archived_at IS NULL"
        );
        return $stmt->execute([':id' => $id]) && $stmt->rowCount() > 0;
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

    public function getDashboardStats(): array
    {
        $stmt = $this->db->query(
            "SELECT
                COUNT(*) AS total_equipments,
                SUM(CASE WHEN archived_at IS NULL AND available_quantity > 0 THEN 1 ELSE 0 END) AS available_equipments,
                SUM(CASE WHEN archived_at IS NOT NULL THEN 1 ELSE 0 END) AS archived_equipments,
                COALESCE(SUM(CASE WHEN archived_at IS NULL THEN available_quantity ELSE 0 END), 0) AS total_available_units
             FROM " . TableNames::EQUIPMENT
        );
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}