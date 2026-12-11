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
        int $perPage = 10,
        string $search = '',
        ?string $dateFrom = null,
        ?string $dateTo = null,
        string $sortBy = 'created_at',
        string $sortDir = 'DESC'
    ): array {
        $where = [];
        $params = [];

        if ($userId !== null && $userId > 0) {
            $where[] = "r.id_user = :id_user";
            $params[':id_user'] = $userId;
        }

        if ($equipmentId !== null && $equipmentId > 0) {
            $where[] = "EXISTS (SELECT 1 FROM " . TableNames::LOAN_ITEM . " li
                                WHERE li.id_loan = l.id AND li.id_equipment = :id_equipment)";
            $params[':id_equipment'] = $equipmentId;
        }

        if ($statusId !== null && $statusId > 0) {
            $where[] = "l.id_status = :id_status";
            $params[':id_status'] = $statusId;
        }

        if ($search !== '') {
            $where[] = "(u.username LIKE :search_user OR u.first_name LIKE :search_first_name
                         OR u.last_name LIKE :search_last_name
                         OR EXISTS (SELECT 1 FROM " . TableNames::LOAN_ITEM . " search_li
                                    INNER JOIN " . TableNames::EQUIPMENT . " search_e
                                        ON search_e.id = search_li.id_equipment
                                    WHERE search_li.id_loan = l.id AND search_e.name LIKE :search_equipment))";
            $pattern = '%' . trim($search) . '%';
            $params[':search_user'] = $pattern;
            $params[':search_first_name'] = $pattern;
            $params[':search_last_name'] = $pattern;
            $params[':search_equipment'] = $pattern;
        }

        if ($dateFrom !== null) {
            $where[] = "date(l.borrowed_at) >= :date_from";
            $params[':date_from'] = $dateFrom;
        }

        if ($dateTo !== null) {
            $where[] = "date(l.borrowed_at) <= :date_to";
            $params[':date_to'] = $dateTo;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $allowedSort = [
            'id' => 'l.id',
            'borrowed_at' => 'l.borrowed_at',
            'due_at' => 'l.due_at',
            'status' => 's.label',
            'borrower' => 'u.last_name',
        ];
        $orderCol = $allowedSort[$sortBy] ?? 'l.created_at';
        $orderDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';

        $from = " FROM " . TableNames::LOAN . " l
                  INNER JOIN " . TableNames::LOAN_REQUEST . " r ON r.id = l.id_request
                  INNER JOIN " . TableNames::USER . " u ON u.id = r.id_user
                  INNER JOIN " . TableNames::LOAN_STATUS . " s ON s.id = l.id_status ";

        $countStmt = $this->db->prepare("SELECT COUNT(*) $from $whereSql");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, min(100, $perPage));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT l.*, r.id_user, r.reason, u.username, u.first_name, u.last_name,
                       s.label AS status_label,
                       (SELECT COUNT(*) FROM " . TableNames::LOAN_ITEM . " li WHERE li.id_loan = l.id) AS item_count,
                       (SELECT COUNT(*) FROM " . TableNames::RETURN_RECORD . " rr WHERE rr.id_loan = l.id) AS return_count
                $from
                $whereSql
                ORDER BY $orderCol $orderDir, l.id DESC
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
            "SELECT l.*, r.id_user, r.reason, r.desired_borrow_date, r.expected_return_date,
                    u.username, u.first_name, u.last_name, u.email,
                    s.label AS status_label
             FROM " . TableNames::LOAN . " l
             INNER JOIN " . TableNames::LOAN_REQUEST . " r ON r.id = l.id_request
             INNER JOIN " . TableNames::USER . " u ON u.id = r.id_user
             INNER JOIN " . TableNames::LOAN_STATUS . " s ON s.id = l.id_status
             WHERE l.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getByRequestId(int $requestId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM " . TableNames::LOAN . " WHERE id_request = :id");
        $stmt->execute([':id' => $requestId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getOutstandingLoans(): array
    {
        $stmt = $this->db->query(
            "SELECT l.id, l.due_at, r.id_user, u.username, u.first_name, u.last_name,
                    (SELECT COUNT(*) FROM " . TableNames::LOAN_ITEM . " li
                     WHERE li.id_loan = l.id
                       AND NOT EXISTS (SELECT 1 FROM " . TableNames::RETURN_ITEM . " ri
                                       WHERE ri.id_loan_item = li.id)) AS pending_units
             FROM " . TableNames::LOAN . " l
             INNER JOIN " . TableNames::LOAN_REQUEST . " r ON r.id = l.id_request
             INNER JOIN " . TableNames::USER . " u ON u.id = r.id_user
             WHERE EXISTS (SELECT 1 FROM " . TableNames::LOAN_ITEM . " li
                           WHERE li.id_loan = l.id
                             AND NOT EXISTS (SELECT 1 FROM " . TableNames::RETURN_ITEM . " ri
                                             WHERE ri.id_loan_item = li.id))
             ORDER BY l.due_at ASC, l.id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getHistoryByEquipmentId(int $equipmentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT l.id, l.borrowed_at, l.due_at, l.created_at,
                    u.username, s.label AS status_label,
                    li.id_equipment_unit
             FROM " . TableNames::LOAN_ITEM . " li
             INNER JOIN " . TableNames::LOAN . " l ON l.id = li.id_loan
             INNER JOIN " . TableNames::LOAN_REQUEST . " r ON r.id = l.id_request
             INNER JOIN " . TableNames::USER . " u ON u.id = r.id_user
             INNER JOIN " . TableNames::LOAN_STATUS . " s ON s.id = l.id_status
             WHERE li.id_equipment = :id_equipment
             ORDER BY l.created_at DESC"
        );
        $stmt->execute([':id_equipment' => $equipmentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Transforme une demande validée en prêt, en une transaction :
     *  - crée le prêt (1 prêt max par demande)
     *  - crée un loan_item par unité attribuée
     *  - passe chaque unité à EMPRUNTE
     *  - (optionnel) change le statut de la demande
     *
     * @param array $assignments liste de ['id_request_item' => int, 'id_equipment_unit' => int]
     *                           (le nombre d'unités par ligne doit égaler sa quantité demandée)
     */
    public function createFromRequest(
        int $requestId,
        int $loanStatusId,
        string $borrowedAt,
        string $dueAt,
        array $assignments,
        ?int $approvedRequestStatusId = null,
        ?int $pendingRequestStatusId = null
    ): int|false {
        if ($dueAt <= $borrowedAt || empty($assignments)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            // Un seul prêt par demande
            $existsStmt = $this->db->prepare("SELECT COUNT(*) FROM " . TableNames::LOAN . " WHERE id_request = :id");
            $existsStmt->execute([':id' => $requestId]);
            if ((int) $existsStmt->fetchColumn() > 0) {
                $this->db->rollBack();
                return false;
            }

            if ($pendingRequestStatusId !== null) {
                $requestStmt = $this->db->prepare(
                    "SELECT id_status FROM " . TableNames::LOAN_REQUEST . " WHERE id = :id"
                );
                $requestStmt->execute([':id' => $requestId]);
                if ((int) $requestStmt->fetchColumn() !== $pendingRequestStatusId) {
                    $this->db->rollBack();
                    return false;
                }
            }

            // Lignes de la demande : id => [id_equipment, quantity]
            $itemsStmt = $this->db->prepare(
                "SELECT ri.id, ri.id_equipment, ri.quantity
                 FROM " . TableNames::LOAN_REQUEST_ITEM . " ri
                 INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = ri.id_equipment
                 WHERE ri.id_request = :id AND e.archived_at IS NULL"
            );
            $itemsStmt->execute([':id' => $requestId]);
            $requestItems = [];
            foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $ri) {
                $requestItems[(int) $ri['id']] = ['id_equipment' => (int) $ri['id_equipment'], 'quantity' => (int) $ri['quantity']];
            }

            // Vérifie que chaque ligne reçoit exactement la quantité demandée
            $counts = [];
            $assignedUnits = [];
            foreach ($assignments as $a) {
                if (!\is_array($a)) {
                    $this->db->rollBack();
                    return false;
                }
                $riId = (int) ($a['id_request_item'] ?? 0);
                $unitId = (int) ($a['id_equipment_unit'] ?? 0);
                if ($riId < 1 || $unitId < 1 || isset($assignedUnits[$unitId])) {
                    $this->db->rollBack();
                    return false;
                }
                if (!isset($requestItems[$riId])) {
                    $this->db->rollBack();
                    return false;
                }
                $assignedUnits[$unitId] = true;
                $counts[$riId] = ($counts[$riId] ?? 0) + 1;
            }
            if (\count($requestItems) === 0) {
                $this->db->rollBack();
                return false;
            }
            foreach ($requestItems as $riId => $ri) {
                if (($counts[$riId] ?? 0) !== $ri['quantity']) {
                    $this->db->rollBack();
                    return false;
                }
            }

            $loanStmt = $this->db->prepare(
                "INSERT INTO " . TableNames::LOAN . " (id_request, id_status, borrowed_at, due_at)
                 VALUES (:id_request, :id_status, :borrowed_at, :due_at)"
            );
            $loanStmt->execute([
                ':id_request'  => $requestId,
                ':id_status'   => $loanStatusId,
                ':borrowed_at' => $borrowedAt,
                ':due_at'      => $dueAt,
            ]);
            $loanId = (int) $this->db->lastInsertId();

            $itemStmt = $this->db->prepare(
                "INSERT INTO " . TableNames::LOAN_ITEM . " (id_loan, id_request_item, id_equipment, id_equipment_unit)
                 VALUES (:id_loan, :id_request_item, :id_equipment, :id_unit)"
            );
            // Réserve l'unité seulement si elle est bien DISPONIBLE, de la bonne famille et en bon état
            $unitStmt = $this->db->prepare(
                "UPDATE " . TableNames::EQUIPMENT_UNIT . "
                 SET status = 'EMPRUNTE'
                 WHERE id = :id AND id_equipment = :id_equipment
                   AND status = 'DISPONIBLE' AND condition IN ('NEUF', 'BON')
                   AND EXISTS (SELECT 1 FROM " . TableNames::EQUIPMENT . " e
                               WHERE e.id = :id_equipment AND e.archived_at IS NULL)"
            );

            foreach ($assignments as $a) {
                $riId = (int) $a['id_request_item'];
                $unitId = (int) $a['id_equipment_unit'];
                $eqId = $requestItems[$riId]['id_equipment'];

                $unitStmt->execute([':id' => $unitId, ':id_equipment' => $eqId]);
                if ($unitStmt->rowCount() === 0) {
                    $this->db->rollBack();
                    return false;
                }

                $itemStmt->execute([
                    ':id_loan'         => $loanId,
                    ':id_request_item' => $riId,
                    ':id_equipment'    => $eqId,
                    ':id_unit'         => $unitId,
                ]);
            }

            if ($approvedRequestStatusId !== null) {
                $reqStmt = $this->db->prepare(
                    "UPDATE " . TableNames::LOAN_REQUEST . " SET id_status = :id_status
                     WHERE id = :id" . ($pendingRequestStatusId !== null ? " AND id_status = :pending_status" : '')
                );
                $requestParams = [':id_status' => $approvedRequestStatusId, ':id' => $requestId];
                if ($pendingRequestStatusId !== null) {
                    $requestParams[':pending_status'] = $pendingRequestStatusId;
                }
                $reqStmt->execute($requestParams);
                if ($pendingRequestStatusId !== null && $reqStmt->rowCount() === 0) {
                    $this->db->rollBack();
                    return false;
                }
            }

            $this->db->commit();
            return $loanId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Loan creation failed: ' . $e->getMessage());
            return false;
        }
    }

    public function updateStatus(int $loanId, int $statusId): bool
    {
        $stmt = $this->db->prepare("UPDATE " . TableNames::LOAN . " SET id_status = :id_status WHERE id = :id");
        return $stmt->execute([':id_status' => $statusId, ':id' => $loanId]);
    }

    public function updateDueDate(int $loanId, string $dueAt): bool
    {
        $loan = $this->getById($loanId);
        return $loan !== null && $this->updateDates($loanId, (string) $loan['borrowed_at'], $dueAt);
    }

    public function updateDates(int $loanId, string $borrowedAt, string $dueAt): bool
    {
        $borrowed = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $borrowedAt);
        $due = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $dueAt);
        if ($loanId < 1 || $borrowed === false || $borrowed->format('Y-m-d H:i:s') !== $borrowedAt ||
            $due === false || $due->format('Y-m-d H:i:s') !== $dueAt || $dueAt <= $borrowedAt ||
            $borrowed > new \DateTimeImmutable()) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $loanStmt = $this->db->prepare(
                "SELECT id_request FROM " . TableNames::LOAN . " WHERE id = :id"
            );
            $loanStmt->execute([':id' => $loanId]);
            $requestId = $loanStmt->fetchColumn();
            if ($requestId === false) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                "UPDATE " . TableNames::LOAN . "
                 SET borrowed_at = :borrowed_at, due_at = :due_at
                 WHERE id = :id
                   AND NOT EXISTS (
                        SELECT 1 FROM " . TableNames::RETURN_RECORD . " rr
                        WHERE rr.id_loan = :loan_id AND rr.returned_at < :borrowed_at_check
                   )"
            );
            $stmt->execute([
                ':borrowed_at' => $borrowedAt,
                ':due_at' => $dueAt,
                ':id' => $loanId,
                ':loan_id' => $loanId,
                ':borrowed_at_check' => $borrowedAt,
            ]);
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $requestStmt = $this->db->prepare(
                "UPDATE " . TableNames::LOAN_REQUEST . "
                 SET expected_return_date = :expected_return_date WHERE id = :id"
            );
            $requestStmt->execute([
                ':expected_return_date' => substr($dueAt, 0, 10),
                ':id' => (int) $requestId,
            ]);
            if ($requestStmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Unable to update loan dates: ' . $e->getMessage());
            return false;
        }
    }

    /** Prêts en retard : échéance dépassée et au moins une unité pas encore rendue. */
    public function getLateLoans(): array
    {
        $stmt = $this->db->query(
            "SELECT l.id, l.due_at, u.username, u.email, s.label AS status_label,
                    (SELECT COUNT(*) FROM " . TableNames::LOAN_ITEM . " li
                      WHERE li.id_loan = l.id
                        AND NOT EXISTS (SELECT 1 FROM " . TableNames::RETURN_ITEM . " ri WHERE ri.id_loan_item = li.id)) AS pending_units
             FROM " . TableNames::LOAN . " l
             INNER JOIN " . TableNames::LOAN_REQUEST . " r ON r.id = l.id_request
             INNER JOIN " . TableNames::USER . " u ON u.id = r.id_user
             INNER JOIN " . TableNames::LOAN_STATUS . " s ON s.id = l.id_status
             WHERE datetime(l.due_at) < datetime('now')
               AND EXISTS (SELECT 1 FROM " . TableNames::LOAN_ITEM . " li
                           WHERE li.id_loan = l.id
                             AND NOT EXISTS (SELECT 1 FROM " . TableNames::RETURN_ITEM . " ri WHERE ri.id_loan_item = li.id))
             ORDER BY l.due_at ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDashboardStats(?string $sinceDate = null): array
    {
        $where = '';
        $params = [];
        if ($sinceDate !== null && $sinceDate !== '') {
            $where = "WHERE l.created_at >= :since_date";
            $params[':since_date'] = $sinceDate;
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total_loans,
                    SUM(CASE WHEN datetime(l.due_at) < datetime('now')
                              AND EXISTS (SELECT 1 FROM " . TableNames::LOAN_ITEM . " li
                                          WHERE li.id_loan = l.id
                                            AND NOT EXISTS (SELECT 1 FROM " . TableNames::RETURN_ITEM . " ri WHERE ri.id_loan_item = li.id))
                             THEN 1 ELSE 0 END) AS late_loans
             FROM " . TableNames::LOAN . " l
             $where"
        );
        $stmt->execute($params);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        // Répartition par statut (les libellés viennent de la table loan_status)
        $byStatus = $this->db->prepare(
            "SELECT s.label AS status_label, COUNT(l.id) AS total
             FROM " . TableNames::LOAN_STATUS . " s
             LEFT JOIN " . TableNames::LOAN . " l ON l.id_status = s.id " . ($where !== '' ? "AND l.created_at >= :since_date" : '') . "
             GROUP BY s.id, s.label
             ORDER BY s.id ASC"
        );
        $byStatus->execute($params);
        $stats['by_status'] = $byStatus->fetchAll(PDO::FETCH_ASSOC);

        return $stats;
    }
}
