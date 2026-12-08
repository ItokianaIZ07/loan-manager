<?php
declare(strict_types=1);

namespace App\Controllers;

use app\models\LoanItemModel;
use app\models\LoanModel;
use app\models\LoanStatusModel;
use app\models\ReturnItemModel;
use app\models\ReturnRecordModel;
use flight\Engine;
use PDO;

class ReturnController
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
        $model = new ReturnRecordModel($this->db);
        $records = $model->searchPaginated(1, 100)['items'];
        foreach ($records as &$record) {
            $items = (new ReturnItemModel($this->db))->getByReturnId((int) $record['id']);
            $record['loan'] = (int) $record['id_loan'];
            $record['date'] = date('d/m/Y H:i', strtotime($record['returned_at']));
            $record['received_by'] = $record['username'];
            $record['items'] = implode(', ', array_map(
                static fn(array $item): string => $item['equipment_name'],
                $items
            ));
        }
        unset($record);

        render_page('returns/index.php', [
            'title' => 'Historique des retours',
            'pageHeading' => 'Retours',
            'currentUser' => $user,
            'returns' => $records,
        ], 'layouts/admin.php');
    }

    public function create(array $user): void
    {
        $loanModel = new LoanModel($this->db);
        $loans = $loanModel->getOutstandingLoans();
        $loanItemModel = new LoanItemModel($this->db);
        foreach ($loans as &$loan) {
            $loan['items'] = $loanItemModel->getPendingReturnByLoanId((int) $loan['id']);
            $loan['borrower'] = $loan['first_name'] . ' ' . $loan['last_name'];
        }
        unset($loan);

        $selectedLoanId = filter_var($_GET['loan'] ?? null, FILTER_VALIDATE_INT);
        if ($selectedLoanId) {
            $loans = array_values(array_filter(
                $loans,
                static fn(array $loan): bool => (int) $loan['id'] === (int) $selectedLoanId
            ));
        }
        render_page('returns/create.php', [
            'title' => 'Enregistrer un retour',
            'pageHeading' => 'Enregistrer un retour',
            'currentUser' => $user,
            'loans' => $loans,
            'selectedLoanId' => $selectedLoanId ? (int) $selectedLoanId : null,
        ], 'layouts/admin.php');
    }

    public function store(array $user): void
    {
        if (($user['role_label'] ?? '') !== 'ADMINISTRATEUR') {
            $this->app->halt(403, 'Accès refusé');
            return;
        }

        $rawLoanId = $_POST['id_loan'] ?? null;
        $loanId = \is_scalar($rawLoanId) ? filter_var($rawLoanId, FILTER_VALIDATE_INT) : false;
        $rawItems = $_POST['items'] ?? [];
        if (!$loanId || !\is_array($rawItems) || \count($rawItems) === 0) {
            $this->fail('/admin/returns/create', 'Sélectionnez un prêt et au moins un exemplaire à enregistrer.');
            return;
        }

        $conditions = $_POST['condition'] ?? [];
        $notes = $_POST['notes'] ?? [];
        if (!\is_array($conditions) || !\is_array($notes)) {
            $this->fail('/admin/returns/create', 'Les informations de retour sont invalides.');
            return;
        }
        $items = [];
        foreach ($rawItems as $rawItemId) {
            $itemId = \is_scalar($rawItemId) ? filter_var($rawItemId, FILTER_VALIDATE_INT) : false;
            if (!$itemId || !isset($conditions[$itemId]) || !\is_string($conditions[$itemId])) {
                $this->fail('/admin/returns/create', 'Chaque exemplaire sélectionné doit avoir un état de retour valide.');
                return;
            }
            if (isset($notes[$itemId]) &&
                (!\is_string($notes[$itemId]) || \strlen($notes[$itemId]) > 1000)) {
                $this->fail('/admin/returns/create', 'Les observations de retour sont invalides.');
                return;
            }
            $items[] = [
                'id_loan_item' => (int) $itemId,
                'condition_on_return' => $conditions[$itemId],
                'notes' => $notes[$itemId] ?? null,
            ];
        }
        $generalNotes = $_POST['general_notes'] ?? '';
        if (!\is_string($generalNotes) || \strlen($generalNotes) > 2000) {
            $this->fail('/admin/returns/create', 'Les observations générales sont invalides.');
            return;
        }

        $returnedStatus = (new LoanStatusModel($this->db))->getByLabel('TERMINE');
        if (!$returnedStatus) {
            error_log('Missing TERMINE loan status; initialize database/db.sql.');
            $this->fail('/admin/returns/create', 'Le service de retours est indisponible.');
            return;
        }

        $returnId = (new ReturnRecordModel($this->db))->createReturn(
            (int) $loanId,
            $items,
            $generalNotes,
            null,
            (int) $returnedStatus['id']
        );
        if ($returnId === false) {
            $this->fail('/admin/returns/create?loan=' . (int) $loanId, 'Le retour n’a pas pu être enregistré. Vérifiez que les exemplaires sont encore en attente.');
            return;
        }

        $_SESSION['flash_success'] = 'Le retour a été enregistré.';
        $this->app->redirect('/admin/returns');
    }

    private function fail(string $url, string $message): void
    {
        $_SESSION['flash_error'] = $message;
        $this->app->redirect($url);
    }
}
