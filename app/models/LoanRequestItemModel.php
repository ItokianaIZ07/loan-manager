<?php

namespace app\models;

require_once __DIR__ . '/../services/TableNames.php';

use app\services\TableNames;
use PDO;
use PDOException;

class LoanRequestItemModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getByRequestId(int $requestId): array
    {
        $stmt = $this->db->prepare(
            "SELECT ri.id, ri.id_request, ri.id_equipment, ri.quantity,
                    e.name AS equipment_name,
                    (SELECT COUNT(*) FROM " . TableNames::EQUIPMENT_UNIT . " eu
                      WHERE eu.id_equipment = e.id AND eu.status = 'DISPONIBLE') AS available_quantity
             FROM " . TableNames::LOAN_REQUEST_ITEM . " ri
             INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = ri.id_equipment
             WHERE ri.id_request = :id_request
             ORDER BY ri.id ASC"
        );
        $stmt->execute([':id_request' => $requestId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT ri.id, ri.id_request, ri.id_equipment, ri.quantity, e.name AS equipment_name
             FROM " . TableNames::LOAN_REQUEST_ITEM . " ri
             INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = ri.id_equipment
             WHERE ri.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Ajoute une ligne ; si l'équipement est déjà dans la demande, la quantité est cumulée. */
    public function add(int $requestId, int $equipmentId, int $quantity = 1): int|false
    {
        if ($quantity < 1) {
            return false;
        }

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO " . TableNames::LOAN_REQUEST_ITEM . " (id_request, id_equipment, quantity)
                 VALUES (:id_request, :id_equipment, :quantity)
                 ON CONFLICT (id_request, id_equipment)
                 DO UPDATE SET quantity = quantity + excluded.quantity"
            );
            $stmt->execute([
                ':id_request'   => $requestId,
                ':id_equipment' => $equipmentId,
                ':quantity'     => $quantity,
            ]);

            $idStmt = $this->db->prepare(
                "SELECT id FROM " . TableNames::LOAN_REQUEST_ITEM . " WHERE id_request = :r AND id_equipment = :e"
            );
            $idStmt->execute([':r' => $requestId, ':e' => $equipmentId]);
            return (int) $idStmt->fetchColumn();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateQuantity(int $id, int $quantity): bool
    {
        if ($quantity < 1) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE " . TableNames::LOAN_REQUEST_ITEM . " SET quantity = :q WHERE id = :id");
        return $stmt->execute([':q' => $quantity, ':id' => $id]);
    }

    public function delete(int $id): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM " . TableNames::LOAN_REQUEST_ITEM . " WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            return false; // RESTRICT si la ligne a déjà été attribuée dans un prêt
        }
    }
}
