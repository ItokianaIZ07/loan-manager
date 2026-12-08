<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use Throwable;

class ReturnRecordModel
{
    /** Statut de l'unité après retour, selon l'état constaté. */
    private const UNIT_STATUS_BY_CONDITION = [
        'NEUF'         => 'DISPONIBLE',
        'BON'          => 'DISPONIBLE',
        'ENDOMMAGE'    => 'MAINTENANCE',
        'HORS_SERVICE' => 'RETIRE',
    ];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT rr.*, r.id_user, u.username
             FROM " . TableNames::RETURN_RECORD . " rr
             INNER JOIN " . TableNames::LOAN . " l ON l.id = rr.id_loan
             INNER JOIN " . TableNames::LOAN_REQUEST . " r ON r.id = l.id_request
             INNER JOIN " . TableNames::USER . " u ON u.id = r.id_user
             WHERE rr.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function updateDetails(int $id, string $returnedAt, ?string $generalNotes): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $returnedAt);
        if ($id < 1 || $date === false || $date->format('Y-m-d H:i:s') !== $returnedAt ||
            $date > new \DateTimeImmutable() ||
            ($generalNotes !== null && strlen($generalNotes) > 2000)) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::RETURN_RECORD . "
             SET returned_at = :returned_at, general_notes = :general_notes
             WHERE id = :id
               AND :returned_at_check > (
                    SELECT borrowed_at FROM " . TableNames::LOAN . "
                    WHERE id = " . TableNames::RETURN_RECORD . ".id_loan
               )
               AND NOT EXISTS (
                    SELECT 1
                    FROM " . TableNames::RETURN_ITEM . " ri
                    INNER JOIN " . TableNames::LOAN_ITEM . " returned_item ON returned_item.id = ri.id_loan_item
                    INNER JOIN " . TableNames::LOAN_ITEM . " later_item
                        ON later_item.id_equipment_unit = returned_item.id_equipment_unit
                       AND later_item.id <> returned_item.id
                    INNER JOIN " . TableNames::LOAN . " later_loan ON later_loan.id = later_item.id_loan
                    WHERE ri.id_return = " . TableNames::RETURN_RECORD . ".id
                      AND datetime(later_loan.borrowed_at) <= datetime(:returned_at_later_check)
               )"
        );
        return $stmt->execute([
            ':returned_at' => $returnedAt,
            ':returned_at_check' => $returnedAt,
            ':returned_at_later_check' => $returnedAt,
            ':general_notes' => ($generalNotes !== null && trim($generalNotes) !== '') ? trim($generalNotes) : null,
            ':id' => $id,
        ]) && $stmt->rowCount() > 0;
    }

    public function getByLoanId(int $loanId): array
    {
        $stmt = $this->db->prepare(
            "SELECT rr.*, (SELECT COUNT(*) FROM " . TableNames::RETURN_ITEM . " ri WHERE ri.id_return = rr.id) AS item_count
             FROM " . TableNames::RETURN_RECORD . " rr
             WHERE rr.id_loan = :id_loan
             ORDER BY rr.returned_at DESC, rr.id DESC"
        );
        $stmt->execute([':id_loan' => $loanId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchPaginated(int $page = 1, int $perPage = 10): array
    {
        $total = (int) $this->db->query("SELECT COUNT(*) FROM " . TableNames::RETURN_RECORD)->fetchColumn();

        $perPage = max(1, min(100, $perPage));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $stmt = $this->db->prepare(
            "SELECT rr.*, u.username,
                    (SELECT COUNT(*) FROM " . TableNames::RETURN_ITEM . " ri WHERE ri.id_return = rr.id) AS item_count
             FROM " . TableNames::RETURN_RECORD . " rr
             INNER JOIN " . TableNames::LOAN . " l ON l.id = rr.id_loan
             INNER JOIN " . TableNames::LOAN_REQUEST . " r ON r.id = l.id_request
             INNER JOIN " . TableNames::USER . " u ON u.id = r.id_user
             ORDER BY rr.returned_at DESC, rr.id DESC
             LIMIT :limit OFFSET :offset"
        );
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

    /**
     * Enregistre un retour (total ou partiel) en une transaction :
     *  - crée return_record + un return_item par unité rendue
     *  - met à jour l'état et le statut de chaque unité (voir UNIT_STATUS_BY_CONDITION)
     *  - si toutes les unités du prêt sont rendues et $returnedLoanStatusId est fourni,
     *    passe le prêt à ce statut
     *
     * @param array $items liste de ['id_loan_item' => int, 'condition_on_return' => string, 'notes' => ?string]
     */
    public function createReturn(
        int $loanId,
        array $items,
        ?string $generalNotes = null,
        ?string $returnedAt = null,
        ?int $returnedLoanStatusId = null
    ): int|false {
        if (empty($items)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $loanStmt = $this->db->prepare("SELECT id FROM " . TableNames::LOAN . " WHERE id = :id");
            $loanStmt->execute([':id' => $loanId]);
            if ($loanStmt->fetchColumn() === false) {
                $this->db->rollBack();
                return false;
            }

            $recordStmt = $this->db->prepare(
                "INSERT INTO " . TableNames::RETURN_RECORD . " (id_loan, returned_at, general_notes)
                 VALUES (:id_loan, COALESCE(:returned_at, CURRENT_TIMESTAMP), :general_notes)"
            );
            $recordStmt->execute([
                ':id_loan'       => $loanId,
                ':returned_at'   => $returnedAt,
                ':general_notes' => ($generalNotes !== null && trim($generalNotes) !== '') ? trim($generalNotes) : null,
            ]);
            $returnId = (int) $this->db->lastInsertId();

            $loanItemStmt = $this->db->prepare(
                "SELECT li.id_equipment_unit, eu.status
                 FROM " . TableNames::LOAN_ITEM . " li
                 INNER JOIN " . TableNames::EQUIPMENT_UNIT . " eu ON eu.id = li.id_equipment_unit
                 WHERE li.id = :id AND li.id_loan = :id_loan
                   AND NOT EXISTS (SELECT 1 FROM " . TableNames::RETURN_ITEM . " ri
                                   WHERE ri.id_loan_item = li.id)"
            );
            $itemStmt = $this->db->prepare(
                "INSERT INTO " . TableNames::RETURN_ITEM . " (id_return, id_loan_item, condition_on_return, notes)
                 VALUES (:id_return, :id_loan_item, :condition, :notes)"
            );
            $unitStmt = $this->db->prepare(
                "UPDATE " . TableNames::EQUIPMENT_UNIT . " SET condition = :condition, status = :status WHERE id = :id"
            );

            foreach ($items as $item) {
                if (!\is_array($item)) {
                    $this->db->rollBack();
                    return false;
                }
                $loanItemId = (int) ($item['id_loan_item'] ?? 0);
                $condition = (string) ($item['condition_on_return'] ?? '');

                if ($loanItemId < 1 || !isset(self::UNIT_STATUS_BY_CONDITION[$condition])) {
                    $this->db->rollBack();
                    return false;
                }

                // La ligne doit appartenir à CE prêt
                $loanItemStmt->execute([':id' => $loanItemId, ':id_loan' => $loanId]);
                $unit = $loanItemStmt->fetch(PDO::FETCH_ASSOC);
                if (!$unit || $unit['status'] !== 'EMPRUNTE') {
                    $this->db->rollBack();
                    return false;
                }

                // UNIQUE(id_loan_item) : lève une exception si l'unité a déjà été rendue
                $itemStmt->execute([
                    ':id_return'    => $returnId,
                    ':id_loan_item' => $loanItemId,
                    ':condition'    => $condition,
                    ':notes'        => isset($item['notes']) && trim((string) $item['notes']) !== '' ? trim((string) $item['notes']) : null,
                ]);

                $unitStmt->execute([
                    ':condition' => $condition,
                    ':status'    => self::UNIT_STATUS_BY_CONDITION[$condition],
                    ':id'        => (int) $unit['id_equipment_unit'],
                ]);
                if ($unitStmt->rowCount() === 0) {
                    $this->db->rollBack();
                    return false;
                }
            }

            if ($returnedLoanStatusId !== null) {
                $remainingStmt = $this->db->prepare(
                    "SELECT COUNT(*) FROM " . TableNames::LOAN_ITEM . " li
                     WHERE li.id_loan = :id_loan
                       AND NOT EXISTS (SELECT 1 FROM " . TableNames::RETURN_ITEM . " ri WHERE ri.id_loan_item = li.id)"
                );
                $remainingStmt->execute([':id_loan' => $loanId]);
                if ((int) $remainingStmt->fetchColumn() === 0) {
                    $updStmt = $this->db->prepare(
                        "UPDATE " . TableNames::LOAN . " SET id_status = :id_status WHERE id = :id"
                    );
                    $updStmt->execute([':id_status' => $returnedLoanStatusId, ':id' => $loanId]);
                }
            }

            $this->db->commit();
            return $returnId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Return creation failed: ' . $e->getMessage());
            return false;
        }
    }
}
