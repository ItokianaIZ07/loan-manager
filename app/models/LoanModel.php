<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use Throwable;

class LoanModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function searchPaginated(
        ?int $userId = null,
        ?int $equipmentId = null,
        ?int $statusId = null,
        int $page = 1,
        int $perPage = 10
    ): array {
        $where = [];
        $params = [];

        if ($userId !== null && $userId > 0) {
            $where[] = "l.id_user = :id_user";
            $params[':id_user'] = $userId;
        }

        if ($equipmentId !== null && $equipmentId > 0) {
            $where[] = "l.id_equipment = :id_equipment";
            $params[':id_equipment'] = $equipmentId;
        }

        if ($statusId !== null && $statusId > 0) {
            $where[] = "l.id_status = :id_status";
            $params[':id_status'] = $statusId;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM " . TableNames::LOAN . " l $whereSql");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, min(100, $perPage));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT
                    l.*,
                    u.username,
                    e.name AS equipment_name,
                    s.name AS status_name
                FROM " . TableNames::LOAN . " l
                INNER JOIN " . TableNames::USER . " u ON u.id = l.id_user
                INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = l.id_equipment
                INNER JOIN " . TableNames::STATUS . " s ON s.id = l.id_status
                $whereSql
                ORDER BY l.created_at DESC, l.id DESC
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

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                l.*,
                u.username,
                e.name AS equipment_name,
                e.available_quantity,
                s.name AS status_name
             FROM " . TableNames::LOAN . " l
             INNER JOIN " . TableNames::USER . " u ON u.id = l.id_user
             INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = l.id_equipment
             INNER JOIN " . TableNames::STATUS . " s ON s.id = l.id_status
             WHERE l.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getHistoryByEquipmentId(int $equipmentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                l.id,
                l.quantity,
                l.reason,
                l.borrowed_at,
                l.due_at,
                l.returned_at,
                l.created_at,
                u.username,
                s.name AS status_name
             FROM " . TableNames::LOAN . " l
             INNER JOIN " . TableNames::USER . " u ON u.id = l.id_user
             INNER JOIN " . TableNames::STATUS . " s ON s.id = l.id_status
             WHERE l.id_equipment = :id_equipment
             ORDER BY l.created_at DESC"
        );
        $stmt->execute([':id_equipment' => $equipmentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createWithStockDecrement(
        int $equipmentId,
        int $userId,
        int $pendingStatusId,
        int $quantity,
        string $reason,
        string $borrowedAt,
        string $dueAt
    ): int|false {
        if ($quantity < 1 || $dueAt < $borrowedAt) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            $stockStmt = $this->db->prepare(
                "UPDATE " . TableNames::EQUIPMENT . "
                 SET available_quantity = available_quantity - :qty
                 WHERE id = :id_equipment
                   AND archived_at IS NULL
                   AND available_quantity >= :qty_check"
            );
            $stockStmt->execute([
                ':qty'          => $quantity,
                ':id_equipment' => $equipmentId,
                ':qty_check'    => $quantity,
            ]);

            if ($stockStmt->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }

            $insertStmt = $this->db->prepare(
                "INSERT INTO " . TableNames::LOAN . " (id_equipment, id_user, id_status, quantity, reason, borrowed_at, due_at)
                 VALUES (:id_equipment, :id_user, :id_status, :quantity, :reason, :borrowed_at, :due_at)"
            );
            $insertStmt->execute([
                ':id_equipment' => $equipmentId,
                ':id_user'      => $userId,
                ':id_status'    => $pendingStatusId,
                ':quantity'     => $quantity,
                ':reason'       => trim($reason),
                ':borrowed_at'  => $borrowedAt,
                ':due_at'       => $dueAt,
            ]);

            $loanId = (int) $this->db->lastInsertId();
            $this->db->commit();
            return $loanId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    public function updateStatusAndStock(int $loanId, int $newStatusId, string $newStatusName, ?string $returnedAt = null): bool
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "SELECT l.id_equipment, l.quantity, s.name AS current_status
                 FROM " . TableNames::LOAN . " l
                 INNER JOIN " . TableNames::STATUS . " s ON s.id = l.id_status
                 WHERE l.id = :id"
            );
            $stmt->execute([':id' => $loanId]);
            $loan = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$loan) {
                $this->db->rollBack();
                return false;
            }

            $prevStatus = (string) $loan['current_status'];
            $qty = (int) $loan['quantity'];
            $eqId = (int) $loan['id_equipment'];

            // $wasHoldingStock (bool) : indique si l'ANCIEN statut du prêt immobilisait déjà
            // du stock (true pour 'pending', 'active', 'late' ; false pour 'returned', 'cancelled').
            $wasHoldingStock = in_array($prevStatus, ['pending', 'active', 'late'], true);

            // $willHoldStock (bool) : indique si le NOUVEAU statut choisi va immobiliser
            // du stock (true pour 'pending', 'active', 'late' ; false pour 'returned', 'cancelled').
            $willHoldStock = in_array($newStatusName, ['pending', 'active', 'late'], true);
            
            if ($wasHoldingStock && !$willHoldStock) {
                $restoreStmt = $this->db->prepare(
                    "UPDATE " . TableNames::EQUIPMENT . "
                     SET available_quantity = MIN(total_quantity, available_quantity + :qty)
                     WHERE id = :id_equipment"
                );
                $restoreStmt->execute([':qty' => $qty, ':id_equipment' => $eqId]);
            } elseif (!$wasHoldingStock && $willHoldStock) {
                $takeStmt = $this->db->prepare(
                    "UPDATE " . TableNames::EQUIPMENT . "
                     SET available_quantity = available_quantity - :qty
                     WHERE id = :id_equipment AND available_quantity >= :qty_check"
                );
                $takeStmt->execute([':qty' => $qty, ':id_equipment' => $eqId, ':qty_check' => $qty]);
                if ($takeStmt->rowCount() === 0) {
                    $this->db->rollBack();
                    return false;
                }
            }

            $updStmt = $this->db->prepare(
                "UPDATE " . TableNames::LOAN . "
                 SET id_status = :id_status,
                     returned_at = COALESCE(:returned_at, returned_at)
                 WHERE id = :id"
            );
            $updStmt->execute([
                ':id_status'   => $newStatusId,
                ':returned_at' => $returnedAt,
                ':id'          => $loanId,
            ]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    public function getDashboardStats(?string $sinceDate = null): array
    {
        $where = [];
        $params = [];

        if ($sinceDate !== null && $sinceDate !== '') {
            $where[] = "l.created_at >= :since_date";
            $params[':since_date'] = $sinceDate;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS total_loans,
                SUM(CASE WHEN s.name = 'pending' THEN 1 ELSE 0 END) AS pending_loans,
                SUM(CASE WHEN s.name = 'active' THEN 1 ELSE 0 END) AS active_loans,
                SUM(CASE WHEN s.name = 'returned' THEN 1 ELSE 0 END) AS returned_loans,
                SUM(CASE WHEN s.name = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_loans,
                SUM(CASE WHEN s.name != 'returned' AND s.name != 'cancelled' AND datetime(l.due_at) < datetime('now') THEN 1 ELSE 0 END) AS late_loans
             FROM " . TableNames::LOAN . " l
             INNER JOIN " . TableNames::STATUS . " s ON s.id = l.id_status
             $whereSql"
        );
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}