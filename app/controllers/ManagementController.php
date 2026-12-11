<?php
declare(strict_types=1);

namespace App\Controllers;

use app\models\CategoryModel;
use app\models\DepartmentModel;
use app\models\EquipmentModel;
use app\models\EquipmentUnitModel;
use app\models\LoanItemModel;
use app\models\LoanModel;
use app\models\LoanRequestItemModel;
use app\models\LoanRequestModel;
use app\models\RequestStatusModel;
use app\models\ReturnItemModel;
use app\models\ReturnRecordModel;
use app\services\TableNames;
use flight\Engine;
use PDO;

class ManagementController
{
    private Engine $app;
    private PDO $db;

    private const ENTITIES = [
        'category' => ['Catégories', 'Référentiels descriptifs des équipements.'],
        'department' => ['Départements', 'Référentiels organisationnels.'],
        'equipment' => ['Équipements', 'Informations des équipements du catalogue.'],
        'equipment-unit' => ['Exemplaires', 'État physique et statut de chaque exemplaire.'],
        'loan-request' => ['Demandes', 'Demandes de prêt et leurs métadonnées.'],
        'loan-request-item' => ['Lignes de demande', 'Équipement et quantité demandée.'],
        'loan' => ['Prêts', 'Dates des prêts; le statut est calculé par les retours.'],
        'loan-item' => ['Lignes de prêt', 'Affectation des exemplaires et notes.'],
        'return-record' => ['Retours', 'Date et notes générales des retours.'],
        'return-item' => ['Lignes de retour', 'État constaté et notes de chaque exemplaire rendu.'],
    ];

    public function __construct(Engine $app, PDO $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        render_page('management/index.php', [
            'title' => 'Gestion des données',
            'pageHeading' => 'Gestion des données',
            'currentUser' => current_user(),
            'entities' => self::ENTITIES,
        ], 'layouts/admin.php');
    }

    public function records(string $entity): void
    {
        if (!isset(self::ENTITIES[$entity])) {
            $this->notFound();
            return;
        }

        render_page('management/records.php', [
            'title' => self::ENTITIES[$entity][0],
            'pageHeading' => self::ENTITIES[$entity][0],
            'currentUser' => current_user(),
            'entity' => $entity,
            'entityLabel' => self::ENTITIES[$entity][0],
            'records' => $this->getRecords($entity),
        ], 'layouts/admin.php');
    }

    public function editForm(string $entity, int $id): void
    {
        if ($id < 1 || !isset(self::ENTITIES[$entity])) {
            $this->notFound();
            return;
        }

        $data = $this->getEditData($entity, $id);
        if ($data === null) {
            $this->notFound();
            return;
        }

        $stateKey = $this->formStateKey($entity, $id);
        $state = $_SESSION['management_form_state'][$stateKey] ?? ['data' => [], 'errors' => []];
        unset($_SESSION['management_form_state'][$stateKey]);
        foreach ($data['fields'] as &$field) {
            if (!$field['readonly'] && array_key_exists($field['name'], $state['data'])) {
                $field['value'] = $state['data'][$field['name']];
            }
            $field['error'] = $state['errors'][$field['name']] ?? null;
        }
        unset($field);

        render_page('management/edit.php', [
            'title' => 'Modifier ' . self::ENTITIES[$entity][0],
            'pageHeading' => 'Modifier ' . self::ENTITIES[$entity][0],
            'currentUser' => current_user(),
            'entity' => $entity,
            'entityLabel' => self::ENTITIES[$entity][0],
            'id' => $id,
            'recordLabel' => $data['label'],
            'fields' => $data['fields'],
            'notice' => $data['notice'] ?? null,
            'formError' => $state['errors']['form'] ?? null,
        ], 'layouts/admin.php');
    }

