<?php
declare(strict_types=1);
namespace App\Controllers;

use app\models\EquipmentModel;
use app\models\LoanModel;
use app\models\LoanRequestItemModel;
use app\models\LoanRequestModel;
use app\models\LoanStatusModel;
use app\models\RequestStatusModel;
use app\services\StatusLabels;
use flight\Engine;
use PDO;

class DashboardController
{
    private Engine $app;
    private PDO $db;

    public function __construct($app, $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    /** Dashboard de l'utilisateur connecté (étudiant / enseignant). */
    public function index(): void
    {
        $user = current_user();
        $userId = (int) ($user['id'] ?? 0);

        $requestModel = new LoanRequestModel($this->db);
        $loanModel = new LoanModel($this->db);

        $pendingId = $this->requestStatusId(StatusLabels::REQUEST_PENDING);
        $activeId = $this->loanStatusId(StatusLabels::LOAN_ACTIVE);

        $myRequests = $requestModel->searchPaginated(userId: $userId, page: 1, perPage: 5);

        $stats = [
            'requests'     => $myRequests['total'],
            'pending'      => $pendingId !== null
                ? $requestModel->searchPaginated(userId: $userId, statusId: $pendingId, page: 1, perPage: 1)['total']
                : 0,
            'active_loans' => $activeId !== null
                ? $loanModel->searchPaginated(userId: $userId, statusId: $activeId, page: 1, perPage: 1)['total']
                : 0,
            'late_loans'   => count($loanModel->getLateLoans($userId)),
        ];

        // Clés attendues par la vue dashboard/index.php
        $requests = array_map(fn(array $r) => [
            'id'                   => (int) $r['id'],
            'requested_at'         => $this->formatDate($r['requested_at']),
            'expected_return_date' => $this->formatDate($r['expected_return_date']),
            'status'               => $r['status_name'],
        ], $myRequests['items']);

        render_page('dashboard/index.php', [
            'title'       => 'Tableau de bord',
            'pageHeading' => 'Tableau de bord',
            'currentUser' => $user,
            'stats'       => $stats,
            'requests'    => $requests,
        ]);
    }

    /** Dashboard du responsable matériel / administrateur. */
    public function admin(): void
    {
        $rawPeriod = $_GET['period'] ?? 'today';
        if (!\is_string($rawPeriod) || !\in_array($rawPeriod, ['today', '7d', '30d'], true)) {
            $_SESSION['flash_error'] = 'La période sélectionnée est invalide.';
            $this->app->redirect('/dashboard');
            return;
        }

        $today = new \DateTimeImmutable('today');
        $daysBack = ['today' => 0, '7d' => 6, '30d' => 29][$rawPeriod];
        $periodStart = $today->modify('-' . $daysBack . ' days');
        $periodEnd = $today->modify('+1 day');

        $equipmentModel = new EquipmentModel($this->db);
        $requestModel = new LoanRequestModel($this->db);
        $itemModel = new LoanRequestItemModel($this->db);
        $loanModel = new LoanModel($this->db);

        $requestCountsByDate = $requestModel->getDailyRequestCounts($periodStart, $periodEnd);
        $dailyRequests = [];
        $requestsInPeriod = 0;
        for ($date = $periodStart; $date < $periodEnd; $date = $date->modify('+1 day')) {
            $dateKey = $date->format('Y-m-d');
            $total = $requestCountsByDate[$dateKey] ?? 0;
            $dailyRequests[] = [
                'date' => $dateKey,
                'label' => $date->format('d/m'),
                'total' => $total,
            ];
            $requestsInPeriod += $total;
        }

        $pendingId = $this->requestStatusId(StatusLabels::REQUEST_PENDING);
        $activeId = $this->loanStatusId(StatusLabels::LOAN_ACTIVE);

        $eq = $equipmentModel->getDashboardStats();

        $stats = [
            'equipment'    => (int) ($eq['total_equipments'] ?? 0) - (int) ($eq['archived_equipments'] ?? 0),
            'available'    => (int) ($eq['total_available_units'] ?? 0),
            'requests_in_period' => $requestsInPeriod,
            'pending'      => $pendingId !== null
                ? $requestModel->searchPaginated(statusId: $pendingId, page: 1, perPage: 1)['total']
                : 0,
            'active_loans' => $activeId !== null
                ? $loanModel->searchPaginated(statusId: $activeId, page: 1, perPage: 1)['total']
                : 0,
        ];

        // Demandes récentes à traiter (en attente si le statut existe, sinon les plus récentes)
        $recent = $requestModel->searchPaginated(statusId: $pendingId, page: 1, perPage: 5);

        $requests = [];
        foreach ($recent['items'] as $r) {
            $lines = array_map(
                fn(array $i) => $i['quantity'] . ' × ' . $i['equipment_name'],
                $itemModel->getByRequestId((int) $r['id'])
            );
            $requests[] = [
                'id'        => (int) $r['id'],
                'person'    => trim($r['first_name'] . ' ' . $r['last_name']),
                'equipment' => implode(', ', $lines),
                'date'      => $this->formatDate($r['requested_at']),
                'status'    => $r['status_name'],
            ];
        }

        render_page('dashboard/admin.php', [
            'title'       => 'Administration',
            'pageHeading' => 'Vue générale',
            'currentUser' => current_user(),
            'stats'       => $stats,
            'requests'    => $requests,
            'period'      => $rawPeriod,
            'dailyRequests' => $dailyRequests,
        ]);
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

    private function formatDate(?string $date): string
    {
        if ($date === null || $date === '') {
            return '—';
        }
        $ts = strtotime($date);
        return $ts !== false ? date('d/m/Y', $ts) : $date;
    }
}
