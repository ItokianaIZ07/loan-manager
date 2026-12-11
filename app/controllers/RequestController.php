<?php
declare(strict_types=1);

namespace App\Controllers;

use app\models\EquipmentModel;
use app\models\EquipmentUnitModel;
use app\models\LoanModel;
use app\models\LoanRequestModel;
use app\models\LoanStatusModel;
use app\models\RequestStatusModel;
use flight\Engine;
use PDO;

class RequestController
{
    private Engine $app;
    private PDO $db;

    public function __construct(Engine $app, PDO $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(array $user): void
    {
        $isAdmin = ($user['role_label'] ?? '') === 'ADMINISTRATEUR';
        $model = new LoanRequestModel($this->db);
        $statusModel = new RequestStatusModel($this->db);
        $requestStatuses = $statusModel->getAll();
        $equipmentOptions = (new EquipmentModel($this->db))->getFilterOptions();

        $rawStatus = $_GET['status'] ?? '';
        $statusId = \is_scalar($rawStatus) && ctype_digit((string) $rawStatus)
            ? (int) $rawStatus
            : null;
        if ($statusId !== null && !\in_array($statusId, array_column($requestStatuses, 'id'), false)) {
            $statusId = null;
        }

        $rawEquipment = $_GET['equipment'] ?? '';
        $equipmentId = \is_scalar($rawEquipment) && ctype_digit((string) $rawEquipment)
            ? (int) $rawEquipment
            : null;
        if ($equipmentId !== null && !\in_array($equipmentId, array_column($equipmentOptions, 'id'), false)) {
            $equipmentId = null;
        }

        $search = \is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
        $dateFrom = \is_string($_GET['from'] ?? null) && $this->isDate($_GET['from']) ? $_GET['from'] : null;
        $dateTo = \is_string($_GET['to'] ?? null) && $this->isDate($_GET['to']) ? $_GET['to'] : null;
        $sortBy = \is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'requested_at';
        $sortDir = \is_string($_GET['dir'] ?? null) ? strtoupper($_GET['dir']) : 'DESC';
        $page = \is_string($_GET['page'] ?? null) && ctype_digit($_GET['page'])
            ? max(1, (int) $_GET['page'])
            : 1;
        $perPage = 10;

        $pagination = $model->searchPaginated(
            $isAdmin ? null : (int) $user['id'],
            $statusId,
            $page,
            $perPage,
            $equipmentId,
            $search,
            $dateFrom,
            $dateTo,
            $sortBy,
            $sortDir
        );
        $requests = $pagination['items'];

        foreach ($requests as &$request) {
            $requestItems = $model->getItemsByRequestId((int) $request['id']);
            $request['date'] = date('d/m/Y', strtotime($request['requested_at']));
            $request['return'] = date('d/m/Y', strtotime($request['expected_return_date']));
            $request['status'] = $request['status_name'];
            $request['items'] = implode(', ', array_map(
                static fn(array $item): string => (int) $item['quantity'] . ' × ' . $item['equipment_name'],
                $requestItems
            ));
        }
        unset($request);

        render_page('requests/index.php', [
            'title' => $isAdmin ? 'Toutes les demandes' : 'Mes demandes',
            'pageHeading' => 'Mes demandes',
            'currentUser' => $user,
            'requests' => $requests,
            'isAdmin' => $isAdmin,
            'page' => $pagination['page'],
            'totalPages' => $pagination['total_pages'],
            'total' => $pagination['total'],
            'filters' => [
                'search' => $search,
                'status' => $statusId === null ? '' : (string) $statusId,
                'equipment' => $equipmentId === null ? '' : (string) $equipmentId,
                'from' => $dateFrom ?? '',
                'to' => $dateTo ?? '',
                'sort' => $sortBy,
                'dir' => $sortDir === 'ASC' ? 'ASC' : 'DESC',
            ],
            'requestStatuses' => $requestStatuses,
            'equipmentOptions' => $equipmentOptions,
        ]);
    }

    public function create(array $user): void
    {
        $oldInput = $_SESSION['request_form_data'] ?? [];
        $errors = $_SESSION['request_form_errors'] ?? [];
        unset($_SESSION['request_form_data'], $_SESSION['request_form_errors']);

        render_page('requests/create.php', [
            'title' => 'Nouvelle demande',
            'pageHeading' => 'Nouvelle demande',
            'currentUser' => $user,
            'equipments' => (new EquipmentModel($this->db))->getBorrowableEquipment(),
            'minDate' => date('Y-m-d'),
            'oldInput' => $oldInput,
            'errors' => $errors,
        ]);
    }

    public function store(array $user): void
    {
        $reason = \is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
        $desiredDate = \is_string($_POST['desired_borrow_date'] ?? null) ? trim($_POST['desired_borrow_date']) : '';
        $returnDate = \is_string($_POST['expected_return_date'] ?? null) ? trim($_POST['expected_return_date']) : '';
        $rawItems = $_POST['items'] ?? [];

        $errors = [];
        if ($reason === '') {
            $errors['reason'] = 'Le motif est obligatoire.';
        } elseif (\strlen($reason) > 2000) {
            $errors['reason'] = 'Le motif ne peut pas dépasser 2000 caractères.';
        }
        if (!$this->isDate($desiredDate)) {
            $errors['desired_borrow_date'] = 'Saisissez une date d’emprunt valide.';
        } elseif ($desiredDate < date('Y-m-d')) {
            $errors['desired_borrow_date'] = 'La date souhaitée ne peut pas être dans le passé.';
        }
        if (!$this->isDate($returnDate)) {
            $errors['expected_return_date'] = 'Saisissez une date de retour valide.';
        } elseif ($this->isDate($desiredDate) && $returnDate <= $desiredDate) {
            $errors['expected_return_date'] = 'Le retour doit être prévu après la date d’emprunt.';
        }
        if (!\is_array($rawItems) || \count($rawItems) === 0) {
            $errors['items'] = 'Ajoutez au moins un équipement à la demande.';
        }
        if ($errors !== []) {
            $this->fail('/requests/create', 'Vérifiez les champs signalés.', $errors);
            return;
        }

        $equipmentModel = new EquipmentModel($this->db);
        $items = [];
        foreach ($rawItems as $rawItem) {
            if (!\is_array($rawItem)) {
                $this->fail('/requests/create', 'La liste des équipements est invalide.', [
                    'items' => 'Une ligne de matériel est invalide.',
                ]);
                return;
            }
            $rawEquipmentId = $rawItem['id_equipment'] ?? null;
            $rawQuantity = $rawItem['quantity'] ?? null;
            $equipmentId = \is_scalar($rawEquipmentId) ? filter_var($rawEquipmentId, FILTER_VALIDATE_INT) : false;
            $quantity = \is_scalar($rawQuantity) ? filter_var($rawQuantity, FILTER_VALIDATE_INT) : false;
            $equipment = $equipmentId ? $equipmentModel->getById((int) $equipmentId) : null;
            if (!$equipment || !$quantity || $quantity < 1 ||
                $quantity > (int) $equipment['available_quantity']) {
                $this->fail('/requests/create', 'Un équipement est indisponible ou sa quantité dépasse le stock disponible.', [
                    'items' => 'Vérifiez que chaque équipement est disponible et que sa quantité ne dépasse pas le stock.',
                ]);
                return;
            }
            $items[(int) $equipmentId] = ($items[(int) $equipmentId] ?? 0) + (int) $quantity;
        }

        foreach ($items as $equipmentId => $quantity) {
            $equipment = $equipmentModel->getById((int) $equipmentId);
            if (!$equipment || $quantity > (int) $equipment['available_quantity']) {
                $this->fail('/requests/create', 'La quantité demandée dépasse le stock disponible.', [
                    'items' => 'La quantité cumulée dépasse le stock disponible.',
                ]);
                return;
            }
        }

        $pendingStatus = (new RequestStatusModel($this->db))->getByName('EN_ATTENTE');
        if (!$pendingStatus) {
            error_log('Missing EN_ATTENTE request status; initialize database/db.sql.');
            $this->fail('/requests/create', 'Le service de demandes est indisponible.');
            return;
        }

        $requestItems = [];
        foreach ($items as $equipmentId => $quantity) {
            $requestItems[] = ['id_equipment' => (int) $equipmentId, 'quantity' => $quantity];
        }
        $requestId = (new LoanRequestModel($this->db))->create(
            (int) $user['id'],
            (int) $pendingStatus['id'],
            $reason,
            $desiredDate,
            $returnDate,
            $requestItems
        );

        if ($requestId === false) {
            $this->fail('/requests/create', 'La demande n’a pas pu être enregistrée. Réessayez.');
            return;
        }

        $_SESSION['flash_success'] = 'Votre demande de prêt a été envoyée.';
        $this->app->redirect('/requests/' . $requestId);
    }

    public function show(int $id, array $user): void
    {
        $model = new LoanRequestModel($this->db);
        $request = $model->getById($id);
        if (!$request) {
            $this->app->halt(404, 'Demande introuvable');
            return;
        }
        if (!$this->canView($request, $user)) {
            $this->app->halt(403, 'Accès refusé');
            return;
        }

        $request['status'] = $request['status_name'];
        $request['borrow_date'] = date('d/m/Y', strtotime($request['desired_borrow_date']));
        $request['return_date'] = date('d/m/Y', strtotime($request['expected_return_date']));
        $request['requested_at'] = date('d/m/Y H:i', strtotime($request['requested_at']));
        $request['items'] = $model->getItemsByRequestId($id);
        $request['loan_id'] = ($loan = (new LoanModel($this->db))->getByRequestId($id)) ? (int) $loan['id'] : null;
        $decisionForm = $_SESSION['request_decision_form'][$id] ?? ['reason' => '', 'error' => null];
        unset($_SESSION['request_decision_form'][$id]);

        render_page('requests/show.php', [
            'title' => 'Demande #' . $id,
            'pageHeading' => 'Détail de la demande',
            'currentUser' => $user,
            'request' => $request,
            'isAdmin' => ($user['role_label'] ?? '') === 'ADMINISTRATEUR',
            'rejectionReason' => $decisionForm['reason'],
            'rejectionError' => $decisionForm['error'],
        ]);
    }

    public function review(array $user): void
    {
        $statuses = new RequestStatusModel($this->db);
        $pending = $statuses->getByName('EN_ATTENTE');
        if (!$pending) {
            error_log('Missing EN_ATTENTE request status; initialize database/db.sql.');
            $this->fail('/requests', 'Le service de demandes est indisponible.');
            return;
        }

        $model = new LoanRequestModel($this->db);
        $requests = $model->searchPaginated(null, (int) $pending['id'], 1, 100)['items'];
        foreach ($requests as &$request) {
            $items = $model->getItemsByRequestId((int) $request['id']);
            $request['person'] = $request['first_name'] . ' ' . $request['last_name'];
            $request['date'] = date('d/m/Y', strtotime($request['desired_borrow_date']));
            $request['equipment'] = implode(', ', array_map(
                static fn(array $item): string => (int) $item['quantity'] . ' × ' . $item['equipment_name'],
                $items
            ));
            $request['status'] = $request['status_name'];
        }
        unset($request);

        render_page('requests/review.php', [
            'title' => 'Demandes à traiter',
            'pageHeading' => 'Demandes à traiter',
            'currentUser' => $user,
            'requests' => $requests,
        ]);
    }

    public function decision(int $id, array $user): void
    {
        if (($user['role_label'] ?? '') !== 'ADMINISTRATEUR') {
            $this->app->halt(403, 'Accès refusé');
            return;
        }

        $requestModel = new LoanRequestModel($this->db);
        $request = $requestModel->getById($id);
        if (!$request || $request['status_name'] !== 'EN_ATTENTE') {
            $this->fail('requests', 'Cette demande n’est plus en attente ou n’existe pas.');
            return;
        }

        $decisionValue = $_POST['decision'] ?? null;
        $decision = \is_string($decisionValue) ? strtoupper(trim($decisionValue)) : '';
        if ($decision === 'REFUSER' || $decision === 'REFUSEE') {
            $reasonValue = $_POST['rejection_reason'] ?? null;
            $reason = \is_string($reasonValue) ? trim($reasonValue) : '';
            $rejectedStatus = (new RequestStatusModel($this->db))->getByName('REFUSEE');
            if ($reason === '' || \strlen($reason) > 1000) {
                $_SESSION['request_decision_form'][$id] = [
                    'reason' => $reason,
                    'error' => $reason === ''
                        ? 'Le motif du refus est obligatoire.'
                        : 'Le motif ne peut pas dépasser 1 000 caractères.',
                ];
                $_SESSION['flash_error'] = 'Vérifiez le motif du refus.';
                $this->app->redirect('/requests/' . $id);
                return;
            }
            if (!$rejectedStatus || !$requestModel->reject($id, (int) $rejectedStatus['id'], $reason)) {
                $this->fail('/requests/manage', 'Indiquez un motif de refus et vérifiez que la demande est toujours en attente.');
                return;
            }
            $_SESSION['flash_success'] = 'La demande a été refusée.';
            $this->app->redirect('/requests/' . $id);
            return;
        }

        if ($decision !== 'ACCEPTER' && $decision !== 'ACCEPTEE') {
            $this->fail('/requests/' . $id, 'Décision invalide.');
            return;
        }

        if ($request['expected_return_date'] <= date('Y-m-d') ||
            $request['desired_borrow_date'] > date('Y-m-d')) {
            $this->fail('/requests/' . $id, 'Le prêt ne peut être remis qu’à partir de la date souhaitée, avec une échéance future.');
            return;
        }

        $requestItems = $requestModel->getItemsByRequestId($id);
        $unitModel = new EquipmentUnitModel($this->db);
        $assignments = [];
        foreach ($requestItems as $requestItem) {
            $units = $unitModel->getAvailableByEquipmentId(
                (int) $requestItem['id_equipment'],
                (int) $requestItem['quantity']
            );
            if (\count($units) !== (int) $requestItem['quantity']) {
                $this->fail('/requests/' . $id, 'Le stock disponible ne permet plus d’honorer cette demande.');
                return;
            }
            foreach ($units as $unit) {
                $assignments[] = [
                    'id_request_item' => (int) $requestItem['id'],
                    'id_equipment_unit' => (int) $unit['id'],
                ];
            }
        }

        $requestStatuses = new RequestStatusModel($this->db);
        $approvedStatus = $requestStatuses->getByName('ACCEPTEE');
        $pendingStatus = $requestStatuses->getByName('EN_ATTENTE');
        $loanStatus = (new LoanStatusModel($this->db))->getByLabel('EN_COURS');
        if (!$approvedStatus || !$pendingStatus || !$loanStatus) {
            error_log('Missing loan workflow statuses; initialize database/db.sql.');
            $this->fail('/requests/' . $id, 'Le service de prêts est indisponible.');
            return;
        }

        $loanId = (new LoanModel($this->db))->createFromRequest(
            $id,
            (int) $loanStatus['id'],
            date('Y-m-d H:i:s'),
            $request['expected_return_date'] . ' 23:59:59',
            $assignments,
            (int) $approvedStatus['id'],
            (int) $pendingStatus['id']
        );
        if ($loanId === false) {
            $this->fail('/requests/' . $id, 'La demande n’a pas pu être transformée en prêt. Le stock a pu changer, veuillez réessayer.');
            return;
        }

        $_SESSION['flash_success'] = 'La demande a été acceptée et le matériel attribué.';
        $this->app->redirect('/loans/' . $loanId);
    }

    public function cancel(int $id, array $user): void
    {
        $cancelledStatus = (new RequestStatusModel($this->db))->getByName('ANNULEE');
        $request = (new LoanRequestModel($this->db))->getById($id);
        if (!$request || !$cancelledStatus || !$this->canView($request, $user) ||
            !((new LoanRequestModel($this->db))->cancelPending($id, (int) $user['id'], (int) $cancelledStatus['id']))) {
            $this->fail('/requests', 'Seule votre demande en attente peut être annulée.');
            return;
        }
        $_SESSION['flash_success'] = 'La demande a été annulée.';
        $this->app->redirect('/requests/' . $id);
    }

    private function canView(array $request, array $user): bool
    {
        return (int) $request['id_user'] === (int) $user['id'] ||
            ($user['role_label'] ?? '') === 'ADMINISTRATEUR';
    }

    private function isDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function fail(string $url, string $message, array $errors = []): void
    {
        $_SESSION['flash_error'] = $message;
        if ($url === '/requests/create') {
            $items = [];
            $rawItems = $_POST['items'] ?? [];
            if (\is_array($rawItems)) {
                foreach ($rawItems as $item) {
                    if (!\is_array($item)) {
                        continue;
                    }
                    $equipmentId = $item['id_equipment'] ?? '';
                    $quantity = $item['quantity'] ?? '';
                    $items[] = [
                        'id_equipment' => \is_scalar($equipmentId) ? (string) $equipmentId : '',
                        'quantity' => \is_scalar($quantity) ? (string) $quantity : '',
                    ];
                }
            }
            $_SESSION['request_form_data'] = [
                'reason' => \is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '',
                'desired_borrow_date' => \is_string($_POST['desired_borrow_date'] ?? null) ? $_POST['desired_borrow_date'] : '',
                'expected_return_date' => \is_string($_POST['expected_return_date'] ?? null) ? $_POST['expected_return_date'] : '',
                'items' => $items,
            ];
            $_SESSION['request_form_errors'] = $errors;
        }
        $this->app->redirect($url);
    }
}