    public function update(string $entity, int $id): void
    {
        if ($id < 1 || !isset(self::ENTITIES[$entity])) {
            $this->notFound();
            return;
        }

        $editData = $this->getEditData($entity, $id);
        if ($editData === null) {
            $this->notFound();
            return;
        }
        $input = $this->submittedFields($editData['fields']);
        $errors = $this->validateEditInput($entity, $input);
        if ($errors !== []) {
            $this->saveEditFailure($entity, $id, $input, $errors);
            return;
        }

        $success = match ($entity) {
            'category' => $this->updateCategory($id),
            'department' => $this->updateDepartment($id),
            'equipment' => $this->updateEquipment($id),
            'equipment-unit' => $this->updateEquipmentUnit($id),
            'loan-request' => $this->updateLoanRequest($id),
            'loan-request-item' => $this->updateLoanRequestItem($id),
            'loan' => $this->updateLoan($id),
            'loan-item' => $this->updateLoanItem($id),
            'return-record' => $this->updateReturnRecord($id),
            'return-item' => $this->updateReturnItem($id),
            default => false,
        };

        if (!$success) {
            $this->saveEditFailure($entity, $id, $input, [
                'form' => 'La modification est invalide ou incompatible avec l’historique du stock.',
            ]);
            return;
        }

        $_SESSION['flash_success'] = 'La modification a été enregistrée.';
        $this->app->redirect('/management/' . $entity);
    }

