<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use Throwable;

class LoanRequestModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function searchPaginated(
        ?int $userId = null,
        ?int $statusId = null,
        int $page = 1,
        int $perPage = 10,
        ?int $equipmentId = null,
        string $search = '',
        ?string $dateFrom = null,
        ?string $dateTo = null,
        string $sortBy = 'requested_at',
        string $sortDir = 'DESC'
    ): array {
        $where = [];
        $params = [];

        if ($userId !== null && $userId > 0) {
            $where[] = "r.id_user = :id_user";
            $params[':id_user'] = $userId;
        }

        if ($statusId !== null && $statusId > 0) {
            $where[] = "r.id_status = :id_status";
            $params[':id_status'] = $statusId;
        }

        if ($equipmentId !== null && $equipmentId > 0) {
            $where[] = "EXISTS (SELECT 1 FROM " . TableNames::LOAN_REQUEST_ITEM . " filter_ri
                                WHERE filter_ri.id_request = r.id AND filter_ri.id_equipment = :id_equipment)";
            $params[':id_equipment'] = $equipmentId;
        }

        if ($search !== '') {
            $where[] = "(u.username LIKE :search_user OR u.first_name LIKE :search_first_name
                         OR u.last_name LIKE :search_last_name OR r.reason LIKE :search_reason
                         OR EXISTS (SELECT 1 FROM " . TableNames::LOAN_REQUEST_ITEM . " search_ri
                                    INNER JOIN " . TableNames::EQUIPMENT . " search_e
                                        ON search_e.id = search_ri.id_equipment
                                    WHERE search_ri.id_request = r.id AND search_e.name LIKE :search_equipment))";
            $pattern = '%' . trim($search) . '%';
            $params[':search_user'] = $pattern;
            $params[':search_first_name'] = $pattern;
            $params[':search_last_name'] = $pattern;
            $params[':search_reason'] = $pattern;
            $params[':search_equipment'] = $pattern;
        }

        if ($dateFrom !== null) {
            $where[] = "date(r.requested_at) >= :date_from";
            $params[':date_from'] = $dateFrom;
        }

        if ($dateTo !== null) {
            $where[] = "date(r.requested_at) <= :date_to";
            $params[':date_to'] = $dateTo;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $allowedSort = [
            'id' => 'r.id',
            'requested_at' => 'r.requested_at',
            'desired_borrow_date' => 'r.desired_borrow_date',
            'expected_return_date' => 'r.expected_return_date',
            'status' => 's.name',
            'requester' => 'u.last_name',
        ];
        $orderCol = $allowedSort[$sortBy] ?? 'r.requested_at';
        $orderDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';

        $from = " FROM " . TableNames::LOAN_REQUEST . " r
                  INNER JOIN " . TableNames::USER . " u ON u.id = r.id_user
                  INNER JOIN " . TableNames::REQUEST_STATUS . " s ON s.id = r.id_status ";
        $countStmt = $this->db->prepare("SELECT COUNT(*) $from $whereSql");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, min(100, $perPage));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT r.*,
                       u.username, u.first_name, u.last_name,
                       s.name AS status_name,
                       (SELECT COUNT(*) FROM " . TableNames::LOAN_REQUEST_ITEM . " ri WHERE ri.id_request = r.id) AS item_count
                $from
                $whereSql
                ORDER BY $orderCol $orderDir, r.id DESC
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
            "SELECT r.*, u.username, u.first_name, u.last_name, u.email,
                    s.name AS status_name
             FROM " . TableNames::LOAN_REQUEST . " r
             INNER JOIN " . TableNames::USER . " u ON u.id = r.id_user
             INNER JOIN " . TableNames::REQUEST_STATUS . " s ON s.id = r.id_status
             WHERE r.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getItemsByRequestId(int $requestId): array
    {
        $stmt = $this->db->prepare(
            "SELECT ri.id, ri.id_request, ri.id_equipment, ri.quantity, e.name AS equipment_name
             FROM " . TableNames::LOAN_REQUEST_ITEM . " ri
             INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = ri.id_equipment
             WHERE ri.id_request = :id_request
             ORDER BY e.name ASC"
        );
        $stmt->execute([':id_request' => $requestId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crée une demande et ses lignes en une transaction.
     * @param array $items liste de ['id_equipment' => int, 'quantity' => int]
     */
    public function create(
        int $userId,
        int $pendingStatusId,
        string $reason,
        string $desiredBorrowDate,
        string $expectedReturnDate,
        array $items
    ): int|false {
        if ($expectedReturnDate <= $desiredBorrowDate || trim($reason) === '' || empty($items)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO " . TableNames::LOAN_REQUEST . "
                    (id_user, id_status, reason, desired_borrow_date, expected_return_date)
                 VALUES (:id_user, :id_status, :reason, :desired, :expected)"
            );
            $stmt->execute([
                ':id_user'   => $userId,
                ':id_status' => $pendingStatusId,
                ':reason'    => trim($reason),
                ':desired'   => $desiredBorrowDate,
                ':expected'  => $expectedReturnDate,
            ]);
            $requestId = (int) $this->db->lastInsertId();

            $itemStmt = $this->db->prepare(
                "INSERT INTO " . TableNames::LOAN_REQUEST_ITEM . " (id_request, id_equipment, quantity)
                 VALUES (:id_request, :id_equipment, :quantity)
                 ON CONFLICT (id_request, id_equipment) DO UPDATE SET quantity = quantity + excluded.quantity"
            );
            foreach ($items as $item) {
                if (!\is_array($item)) {
                    throw new \InvalidArgumentException('Ligne de demande invalide');
                }
                $qty = (int) ($item['quantity'] ?? 1);
                $eqId = (int) ($item['id_equipment'] ?? 0);
                if ($qty < 1 || $eqId < 1) {
                    throw new \InvalidArgumentException('Ligne de demande invalide');
                }
                $itemStmt->execute([
                    ':id_request'   => $requestId,
                    ':id_equipment' => $eqId,
                    ':quantity'     => $qty,
                ]);
            }

            $this->db->commit();
            return $requestId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Loan request creation failed: ' . $e->getMessage());
            return false;
        }
    }

    public function updateStatus(int $id, int $statusId, ?string $rejectionReason = null): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::LOAN_REQUEST . "
             SET id_status = :id_status, rejection_reason = :rejection_reason
             WHERE id = :id"
        );
        return $stmt->execute([
            ':id_status'        => $statusId,
            ':rejection_reason' => ($rejectionReason !== null && trim($rejectionReason) !== '') ? trim($rejectionReason) : null,
            ':id'               => $id,
        ]);
    }

    public function updateDetails(
        int $id,
        int $statusId,
        string $reason,
        string $desiredBorrowDate,
        string $expectedReturnDate,
        ?string $rejectionReason = null
    ): bool {
        $desired = \DateTimeImmutable::createFromFormat('!Y-m-d', $desiredBorrowDate);
        $expected = \DateTimeImmutable::createFromFormat('!Y-m-d', $expectedReturnDate);
        if ($id < 1 || $statusId < 1 || trim($reason) === '' || strlen($reason) > 2000 ||
            $desired === false || $desired->format('Y-m-d') !== $desiredBorrowDate ||
            $expected === false || $expected->format('Y-m-d') !== $expectedReturnDate ||
            $expectedReturnDate <= $desiredBorrowDate ||
            ($rejectionReason !== null && strlen($rejectionReason) > 1000)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $statusStmt = $this->db->prepare(
                "SELECT name FROM " . TableNames::REQUEST_STATUS . " WHERE id = :id"
            );
            $statusStmt->execute([':id' => $statusId]);
            $statusName = $statusStmt->fetchColumn();
            if ($statusName === false ||
                ($statusName === 'REFUSEE' && ($rejectionReason === null || trim($rejectionReason) === ''))) {
                $this->db->rollBack();
                return false;
            }

            $loanStmt = $this->db->prepare(
                "SELECT borrowed_at FROM " . TableNames::LOAN . " WHERE id_request = :id"
            );
            $loanStmt->execute([':id' => $id]);
            $borrowedAt = $loanStmt->fetchColumn();
            $hasLoan = $borrowedAt !== false;
            if (($hasLoan && $statusName !== 'ACCEPTEE') || (!$hasLoan && $statusName === 'ACCEPTEE')) {
                $this->db->rollBack();
                return false;
            }

            if ($hasLoan) {
                $dueAt = $expectedReturnDate . ' 23:59:59';
                $updateLoan = $this->db->prepare(
                    "UPDATE " . TableNames::LOAN . "
                     SET due_at = :due_at
                     WHERE id_request = :id_request AND :due_at_check > borrowed_at"
                );
                $updateLoan->execute([
                    ':due_at' => $dueAt,
                    ':id_request' => $id,
                    ':due_at_check' => $dueAt,
                ]);
                if ($updateLoan->rowCount() !== 1) {
                    $this->db->rollBack();
                    return false;
                }
            }

            $stmt = $this->db->prepare(
                "UPDATE " . TableNames::LOAN_REQUEST . "
                 SET id_status = :id_status, reason = :reason,
                     desired_borrow_date = :desired, expected_return_date = :expected,
                     rejection_reason = :rejection_reason
                 WHERE id = :id"
            );
            $stmt->execute([
                ':id_status' => $statusId,
                ':reason' => trim($reason),
                ':desired' => $desiredBorrowDate,
                ':expected' => $expectedReturnDate,
                ':rejection_reason' => ($rejectionReason !== null && trim($rejectionReason) !== '')
                    ? trim($rejectionReason)
                    : null,
                ':id' => $id,
            ]);
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Unable to update loan request: ' . $e->getMessage());
            return false;
        }
    }

    /** Rejette une demande avec un motif (obligatoire). */
    public function reject(int $id, int $rejectedStatusId, string $rejectionReason): bool
    {
        if (trim($rejectionReason) === '') {
            return false;
        }
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::LOAN_REQUEST . "
             SET id_status = :rejected_status, rejection_reason = :rejection_reason
             WHERE id = :id
               AND id_status = (SELECT id FROM " . TableNames::REQUEST_STATUS . " WHERE name = 'EN_ATTENTE')"
        );
        return $stmt->execute([
            ':rejected_status' => $rejectedStatusId,
            ':rejection_reason' => trim($rejectionReason),
            ':id' => $id,
        ]) && $stmt->rowCount() > 0;
    }

    public function cancelPending(int $id, int $userId, int $cancelledStatusId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::LOAN_REQUEST . "
             SET id_status = :cancelled_status
             WHERE id = :id AND id_user = :id_user
               AND id_status = (SELECT id FROM " . TableNames::REQUEST_STATUS . " WHERE name = 'EN_ATTENTE')"
        );
        return $stmt->execute([
            ':cancelled_status' => $cancelledStatusId,
            ':id' => $id,
            ':id_user' => $userId,
        ]) && $stmt->rowCount() > 0;
    }

    public function hasLoan(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM " . TableNames::LOAN . " WHERE id_request = :id");
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function getDashboardStats(): array
    {
        $stmt = $this->db->query(
            "SELECT s.name AS status_name, COUNT(r.id) AS total
             FROM " . TableNames::REQUEST_STATUS . " s
             LEFT JOIN " . TableNames::LOAN_REQUEST . " r ON r.id_status = s.id
             GROUP BY s.id, s.name
             ORDER BY s.id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDailyRequestCounts(\DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        if ($end <= $start) {
            throw new \InvalidArgumentException('La fin de période doit suivre son début.');
        }

        $stmt = $this->db->prepare(
            "SELECT date(requested_at) AS request_date, COUNT(*) AS total
             FROM " . TableNames::LOAN_REQUEST . "
             WHERE requested_at >= :start_at AND requested_at < :end_at
             GROUP BY date(requested_at)
             ORDER BY request_date ASC"
        );
        $stmt->execute([
            ':start_at' => $start->format('Y-m-d H:i:s'),
            ':end_at' => $end->format('Y-m-d H:i:s'),
        ]);

        $counts = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[(string) $row['request_date']] = (int) $row['total'];
        }
        return $counts;
    }
}
