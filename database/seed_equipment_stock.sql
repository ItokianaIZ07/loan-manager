-- Run after db.sql and seed_equipement.sql; safe to execute more than once.
-- Ensures every active equipment has at least three non-retired physical units.
PRAGMA foreign_keys = ON;

BEGIN IMMEDIATE;

WITH target_stock(quantity) AS (
    VALUES (1), (2), (3)
)
INSERT INTO equipment_unit (id_equipment, condition, status)
SELECT e.id, 'BON', 'DISPONIBLE'
FROM equipment e
CROSS JOIN target_stock stock
WHERE e.archived_at IS NULL
  AND stock.quantity > (
      SELECT COUNT(*)
      FROM equipment_unit eu
      WHERE eu.id_equipment = e.id
        AND eu.status <> 'RETIRE'
  );

COMMIT;