    private function getRecords(string $entity): array
    {
        $queries = [
            'category' => "SELECT id, name AS label, '' AS details FROM " . TableNames::CATEGORY . " ORDER BY name",
            'department' => "SELECT id, name AS label, COALESCE(description, '') AS details FROM " . TableNames::DEPARTMENT . " ORDER BY name",
            'equipment' => "SELECT id, name AS label, CASE WHEN archived_at IS NULL THEN 'Actif' ELSE 'Archivé' END AS details
                            FROM " . TableNames::EQUIPMENT . " ORDER BY name",
            'equipment-unit' => "SELECT eu.id, e.name AS label, eu.condition || ' · ' || eu.status AS details
                                FROM " . TableNames::EQUIPMENT_UNIT . " eu
                                INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = eu.id_equipment
                                ORDER BY eu.id DESC",
            'loan-request' => "SELECT r.id, '#' || r.id || ' · ' || u.username AS label, s.name AS details
                               FROM " . TableNames::LOAN_REQUEST . " r
                               INNER JOIN " . TableNames::USER . " u ON u.id = r.id_user
                               INNER JOIN " . TableNames::REQUEST_STATUS . " s ON s.id = r.id_status
                               ORDER BY r.requested_at DESC, r.id DESC",
            'loan-request-item' => "SELECT ri.id, '#' || ri.id || ' · ' || e.name AS label,
                                   'Demande #' || ri.id_request || ' · Quantité : ' || ri.quantity AS details
                                   FROM " . TableNames::LOAN_REQUEST_ITEM . " ri
                                   INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = ri.id_equipment
                                   ORDER BY ri.id DESC",
            'loan' => "SELECT l.id, '#' || l.id || ' · ' || u.username AS label, s.label AS details
                       FROM " . TableNames::LOAN . " l
                       INNER JOIN " . TableNames::LOAN_REQUEST . " r ON r.id = l.id_request
                       INNER JOIN " . TableNames::USER . " u ON u.id = r.id_user
                       INNER JOIN " . TableNames::LOAN_STATUS . " s ON s.id = l.id_status
                       ORDER BY l.created_at DESC, l.id DESC",
            'loan-item' => "SELECT li.id, '#' || li.id || ' · ' || e.name AS label,
                            'Prêt #' || li.id_loan || ' · Exemplaire #' || li.id_equipment_unit AS details
                            FROM " . TableNames::LOAN_ITEM . " li
                            INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = li.id_equipment
                            ORDER BY li.id DESC",
            'return-record' => "SELECT rr.id, '#' || rr.id || ' · Prêt #' || rr.id_loan AS label,
                                rr.returned_at AS details
                                FROM " . TableNames::RETURN_RECORD . " rr
                                ORDER BY rr.returned_at DESC, rr.id DESC",
            'return-item' => "SELECT ri.id, '#' || ri.id || ' · ' || e.name AS label,
                              'Retour #' || ri.id_return || ' · ' || ri.condition_on_return AS details
                              FROM " . TableNames::RETURN_ITEM . " ri
                              INNER JOIN " . TableNames::LOAN_ITEM . " li ON li.id = ri.id_loan_item
                              INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = li.id_equipment
                              ORDER BY ri.id DESC",
        ];

        return $this->db->query($queries[$entity])->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getEditData(string $entity, int $id): ?array
    {
        $fields = [];
        $label = '#' . $id;
        $notice = null;

        switch ($entity) {
            case 'category':
                $record = (new CategoryModel($this->db))->getById($id);
                if (!$record) return null;
                $label = (string) $record['name'];
                $fields[] = $this->field('name', 'Nom', 'text', $record['name'], true);
                break;

            case 'department':
                $record = (new DepartmentModel($this->db))->getById($id);
                if (!$record) return null;
                $label = (string) $record['name'];
                $fields[] = $this->field('name', 'Nom', 'text', $record['name'], true);
                $fields[] = $this->field('description', 'Description', 'textarea', $record['description'] ?? '');
                break;

            case 'equipment':
                $record = (new EquipmentModel($this->db))->getById($id, true);
                if (!$record) return null;
                $label = (string) $record['name'];
                $fields[] = $this->field('name', 'Nom', 'text', $record['name'], true);
                $fields[] = $this->field('id_category', 'Catégorie', 'select', $record['id_category'] ?? '', false, $this->categoryOptions());
                $fields[] = $this->field('purchase_date', 'Date d’achat', 'date', $record['purchase_date'] ?? '');
                $fields[] = $this->field('purchase_price', 'Prix d’achat', 'number', $record['purchase_price'] ?? '', false, [], ['min' => '0', 'step' => '0.01']);
                break;

            case 'equipment-unit':
                $record = (new EquipmentUnitModel($this->db))->getById($id);
                if (!$record) return null;
                $label = (string) $record['equipment_name'] . ' · exemplaire #' . $id;
                $borrowed = $record['status'] === 'EMPRUNTE';
                $fields[] = $this->field('id_equipment', 'Équipement', 'display', $record['equipment_name']);
                $fields[] = $this->field('condition', 'État', 'select', $record['condition'], true, $this->options(EquipmentUnitModel::CONDITIONS), [], $borrowed);
                $fields[] = $this->field(
                    'status',
                    'Statut',
                    'select',
                    $record['status'],
                    true,
                    $this->options($borrowed
                        ? EquipmentUnitModel::STATUSES
                        : array_values(array_filter(EquipmentUnitModel::STATUSES, static fn(string $status): bool => $status !== 'EMPRUNTE'))),
                    [],
                    $borrowed
                );
                if ($borrowed) {
                    $notice = 'Cet exemplaire est actuellement emprunté; son état ne peut pas être modifié ici.';
                }
                break;

            case 'loan-request':
                $record = (new LoanRequestModel($this->db))->getById($id);
                if (!$record) return null;
                $hasLoan = (new LoanRequestModel($this->db))->hasLoan($id);
                $label = 'Demande #' . $id . ' · ' . $record['username'];
                $statuses = (new RequestStatusModel($this->db))->getAll();
                if ($hasLoan) {
                    $statuses = array_values(array_filter($statuses, static fn(array $status): bool => $status['name'] === 'ACCEPTEE'));
                    $notice = 'La demande a déjà un prêt associé; son statut doit rester acceptée.';
                }
                $fields[] = $this->field('status_id', 'Statut', 'select', $record['id_status'], true, $this->optionsFromRows($statuses, 'id', 'name'));
                $fields[] = $this->field('reason', 'Motif', 'textarea', $record['reason'], true);
                $fields[] = $this->field('desired_borrow_date', 'Date souhaitée', 'date', $record['desired_borrow_date'], true);
                $fields[] = $this->field('expected_return_date', 'Retour prévu', 'date', $record['expected_return_date'], true);
                $fields[] = $this->field('rejection_reason', 'Motif du refus', 'textarea', $record['rejection_reason'] ?? '');
                break;

            case 'loan-request-item':
                $record = (new LoanRequestItemModel($this->db))->getById($id);
                if (!$record) return null;
                $hasLoan = (new LoanRequestModel($this->db))->hasLoan((int) $record['id_request']);
                $label = 'Demande #' . $record['id_request'] . ' · ' . $record['equipment_name'];
                $fields[] = $this->field('id_request', 'Demande', 'display', (string) $record['id_request']);
                $fields[] = $this->field('id_equipment', 'Équipement', 'select', $record['id_equipment'], true, $this->equipmentOptions((int) $record['id_equipment']), [], $hasLoan);
                $fields[] = $this->field('quantity', 'Quantité', 'number', $record['quantity'], true, [], ['min' => '1', 'step' => '1']);
                if ($hasLoan) {
                    $notice = 'La demande est déjà attribuée; l’équipement est verrouillé et la quantité doit correspondre aux exemplaires attribués.';
                }
                break;

            case 'loan':
                $record = (new LoanModel($this->db))->getById($id);
                if (!$record) return null;
                $label = 'Prêt #' . $id . ' · ' . $record['username'];
                $fields[] = $this->field('status', 'Statut', 'display', $record['status_label']);
                $fields[] = $this->field('borrowed_at', 'Remis le', 'datetime-local', $this->toLocalDateTime((string) $record['borrowed_at']), true);
                $fields[] = $this->field('due_at', 'Retour prévu', 'datetime-local', $this->toLocalDateTime((string) $record['due_at']), true);
                $notice = 'Le statut du prêt est synchronisé automatiquement avec les lignes de retour.';
                break;

            case 'loan-item':
                $record = (new LoanItemModel($this->db))->getById($id);
                if (!$record) return null;
                $label = 'Prêt #' . $record['id_loan'] . ' · ' . $record['equipment_name'];
                $returned = (new ReturnItemModel($this->db))->getByLoanItemId($id) !== null;
                $units = $this->unitOptions((int) $record['id_equipment'], (int) $record['id_equipment_unit']);
                $fields[] = $this->field('id_loan', 'Prêt', 'display', (string) $record['id_loan']);
                $fields[] = $this->field('id_equipment_unit', 'Exemplaire attribué', 'select', $record['id_equipment_unit'], true, $units, [], $returned);
                $fields[] = $this->field('notes', 'Notes', 'textarea', $record['notes'] ?? '');
                if ($returned) {
                    $notice = 'L’exemplaire a été rendu; son affectation est verrouillée pour préserver l’historique.';
                }
                break;

            case 'return-record':
                $record = (new ReturnRecordModel($this->db))->getById($id);
                if (!$record) return null;
                $label = 'Retour #' . $id . ' · prêt #' . $record['id_loan'];
                $fields[] = $this->field('id_loan', 'Prêt', 'display', (string) $record['id_loan']);
                $fields[] = $this->field('returned_at', 'Date du retour', 'datetime-local', $this->toLocalDateTime((string) $record['returned_at']), true);
                $fields[] = $this->field('general_notes', 'Notes générales', 'textarea', $record['general_notes'] ?? '');
                break;

            case 'return-item':
                $record = $this->getReturnItemForEdit($id);
                if (!$record) return null;
                $label = 'Retour #' . $record['id_return'] . ' · ' . $record['equipment_name'];
                $fields[] = $this->field('id_return', 'Retour', 'display', (string) $record['id_return']);
                $fields[] = $this->field('id_loan_item', 'Ligne de prêt', 'display', (string) $record['id_loan_item']);
                $fields[] = $this->field('condition_on_return', 'État constaté', 'select', $record['condition_on_return'], true, $this->options(EquipmentUnitModel::CONDITIONS));
                $fields[] = $this->field('notes', 'Notes', 'textarea', $record['notes'] ?? '');
                $notice = 'La correction met à jour l’état actuel de l’unité et le statut du prêt. Elle est bloquée si l’unité a été réempruntée depuis ce retour.';
                break;
        }

        return ['label' => $label, 'fields' => $fields, 'notice' => $notice];
    }

    private function updateCategory(int $id): bool
    {
        $name = $this->postString('name');
        return $name !== '' && strlen($name) <= 100 && (new CategoryModel($this->db))->update($id, $name);
    }

    private function updateDepartment(int $id): bool
    {
        $name = $this->postString('name');
        $description = $this->postString('description');
        return $name !== '' && strlen($name) <= 100 && strlen($description) <= 2000 &&
            (new DepartmentModel($this->db))->update($id, $name, $description !== '' ? $description : null);
    }

    private function updateEquipment(int $id): bool
    {
        $name = $this->postString('name');
        $purchaseDate = $this->postString('purchase_date');
        $price = $this->postString('purchase_price');
        $categoryId = $this->postInteger('id_category', true);
        if ($name === '' || strlen($name) > 200 || $categoryId === false ||
            ($purchaseDate !== '' && !$this->isDate($purchaseDate)) ||
            ($price !== '' && (!is_numeric($price) || (float) $price < 0))) {
            return false;
        }

        return (new EquipmentModel($this->db))->update(
            $id,
            $name,
            $purchaseDate !== '' ? $purchaseDate : null,
            $price !== '' ? (float) $price : null,
            $categoryId > 0 ? $categoryId : null
        );
    }

    private function updateEquipmentUnit(int $id): bool
    {
        $condition = $this->postString('condition');
        $status = $this->postString('status');
        return (new EquipmentUnitModel($this->db))->updateInventoryState($id, $condition, $status);
    }

    private function updateLoanRequest(int $id): bool
    {
        $statusId = $this->postInteger('status_id');
        if ($statusId === false) {
            return false;
        }
        $reason = $this->postString('reason');
        $desired = $this->postString('desired_borrow_date');
        $expected = $this->postString('expected_return_date');
        $rejectionReason = $this->postString('rejection_reason');
        return (new LoanRequestModel($this->db))->updateDetails(
            $id,
            $statusId,
            $reason,
            $desired,
            $expected,
            $rejectionReason !== '' ? $rejectionReason : null
        );
    }

    private function updateLoanRequestItem(int $id): bool
    {
        $equipmentId = $this->postInteger('id_equipment');
        $quantity = $this->postInteger('quantity');
        if ($equipmentId === false || $quantity === false) {
            return false;
        }
        return (new LoanRequestItemModel($this->db))->updateDetails($id, $equipmentId, $quantity);
    }

    private function updateLoan(int $id): bool
    {
        $borrowedAt = $this->parseLocalDateTime($this->postString('borrowed_at'));
        $dueAt = $this->parseLocalDateTime($this->postString('due_at'));
        if ($borrowedAt === null || $dueAt === null) {
            return false;
        }
        return (new LoanModel($this->db))->updateDates($id, $borrowedAt, $dueAt);
    }

    private function updateLoanItem(int $id): bool
    {
        $unitId = $this->postInteger('id_equipment_unit');
        if ($unitId === false) {
            return false;
        }
        $notes = $this->postString('notes');
        return (new LoanItemModel($this->db))->updateDetails($id, $unitId, $notes !== '' ? $notes : null);
    }

    private function updateReturnRecord(int $id): bool
    {
        $returnedAt = $this->parseLocalDateTime($this->postString('returned_at'));
        if ($returnedAt === null) {
            return false;
        }
        $notes = $this->postString('general_notes');
        return (new ReturnRecordModel($this->db))->updateDetails($id, $returnedAt, $notes !== '' ? $notes : null);
    }

    private function updateReturnItem(int $id): bool
    {
        $condition = $this->postString('condition_on_return');
        $notes = $this->postString('notes');
        return (new ReturnItemModel($this->db))->updateDetails($id, $condition, $notes !== '' ? $notes : null);
    }

    private function getReturnItemForEdit(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT ri.*, li.id_equipment_unit, e.name AS equipment_name
             FROM " . TableNames::RETURN_ITEM . " ri
             INNER JOIN " . TableNames::LOAN_ITEM . " li ON li.id = ri.id_loan_item
             INNER JOIN " . TableNames::EQUIPMENT . " e ON e.id = li.id_equipment
             WHERE ri.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function categoryOptions(): array
    {
        return $this->optionsFromRows((new CategoryModel($this->db))->getAll(), 'id', 'name', true);
    }

    private function equipmentOptions(int $currentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, name FROM " . TableNames::EQUIPMENT . "
             WHERE archived_at IS NULL OR id = :current_id
             ORDER BY name"
        );
        $stmt->execute([':current_id' => $currentId]);
        return $this->optionsFromRows($stmt->fetchAll(PDO::FETCH_ASSOC), 'id', 'name');
    }

    private function unitOptions(int $equipmentId, int $currentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, condition || ' · #' || id AS label
             FROM " . TableNames::EQUIPMENT_UNIT . "
             WHERE id_equipment = :equipment
               AND (id = :current_id OR (status = 'DISPONIBLE' AND condition IN ('NEUF', 'BON')))
             ORDER BY id"
        );
        $stmt->execute([':equipment' => $equipmentId, ':current_id' => $currentId]);
        return $this->optionsFromRows($stmt->fetchAll(PDO::FETCH_ASSOC), 'id', 'label');
    }

