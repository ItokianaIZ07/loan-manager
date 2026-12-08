<?php
declare(strict_types=1);
namespace App\Controllers;

use app\models\LoanItemModel;
use app\models\LoanModel;
use app\services\Access;
use app\services\Format;
use flight\Engine;
use PDO;

class LoanController
{
    private Engine $app;
    private PDO $db;

    public function __construct($app, $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    /**
     * GET /loans
     * - utilisateur : ses propres emprunts
     * - responsable / admin : tous les emprunts (le menu admin pointe aussi vers /loans)
     */
    public function index(): void
    {
        $user = current_user();
        $staff = Access::isStaff($user);

        $page = (isset($_GET['page']) && ctype_digit((string) $_GET['page'])) ? max(1, (int) $_GET['page']) : 1;
        $statusId = (isset($_GET['status']) && ctype_digit((string) $_GET['status'])) ? (int) $_GET['status'] : null;

        $loanModel = new LoanModel($this->db);
        $loanItemModel = new LoanItemModel($this->db);

        $result = $loanModel->searchPaginated(
            userId: $staff ? null : (int) ($user['id'] ?? 0),
            statusId: $statusId,
            page: $page,
            perPage: 20
        );

        // Clés attendues par la vue loans/index.php
        $loans = [];
        foreach ($result['items'] as $l) {
            $names = array_map(
                fn(array $i) => $i['equipment_name'] . ' (' . Format::unitCode((int) $i['id_equipment_unit']) . ')',
                $loanItemModel->getByLoanId((int) $l['id'])
            );
            $loans[] = [
                'id'       => (int) $l['id'],
                'items'    => implode(', ', $names),
                'borrowed' => Format::date($l['borrowed_at']),
                'due'      => Format::date($l['due_at']),
                'status'   => $l['status_label'],
                'borrower' => trim($l['first_name'] . ' ' . $l['last_name']),
            ];
        }

        render_page('loans/index.php', [
            'title'       => $staff ? 'Emprunts' : 'Mes emprunts',
            'pageHeading' => $staff ? 'Emprunts' : 'Mes emprunts',
            'currentUser' => $user,
            'loans'       => $loans,
            'isStaff'     => $staff,
            'page'        => $result['page'],
            'totalPages'  => $result['total_pages'],
        ], $staff ? 'layouts/admin.php' : 'layouts/app.php');
    }

    /** GET /loans/@id : propriétaire du prêt ou responsable uniquement. */
    public function show(int $id): void
    {
        $user = current_user();
        $staff = Access::isStaff($user);

        $loan = (new LoanModel($this->db))->getById($id);
        if ($loan === null) {
            $this->app->halt(404, 'Emprunt introuvable');
            return;
        }
        if (!$staff && (int) $loan['id_user'] !== (int) ($user['id'] ?? 0)) {
            $this->app->halt(403, 'Accès refusé');
            return;
        }

        $items = array_map(fn(array $i) => [
            'code'      => Format::unitCode((int) $i['id_equipment_unit']),
            'name'      => $i['equipment_name'],
            'condition' => $i['unit_condition'],
            'returned'  => (int) $i['is_returned'] > 0,
        ], (new LoanItemModel($this->db))->getByLoanId($id));

        render_page('loans/show.php', [
            'title'       => 'Emprunt #' . $id,
            'pageHeading' => 'Détail de l’emprunt',
            'currentUser' => $user,
            'isStaff'     => $staff,
            'loan'        => [
                'id'       => (int) $loan['id'],
                'borrowed' => Format::date($loan['borrowed_at'], true),
                'due'      => Format::date($loan['due_at'], true),
                'status'   => $loan['status_label'],
                'borrower' => trim($loan['first_name'] . ' ' . $loan['last_name']),
                'reason'   => $loan['reason'],
                'items'    => $items,
            ],
        ], $staff ? 'layouts/admin.php' : 'layouts/app.php');
    }
}
