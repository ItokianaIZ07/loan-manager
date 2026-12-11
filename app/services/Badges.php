<?php

namespace app\services;

use Flight;
use Throwable;

/** Compteurs affichés dans l'interface (menu latéral). */
class Badges
{
    public static function pendingRequests(): int
    {
        try {
            $db = Flight::db();
            $stmt = $db->prepare(
                "SELECT COUNT(*) FROM " . TableNames::LOAN_REQUEST . " r
                 INNER JOIN " . TableNames::REQUEST_STATUS . " s ON s.id = r.id_status
                 WHERE s.name = :name"
            );
            $stmt->execute([':name' => StatusLabels::REQUEST_PENDING]);
            return (int) $stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
}
