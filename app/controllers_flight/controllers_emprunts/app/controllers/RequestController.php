<?php
declare(strict_types=1);
namespace App\Controllers;

use app\models\EquipmentModel;
use app\models\EquipmentUnitModel;
use app\models\LoanModel;
use app\models\LoanRequestItemModel;
use app\models\LoanRequestModel;
use app\models\LoanStatusModel;
use app\models\RequestStatusModel;
use app\services\Access;
use app\services\Format;
use app\services\StatusLabels;
use DateTime;
use flight\Engine;
use PDO;

class RequestController
{
    private Engine $app;
    private PDO $db;

    public function __construct($app, $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    /* ---------------------------------------------------------------
     *  Côté utilisateur
     * ------------------------------------------------------------- */

    /** GET /requests : mes demandes. */
    public function index(): void
    {
        $user = current_user();
        $page = (isset($_GET['page']) && ctype_digit((string) $_GET['page'])) ? max(1, (int) $_GET['page']) : 1;

        $result = (new LoanRequestModel($this->db))->searchPaginated(
            userId: (int) ($user['id'] ?? 0),
            page: $page,
            perPage: 20
        );

        // Clés attendues par la vue requests/index.php
        $requests = array_map(fn(array $r) => [
            'id'     => (int) $r['id'],
            'date'   => Format::date($r['requested_at']),
            'items'  => $this->itemsSummary((int) $r['id']),
            'return' => Format::date($r['expected_return_date']),
            'status' => $r['status_name'],
        ], $result['items']);

        render_page('requests/index.php', [
            'title'       => 'Mes demandes',
            'pageHeading' => 'Mes demandes',
            'currentUser' => $user,
            'requests'    => $requests,
            'page'        => $result['page'],
            'totalPages'  => $result['total_pages'],
        ]);
    }

    /** GET /requests/create */
    public function create(): void
    {
        $equipments = (new EquipmentModel($this->db))->searchPaginated(
            sortBy: 'name',
            sortDir: 'ASC',
            page: 1,
            perPage: 100
        )['items'];

        render_page('requests/create.php', [
            'title'       => 'Nouvelle demande',
            'pageHeading' => 'Nouvelle demande',
            'currentUser' => current_user(),
            'equipments'  => $equipments,
        ]);
    }

    /** POST /requests */
    public function store(): void
    {
        $user = current_user();

        $reason = trim((string) ($_POST['reason'] ?? ''));
        $desired = trim((string) ($_POST['desired_borrow_date'] ?? ''));
        $expected = trim((string) ($_POST['expected_return_date'] ?? ''));

        if ($reason === '') {
            $this->fail('Le motif de la demande est obligatoire.', '/requests/create');
            return;
        }
        if (!$this->isValidDate($desired) || !$this->isValidDate($expected)) {
            $this->fail('Dates invalides.', '/requests/create');
            return;
        }
        if ($desired < date('Y-m-d')) {
            $this->fail('La date d\'emprunt ne peut pas être dans le passé.', '/requests/create');
            return;
        }
        if ($expected <= $desired) {
            $this->fail('La date de retour doit être postérieure à la date d\'emprunt.', '/requests/create');
            return;
        }

        // Lignes : on fusionne les doublons d'équipement
        $merged = [];
        $rawItems = isset($_POST['items']) && is_array($_POST['items']) ? $_POST['items'] : [];
        foreach ($rawItems as $row) {
            $equipmentId = (int) ($row['id_equipment'] ?? 0);
            $quantity = (int) ($row['quantity'] ?? 0);
            if ($equipmentId < 1 || $quantity < 1) {
                $this->fail('Chaque ligne doit avoir un équipement et une quantité d\'au moins 1.', '/requests/create');
                return;
            }
            $merged[$equipmentId] = ($merged[$equipmentId] ?? 0) + $quantity;
        }
        if (empty($merged)) {
            $this->fail('Ajoutez au moins un équipement.', '/requests/create');
            return;
        }

        // Vérifie l'existence et la disponibilité actuelle
        $equipmentModel = new EquipmentModel($this->db);
        $items = [];
        foreach ($merged as $equipmentId => $quantity) {
            $equipment = $equipmentModel->getById($equipmentId);
            if ($equipment === null) {
                $this->fail('Un des équipements demandés est introuvable.', '/requests/create');
                return;
            }
            if ($quantity > (int) $equipment['available_quantity']) {
                $this->fail(
                    'Quantité demandée trop élevée pour « ' . $equipment['name'] . ' » ('
                    . (int) $equipment['available_quantity'] . ' disponible(s)).',
                    '/requests/create'
                );
                return;
            }
            $items[] = ['id_equipment' => $equipmentId, 'quantity' => $quantity];
        }

        $pendingStatusId = $this->requestStatusId(StatusLabels::REQUEST_PENDING);
        if ($pendingStatusId === null) {
            $this->fail('Configuration manquante : statut « ' . StatusLabels::REQUEST_PENDING . ' » introuvable.', '/requests/create');
            return;
        }

        $requestId = (new LoanRequestModel($this->db))->create(
            userId: (int) ($user['id'] ?? 0),
            pendingStatusId: $pendingStatusId,
            reason: $reason,
            desiredBorrowDate: $desired,
            expectedReturnDate: $expected,
            items: $items
        );

        if ($requestId === false) {
            $this->fail('Impossible d\'enregistrer la demande.', '/requests/create');
            return;
        }

        $_SESSION['flash_success'] = 'Demande #' . $requestId . ' envoyée.';
        $this->app->redirect('/requests/' . $requestId);
    }

    /** GET /requests/@id : propriétaire ou responsable. */
    public function show(int $id): void
    {
        $user = current_user();
        $staff = Access::isStaff($user);

        $requestModel = new LoanRequestModel($this->db);
        $request = $requestModel->getById($id);

        if ($request === null) {
            $this->app->halt(404, 'Demande introuvable');
            return;
        }
        if (!$staff && (int) $request['id_user'] !== (int) ($user['id'] ?? 0)) {
            $this->app->halt(403, 'Accès refusé');
            return;
        }

        $items = array_map(fn(array $i) => [
            'name'     => $i['equipment_name'],
            'quantity' => (int) $i['quantity'],
        ], (new LoanRequestItemModel($this->db))->getByRequestId($id));

        $loan = (new LoanModel($this->db))->getByRequestId($id);

        render_page('requests/show.php', [
            'title'       => 'Demande #' . $id,
            'pageHeading' => 'Détail de la demande',
            'currentUser' => $user,
            'request'     => [
                'id'               => (int) $request['id'],
                'reason'           => $request['reason'],
                'status'           => $request['status_name'],
                'requested_at'     => Format::date($request['requested_at'], true),
                'borrow_date'      => Format::date($request['desired_borrow_date']),
                'return_date'      => Format::date($request['expected_return_date']),
                'rejection_reason' => $request['rejection_reason'],
                'requester'        => trim($request['first_name'] . ' ' . $request['last_name']),
                'loan_id'          => $loan ? (int) $loan['id'] : null,
                'items'            => $items,
            ],
        ], $staff ? 'layouts/admin.php' : 'layouts/app.php');
    }

    /* ---------------------------------------------------------------
     *  Côté responsable matériel
     * ------------------------------------------------------------- */

    /** GET /admin/requests : demandes en attente. */
    public function review(): void
    {
        if (!$this->requireStaff()) {
            return;
        }

        $pendingId = $this->requestStatusId(StatusLabels::REQUEST_PENDING);
        $result = (new LoanRequestModel($this->db))->searchPaginated(statusId: $pendingId, page: 1, perPage: 50);

        // Clés attendues par la vue requests/review.php
        $requests = array_map(fn(array $r) => [
            'id'        => (int) $r['id'],
            'person'    => trim($r['first_name'] . ' ' . $r['last_name']),
            'equipment' => $this->itemsSummary((int) $r['id']),
            'date'      => Format::date($r['desired_borrow_date']),
            'status'    => $r['status_name'],
        ], $result['items']);

        render_page('requests/review.php', [
            'title'       => 'Demandes à traiter',
            'pageHeading' => 'Demandes à traiter',
            'currentUser' => current_user(),
            'requests'    => $requests,
        ], 'layouts/admin.php');
    }

    /**
     * POST /admin/requests/@id/decision
     *  - decision = ACCEPTEE : attribue automatiquement des unités disponibles et crée le prêt
     *  - decision = REFUSEE  : exige un motif (rejection_reason)
     */
    public function decision(int $id): void
    {
        if (!$this->requireStaff()) {
            return;
        }

        $decision = strtoupper(trim((string) ($_POST['decision'] ?? '')));
        $requestModel = new LoanRequestModel($this->db);
        $request = $requestModel->getById($id);

        if ($request === null) {
            $this->fail('Demande introuvable.', '/admin/requests');
            return;
        }
        if ($request['status_name'] !== StatusLabels::REQUEST_PENDING) {
            $this->fail('Cette demande a déjà été traitée.', '/admin/requests');
            return;
        }

        if ($decision === StatusLabels::REQUEST_REJECTED) {
            $this->reject($id, $requestModel);
            return;
        }
        if ($decision === StatusLabels::REQUEST_ACCEPTED) {
            $this->accept($id, $request, $requestModel);
            return;
        }

        $this->fail('Décision invalide.', '/admin/requests');
    }

    private function reject(int $id, LoanRequestModel $requestModel): void
    {
        $reason = trim((string) ($_POST['rejection_reason'] ?? ''));
        if ($reason === '') {
            $this->fail('Indiquez un motif de refus.', '/admin/requests');
            return;
        }

        $rejectedId = $this->requestStatusId(StatusLabels::REQUEST_REJECTED);
        if ($rejectedId === null || !$requestModel->reject($id, $rejectedId, $reason)) {
            $this->fail('Impossible de refuser la demande.', '/admin/requests');
            return;
        }

        $_SESSION['flash_success'] = 'Demande #' . $id . ' refusée.';
        $this->app->redirect('/admin/requests');
    }

    private function accept(int $id, array $request, LoanRequestModel $requestModel): void
    {
        $acceptedId = $this->requestStatusId(StatusLabels::REQUEST_ACCEPTED);
        $activeLoanId = $this->loanStatusId(StatusLabels::LOAN_ACTIVE);
        if ($acceptedId === null || $activeLoanId === null) {
            $this->fail('Configuration manquante : statuts « ' . StatusLabels::REQUEST_ACCEPTED . ' » / « ' . StatusLabels::LOAN_ACTIVE . ' » introuvables.', '/admin/requests');
            return;
        }

        // Dates du prêt : remise maintenant, échéance en fin de journée du retour prévu
        $borrowedAt = date('Y-m-d H:i:s');
        $dueAt = $request['expected_return_date'] . ' 17:00:00';
        if ($dueAt <= $borrowedAt) {
            $dueAt = $request['expected_return_date'] . ' 23:59:59';
        }
        if ($dueAt <= $borrowedAt) {
            $this->fail('La date de retour prévue est déjà dépassée : refusez la demande ou demandez une nouvelle date.', '/admin/requests');
            return;
        }

        // Attribution automatique : les premières unités DISPONIBLES en bon état
        $unitModel = new EquipmentUnitModel($this->db);
        $assignments = [];
        foreach ((new LoanRequestItemModel($this->db))->getByRequestId($id) as $line) {
            $units = $unitModel->getAvailableByEquipmentId((int) $line['id_equipment'], (int) $line['quantity']);
            if (count($units) < (int) $line['quantity']) {
                $this->fail('Stock insuffisant pour « ' . $line['equipment_name'] . ' » : '
                    . count($units) . ' unité(s) disponible(s) pour ' . (int) $line['quantity'] . ' demandée(s).', '/admin/requests');
                return;
            }
            foreach ($units as $unit) {
                $assignments[] = [
                    'id_request_item'   => (int) $line['id'],
                    'id_equipment_unit' => (int) $unit['id'],
                ];
            }
        }

        $loanId = (new LoanModel($this->db))->createFromRequest(
            requestId: $id,
            loanStatusId: $activeLoanId,
            borrowedAt: $borrowedAt,
            dueAt: $dueAt,
            assignments: $assignments,
            approvedRequestStatusId: $acceptedId
        );

        if ($loanId === false) {
            $this->fail('Impossible de créer le prêt. Aucune modification n\'a été appliquée.', '/admin/requests');
            return;
        }

        $_SESSION['flash_success'] = 'Demande #' . $id . ' acceptée — emprunt #' . $loanId . ' créé.';
        $this->app->redirect('/loans/' . $loanId);
    }

    /* ---------------------------------------------------------------
     *  Utilitaires
     * ------------------------------------------------------------- */

    private function requireStaff(): bool
    {
        if (!Access::isStaff(current_user())) {
            $this->app->halt(403, 'Accès refusé');
            return false;
        }
        return true;
    }

    private function fail(string $message, string $redirectTo): void
    {
        $_SESSION['flash_error'] = $message;
        $this->app->redirect($redirectTo);
    }

    private function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    private function itemsSummary(int $requestId): string
    {
        $lines = array_map(
            fn(array $i) => $i['quantity'] . ' × ' . $i['equipment_name'],
            (new LoanRequestItemModel($this->db))->getByRequestId($requestId)
        );
        return implode(', ', $lines);
    }

    private function requestStatusId(string $name): ?int
    {
        $row = (new RequestStatusModel($this->db))->getByName($name);
        return $row ? (int) $row['id'] : null;
    }

    private function loanStatusId(string $label): ?int
    {
        $row = (new LoanStatusModel($this->db))->getByLabel($label);
        return $row ? (int) $row['id'] : null;
    }
}