    private function options(array $values): array
    {
        $options = [];
        foreach ($values as $value) {
            $options[] = ['value' => $value, 'label' => $value];
        }
        return $options;
    }

    private function optionsFromRows(array $rows, string $valueKey, string $labelKey, bool $includeEmpty = false): array
    {
        $options = $includeEmpty ? [['value' => '', 'label' => 'Aucune']] : [];
        foreach ($rows as $row) {
            $options[] = ['value' => (string) $row[$valueKey], 'label' => (string) $row[$labelKey]];
        }
        return $options;
    }

    private function field(
        string $name,
        string $label,
        string $type,
        mixed $value,
        bool $required = false,
        array $options = [],
        array $attributes = [],
        bool $readonly = false
    ): array {
        return compact('name', 'label', 'type', 'value', 'required', 'options', 'attributes', 'readonly');
    }

    private function postString(string $name): string
    {
        $value = $_POST[$name] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    private function postInteger(string $name, bool $allowEmpty = false): int|false
    {
        $value = $_POST[$name] ?? null;
        if ($allowEmpty && $value === '') {
            return 0;
        }
        if (!is_scalar($value)) {
            return false;
        }
        $validated = filter_var((string) $value, FILTER_VALIDATE_INT);
        return $validated === false || $validated < 0 ? false : (int) $validated;
    }

    private function isDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function parseLocalDateTime(string $value): ?string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        if ($date === false || $date->format('Y-m-d\TH:i') !== $value) {
            return null;
        }
        return $date->format('Y-m-d H:i:s');
    }

