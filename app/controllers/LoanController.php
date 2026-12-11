<?php
declare(strict_types=1);

namespace App\Controllers;

use app\models\LoanItemModel;
use app\models\LoanModel;
use app\models\LoanStatusModel;
use app\models\EquipmentModel;
use flight\Engine;
use PDO;

class LoanController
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
        $model = new LoanModel($this->db);
        $loanStatuses = (new LoanStatusModel($this->db))->getAll();
        $equipmentOptions = (new EquipmentModel($this->db))->getFilterOptions();

        $rawStatus = $_GET['status'] ?? '';
        $statusId = \is_scalar($rawStatus) && ctype_digit((string) $rawStatus)
            ? (int) $rawStatus
            : null;
        if ($statusId !== null && !\in_array($statusId, array_column($loanStatuses, 'id'), false)) {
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
        $dateFrom = \is_string($_GET['from'] ?? null) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $_GET['from']) : false;
        $dateTo = \is_string($_GET['to'] ?? null) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $_GET['to']) : false;
        $dateFrom = $dateFrom !== false && $dateFrom->format('Y-m-d') === ($_GET['from'] ?? null) ? $_GET['from'] : null;
        $dateTo = $dateTo !== false && $dateTo->format('Y-m-d') === ($_GET['to'] ?? null) ? $_GET['to'] : null;
        $sortBy = \is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'created_at';
        $sortDir = \is_string($_GET['dir'] ?? null) ? strtoupper($_GET['dir']) : 'DESC';
        $page = \is_string($_GET['page'] ?? null) && ctype_digit($_GET['page'])
            ? max(1, (int) $_GET['page'])
            : 1;
        $perPage = 10;

        $pagination = $model->searchPaginated(
            $isAdmin ? null : (int) $user['id'],
            $equipmentId,
            $statusId,
            $page,
            $perPage,
            $search,
            $dateFrom,
            $dateTo,
            $sortBy,
            $sortDir
        );
        $loans = $pagination['items'];

        foreach ($loans as &$loan) {
            $items = (new LoanItemModel($this->db))->getByLoanId((int) $loan['id']);
            $loan['items'] = implode(', ', array_map(
                static fn(array $item): string => $item['equipment_name'] . ' (#' . (int) $item['id_equipment_unit'] . ')',
                $items
            ));
            $loan['borrower'] = $loan['username'] ?? '';
            $loan['borrowed'] = date('d/m/Y', strtotime($loan['borrowed_at']));
            $loan['due'] = date('d/m/Y', strtotime($loan['due_at']));
            $loan['status'] = $loan['status_label'];
        }
        unset($loan);

        render_page('loans/index.php', [
            'title' => $isAdmin ? 'Tous les prêts' : 'Mes emprunts',
            'pageHeading' => $isAdmin ? 'Tous les prêts' : 'Mes emprunts',
            'currentUser' => $user,
            'loans' => $loans,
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
            'loanStatuses' => $loanStatuses,
            'equipmentOptions' => $equipmentOptions,
        ], $isAdmin ? 'layouts/admin.php' : 'layouts/app.php');
    }

    public function createForm(): void
    {
        $this->app->redirect('/requests/create');
    }

    public function show(int $id, array $user): void
    {
        $model = new LoanModel($this->db);
        $loan = $model->getById($id);
        if (!$loan) {
            $this->app->halt(404, 'Prêt introuvable');
            return;
        }
        if ((int) $loan['id_user'] !== (int) $user['id'] &&
            ($user['role_label'] ?? '') !== 'ADMINISTRATEUR') {
            $this->app->halt(403, 'Accès refusé');
            return;
        }

        $loan['borrowed'] = date('d/m/Y H:i', strtotime($loan['borrowed_at']));
        $loan['due'] = date('d/m/Y', strtotime($loan['due_at']));
        $loan['status'] = $loan['status_label'];
        $loan['items'] = (new LoanItemModel($this->db))->getByLoanId($id);
        $loan['pending_items'] = array_values(array_filter(
            $loan['items'],
            static fn(array $item): bool => !(bool) $item['is_returned']
        ));

        render_page('loans/show.php', [
            'title' => 'Emprunt #' . $id,
            'pageHeading' => 'Détail de l’emprunt',
            'currentUser' => $user,
            'loan' => $loan,
            'isAdmin' => ($user['role_label'] ?? '') === 'ADMINISTRATEUR',
        ]);
    }

    public function updateDueDate(int $id, array $user): void
    {
        if (($user['role_label'] ?? '') !== 'ADMINISTRATEUR') {
            $this->app->halt(403, 'Accès refusé');
            return;
        }
        $newDueDate = \is_string($_POST['due_at'] ?? null) ? trim($_POST['due_at']) : '';
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $newDueDate);
        $loan = (new LoanModel($this->db))->getById($id);
        if (!$loan || $date === false || $date->format('Y-m-d') !== $newDueDate ||
            $newDueDate <= substr((string) $loan['borrowed_at'], 0, 10) ||
            !(new LoanModel($this->db))->updateDueDate($id, $newDueDate . ' 23:59:59')) {
            $_SESSION['flash_error'] = 'La nouvelle échéance est invalide.';
            $this->app->redirect('/loans/' . $id);
            return;
        }
        $_SESSION['flash_success'] = 'La date de retour prévue a été mise à jour.';
        $this->app->redirect('/loans/' . $id);
    }
}
