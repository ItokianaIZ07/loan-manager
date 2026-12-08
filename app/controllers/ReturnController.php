<?php
declare(strict_types=1);

namespace App\Controllers;

use app\models\EquipmentUnitModel;
use app\models\LoanItemModel;
use app\models\LoanModel;
use app\models\LoanStatusModel;
use app\models\ReturnItemModel;
use app\models\ReturnRecordModel;
use app\services\StatusLabels;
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

    /** Historique des retours (GET /admin/returns). */
    public function index(): void
    {
        $page = (isset($_GET['page']) && ctype_digit((string) $_GET['page'])) ? max(1, (int) $_GET['page']) : 1;

        $recordModel = new ReturnRecordModel($this->db);
        $itemModel = new ReturnItemModel($this->db);

        $pagination = $recordModel->searchPaginated($page, 15);

        // Clés attendues par la vue returns/index.php
        // Note : return_record n'a pas de colonne "reçu par" -> on affiche un tiret.
        $returns = [];
        foreach ($pagination['items'] as $r) {
            $names = array_map(
                fn(array $i) => $i['equipment_name'] . ' (#' . $i['id_equipment_unit'] . ')',
                $itemModel->getByReturnId((int) $r['id'])
            );
            $returns[] = [
                'id'          => (int) $r['id'],
                'loan'        => (int) $r['id_loan'],
                'date'        => date('d/m/Y H:i', strtotime((string) $r['returned_at']) ?: time()),
                'received_by' => '—',
                'items'       => implode(', ', $names),
            ];
        }

        render_page('returns/index.php', [
            'title'       => 'Historique des retours',
            'pageHeading' => 'Retours',
            'currentUser' => current_user(),
            'returns'     => $returns,
            'page'        => $pagination['page'],
            'totalPages'  => $pagination['total_pages'],
            'total'       => $pagination['total'],
        ], 'layouts/admin.php');
    }

    /** Formulaire de retour (GET /admin/returns/create?loan=ID). */
    public function create(): void
    {
        $loanModel = new LoanModel($this->db);
        $loanItemModel = new LoanItemModel($this->db);

        // Prêts ayant encore au moins une unité à rendre
        $loans = $this->loansToReturn($loanModel);

        $selectedLoanId = (isset($_GET['loan']) && ctype_digit((string) $_GET['loan'])) ? (int) $_GET['loan'] : 0;
        if ($selectedLoanId === 0 && $loans) {
            $selectedLoanId = (int) $loans[0]['id'];
        }

        $loanItems = [];
        if ($selectedLoanId > 0) {
            foreach ($loanItemModel->getPendingReturnByLoanId($selectedLoanId) as $li) {
                // Pas de code d'inventaire en base : on utilise l'identifiant de l'unité.
                $loanItems[] = [
                    'id'   => (int) $li['id'],
                    'code' => 'U-' . str_pad((string) $li['id_equipment_unit'], 3, '0', STR_PAD_LEFT),
                    'name' => $li['equipment_name'],
                ];
            }
        }

        render_page('returns/create.php', [
            'title'          => 'Enregistrer un retour',
            'pageHeading'    => 'Enregistrer un retour',
            'currentUser'    => current_user(),
            'loans'          => $loans,
            'selectedLoanId' => $selectedLoanId,
            'loanItems'      => $loanItems,
            'conditions'     => EquipmentUnitModel::CONDITIONS,
        ], 'layouts/admin.php');
    }

    /** Enregistrement du retour (POST /admin/returns). */
    public function store(): void
    {
        $loanId = (isset($_POST['id_loan']) && ctype_digit((string) $_POST['id_loan'])) ? (int) $_POST['id_loan'] : 0;
        $selected = isset($_POST['items']) && is_array($_POST['items']) ? array_map('intval', $_POST['items']) : [];
        $conditions = isset($_POST['condition']) && is_array($_POST['condition']) ? $_POST['condition'] : [];
        $notes = isset($_POST['notes']) && is_array($_POST['notes']) ? $_POST['notes'] : [];
        $generalNotes = trim((string) ($_POST['general_notes'] ?? ''));

        $back = '/admin/returns/create' . ($loanId > 0 ? '?loan=' . $loanId : '');

        if ($loanId === 0 || empty($selected)) {
            $this->flashError('Sélectionnez un emprunt et au moins un exemplaire retourné.');
            $this->app->redirect($back);
            return;
        }

        $loanModel = new LoanModel($this->db);
        if ($loanModel->getById($loanId) === null) {
            $this->flashError('Emprunt introuvable.');
            $this->app->redirect('/admin/returns/create');
            return;
        }

        // Seules les lignes encore à rendre sont acceptées
        $pendingIds = array_map(
            fn(array $li) => (int) $li['id'],
            (new LoanItemModel($this->db))->getPendingReturnByLoanId($loanId)
        );

        $items = [];
        foreach (array_unique($selected) as $loanItemId) {
            $condition = strtoupper(trim((string) ($conditions[$loanItemId] ?? '')));

            if (!in_array($loanItemId, $pendingIds, true)) {
                $this->flashError('Un des exemplaires sélectionnés a déjà été rendu ou n\'appartient pas à cet emprunt.');
                $this->app->redirect($back);
                return;
            }
            if (!in_array($condition, EquipmentUnitModel::CONDITIONS, true)) {
                $this->flashError('État invalide pour un des exemplaires.');
                $this->app->redirect($back);
                return;
            }

            $items[] = [
                'id_loan_item'        => $loanItemId,
                'condition_on_return' => $condition,
                'notes'               => (string) ($notes[$loanItemId] ?? ''),
            ];
        }

        // Statut "terminé" appliqué automatiquement quand tout est rendu
        $doneStatus = (new LoanStatusModel($this->db))->getByLabel(StatusLabels::LOAN_DONE);
        $doneStatusId = $doneStatus ? (int) $doneStatus['id'] : null;

        $returnId = (new ReturnRecordModel($this->db))->createReturn(
            loanId: $loanId,
            items: $items,
            generalNotes: $generalNotes !== '' ? $generalNotes : null,
            returnedAt: null,
            returnedLoanStatusId: $doneStatusId
        );

        if ($returnId === false) {
            $this->flashError('Impossible d\'enregistrer le retour. Aucune modification n\'a été appliquée.');
            $this->app->redirect($back);
            return;
        }

        $this->flashSuccess('Retour #' . $returnId . ' enregistré.');
        $this->app->redirect('/admin/returns');
    }

    /** Prêts avec au moins une unité non rendue, pour la liste déroulante. */
    private function loansToReturn(LoanModel $loanModel): array
    {
        $result = $loanModel->searchPaginated(page: 1, perPage: 100);
        $loanItemModel = new LoanItemModel($this->db);

        $loans = [];
        foreach ($result['items'] as $l) {
            if ((int) $l['item_count'] === 0) {
                continue;
            }
            if (count($loanItemModel->getPendingReturnByLoanId((int) $l['id'])) === 0) {
                continue;
            }
            $loans[] = [
                'id'    => (int) $l['id'],
                'label' => 'Emprunt #' . $l['id'] . ' — ' . trim($l['first_name'] . ' ' . $l['last_name']),
            ];
        }
        return $loans;
    }

    private function flashSuccess(string $message): void
    {
        $_SESSION['flash_success'] = $message;
    }

    private function flashError(string $message): void
    {
        $_SESSION['flash_error'] = $message;
    }
}