    private function toLocalDateTime(string $value): string
    {
        $date = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value);
        return $date ? $date->format('Y-m-d\TH:i') : '';
    }

    private function formStateKey(string $entity, int $id): string
    {
        return $entity . ':' . $id;
    }

    private function submittedFields(array $fields): array
    {
        $input = [];
        foreach ($fields as $field) {
            if ($field['type'] === 'display' || $field['readonly']) {
                continue;
            }
            $value = $_POST[$field['name']] ?? null;
            if (is_scalar($value)) {
                $input[$field['name']] = trim((string) $value);
            }
        }
        return $input;
    }

    private function validateEditInput(string $entity, array $input): array
    {
        $errors = [];
        $value = static fn(string $name): string => $input[$name] ?? '';

        switch ($entity) {
            case 'category':
                if ($value('name') === '' || strlen($value('name')) > 100) {
                    $errors['name'] = 'Le nom est obligatoire (100 caractères maximum).';
                }
                break;
            case 'department':
                if ($value('name') === '' || strlen($value('name')) > 100) {
                    $errors['name'] = 'Le nom est obligatoire (100 caractères maximum).';
                }
                if (strlen($value('description')) > 2000) {
                    $errors['description'] = 'La description ne peut pas dépasser 2 000 caractères.';
                }
                break;
            case 'equipment':
                if ($value('name') === '' || strlen($value('name')) > 200) {
                    $errors['name'] = 'Le nom est obligatoire (200 caractères maximum).';
                }
                $categoryId = filter_var($value('id_category'), FILTER_VALIDATE_INT);
                if ($value('id_category') !== '' &&
                    ($categoryId === false || $categoryId < 1 ||
                        (new CategoryModel($this->db))->getById($categoryId) === null)) {
                    $errors['id_category'] = 'Choisissez une catégorie existante.';
                }
                if ($value('purchase_date') !== '' && !$this->isDate($value('purchase_date'))) {
                    $errors['purchase_date'] = 'Saisissez une date valide.';
                }
                if ($value('purchase_price') !== '' &&
                    (!is_numeric($value('purchase_price')) || (float) $value('purchase_price') < 0)) {
                    $errors['purchase_price'] = 'Le prix doit être un nombre positif ou nul.';
                }
                break;
            case 'equipment-unit':
                $condition = $value('condition');
                $status = $value('status');
                $allowed = [
                    'NEUF' => ['DISPONIBLE', 'MAINTENANCE', 'RETIRE'],
                    'BON' => ['DISPONIBLE', 'MAINTENANCE', 'RETIRE'],
                    'ENDOMMAGE' => ['MAINTENANCE', 'RETIRE'],
                    'HORS_SERVICE' => ['RETIRE'],
                ];
                if (!isset($allowed[$condition])) {
                    $errors['condition'] = 'Choisissez un état valide.';
                } elseif (!in_array($status, $allowed[$condition], true)) {
                    $errors['status'] = 'Ce statut n’est pas compatible avec l’état choisi.';
                }
                break;
            case 'loan-request':
                $statusId = filter_var($value('status_id'), FILTER_VALIDATE_INT);
                $statuses = (new RequestStatusModel($this->db))->getAll();
                $statusNames = [];
                foreach ($statuses as $status) {
                    $statusNames[(int) $status['id']] = (string) $status['name'];
                }
                if ($statusId === false || !isset($statusNames[$statusId])) {
                    $errors['status_id'] = 'Choisissez un statut existant.';
                }
                if ($value('reason') === '' || strlen($value('reason')) > 2000) {
                    $errors['reason'] = 'Le motif est obligatoire (2 000 caractères maximum).';
                }
                if (!$this->isDate($value('desired_borrow_date'))) {
                    $errors['desired_borrow_date'] = 'Saisissez une date valide.';
                }
                if (!$this->isDate($value('expected_return_date'))) {
                    $errors['expected_return_date'] = 'Saisissez une date valide.';
                } elseif ($this->isDate($value('desired_borrow_date')) &&
                    $value('expected_return_date') <= $value('desired_borrow_date')) {
                    $errors['expected_return_date'] = 'La date de retour doit être après la date souhaitée.';
                }
                if (strlen($value('rejection_reason')) > 1000) {
                    $errors['rejection_reason'] = 'Le motif du refus ne peut pas dépasser 1 000 caractères.';
                } elseif ($statusId !== false && ($statusNames[$statusId] ?? '') === 'REFUSEE' &&
                    $value('rejection_reason') === '') {
                    $errors['rejection_reason'] = 'Un motif est requis pour refuser une demande.';
                }
                break;
            case 'loan-request-item':
                $equipmentId = filter_var($value('id_equipment'), FILTER_VALIDATE_INT);
                if ($equipmentId === false || $equipmentId < 1) {
                    $errors['id_equipment'] = 'Choisissez un équipement valide.';
                }
                $quantity = filter_var($value('quantity'), FILTER_VALIDATE_INT);
                if ($quantity === false || $quantity < 1) {
                    $errors['quantity'] = 'La quantité doit être un entier supérieur à zéro.';
                }
                break;
            case 'loan':
                $borrowedAt = $this->parseLocalDateTime($value('borrowed_at'));
                $dueAt = $this->parseLocalDateTime($value('due_at'));
                if ($borrowedAt === null) {
                    $errors['borrowed_at'] = 'Saisissez une date et heure valides.';
                } elseif (new \DateTimeImmutable($borrowedAt) > new \DateTimeImmutable()) {
                    $errors['borrowed_at'] = 'La date de remise ne peut pas être dans le futur.';
                }
                if ($dueAt === null) {
                    $errors['due_at'] = 'Saisissez une date et heure valides.';
                } elseif ($borrowedAt !== null && $dueAt <= $borrowedAt) {
                    $errors['due_at'] = 'Le retour prévu doit être après la remise.';
                }
                break;
            case 'loan-item':
                $unitId = filter_var($value('id_equipment_unit'), FILTER_VALIDATE_INT);
                if ($unitId === false || $unitId < 1) {
                    $errors['id_equipment_unit'] = 'Choisissez un exemplaire valide.';
                }
                if (strlen($value('notes')) > 1000) {
                    $errors['notes'] = 'Les notes ne peuvent pas dépasser 1 000 caractères.';
                }
                break;
            case 'return-record':
                $returnedAt = $this->parseLocalDateTime($value('returned_at'));
                if ($returnedAt === null) {
                    $errors['returned_at'] = 'Saisissez une date et heure valides.';
                } elseif (new \DateTimeImmutable($returnedAt) > new \DateTimeImmutable()) {
                    $errors['returned_at'] = 'La date du retour ne peut pas être dans le futur.';
                }
                if (strlen($value('general_notes')) > 2000) {
                    $errors['general_notes'] = 'Les notes ne peuvent pas dépasser 2 000 caractères.';
                }
                break;
            case 'return-item':
                if (!in_array($value('condition_on_return'), EquipmentUnitModel::CONDITIONS, true)) {
                    $errors['condition_on_return'] = 'Choisissez un état valide.';
                }
                if (strlen($value('notes')) > 1000) {
                    $errors['notes'] = 'Les notes ne peuvent pas dépasser 1 000 caractères.';
                }
                break;
        }
        return $errors;
    }

    private function saveEditFailure(string $entity, int $id, array $input, array $errors): void
    {
        $_SESSION['management_form_state'][$this->formStateKey($entity, $id)] = [
            'data' => $input,
            'errors' => $errors,
        ];
        $this->app->redirect('/management/' . $entity . '/' . $id . '/edit');
    }

    private function notFound(): void
    {
        $this->app->halt(404, 'Enregistrement introuvable');
    }
}
