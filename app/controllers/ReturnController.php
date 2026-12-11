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

    /** Historique des retours (GET /returns). */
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
        ]);
    }

    /** Formulaire de retour (GET /returns/create?loan=ID). */
    public function create(): void
    {
        $loanModel = new LoanModel($this->db);
        $loanItemModel = new LoanItemModel($this->db);
        $formData = $_SESSION['return_form_data'] ?? [];
        $errors = $_SESSION['return_form_errors'] ?? [];
        unset($_SESSION['return_form_data'], $_SESSION['return_form_errors']);

        // Prêts ayant encore au moins une unité à rendre
        $loans = $this->loansToReturn($loanModel);

        $selectedLoanId = (int) ($formData['id_loan'] ?? (
            isset($_GET['loan']) && ctype_digit((string) $_GET['loan']) ? (int) $_GET['loan'] : 0
        ));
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
            'formData'       => $formData,
            'errors'         => $errors,
        ], 'layouts/admin.php');
    }

    /** Enregistrement du retour (POST /returns). */
    public function store(): void
    {
        $rawLoanId = $_POST['id_loan'] ?? null;
        $loanId = \is_scalar($rawLoanId) && ctype_digit((string) $rawLoanId) ? (int) $rawLoanId : 0;
        $selected = [];
        $rawSelected = $_POST['items'] ?? [];
        if (\is_array($rawSelected)) {
            foreach ($rawSelected as $rawId) {
                $selected[] = \is_scalar($rawId) && filter_var($rawId, FILTER_VALIDATE_INT) !== false
                    ? (int) $rawId
                    : 0;
            }
        }
        $conditions = \is_array($_POST['condition'] ?? null) ? $_POST['condition'] : [];
        $notes = \is_array($_POST['notes'] ?? null) ? $_POST['notes'] : [];
        $generalNotes = \is_string($_POST['general_notes'] ?? null) ? trim($_POST['general_notes']) : '';

        $back = '/returns/create' . ($loanId > 0 ? '?loan=' . $loanId : '');

        if ($loanId === 0 || empty($selected)) {
            $errors = $loanId === 0
                ? ['id_loan' => 'Sélectionnez un emprunt valide.']
                : ['items' => 'Sélectionnez au moins un exemplaire à retourner.'];
            $this->failReturnForm($back, $loanId, $selected, $conditions, $notes, $generalNotes, $errors);
            return;
        }
        if (strlen($generalNotes) > 2000) {
            $this->failReturnForm($back, $loanId, $selected, $conditions, $notes, $generalNotes, [
                'general_notes' => 'Les observations ne peuvent pas dépasser 2000 caractères.',
            ]);
            return;
        }

        $loanModel = new LoanModel($this->db);
        if ($loanModel->getById($loanId) === null) {
            $this->failReturnForm('/returns/create', $loanId, $selected, $conditions, $notes, $generalNotes, [
                'id_loan' => 'Sélectionnez un emprunt valide.',
            ]);
            return;
        }

        // Seules les lignes encore à rendre sont acceptées
        $pendingIds = array_map(
            fn(array $li) => (int) $li['id'],
            (new LoanItemModel($this->db))->getPendingReturnByLoanId($loanId)
        );

        $items = [];
        foreach (array_unique($selected) as $loanItemId) {
            $rawCondition = $conditions[$loanItemId] ?? '';
            $condition = \is_string($rawCondition) ? strtoupper(trim($rawCondition)) : '';
            $rawNote = $notes[$loanItemId] ?? '';
            $note = \is_string($rawNote) ? $rawNote : '';

            if (!in_array($loanItemId, $pendingIds, true)) {
                $this->failReturnForm($back, $loanId, $selected, $conditions, $notes, $generalNotes, [
                    'items' => 'Un exemplaire sélectionné a déjà été rendu ou n’appartient pas à cet emprunt.',
                ]);
                return;
            }
            if (!in_array($condition, EquipmentUnitModel::CONDITIONS, true)) {
                $this->failReturnForm($back, $loanId, $selected, $conditions, $notes, $generalNotes, [
                    'condition:' . $loanItemId => 'Choisissez un état valide.',
                ]);
                return;
            }
            if (strlen($note) > 1000) {
                $this->failReturnForm($back, $loanId, $selected, $conditions, $notes, $generalNotes, [
                    'notes:' . $loanItemId => 'La remarque ne peut pas dépasser 1000 caractères.',
                ]);
                return;
            }

            $items[] = [
                'id_loan_item'        => $loanItemId,
                'condition_on_return' => $condition,
                'notes'               => $note,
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
        $this->app->redirect('/returns');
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

    private function failReturnForm(
        string $url,
        int $loanId,
        array $selected,
        array $conditions,
        array $notes,
        string $generalNotes,
        array $errors
    ): void {
        $safeConditions = [];
        foreach ($conditions as $id => $condition) {
            if (\is_scalar($id) && \is_scalar($condition)) {
                $safeConditions[(string) $id] = (string) $condition;
            }
        }
        $safeNotes = [];
        foreach ($notes as $id => $note) {
            if (\is_scalar($id) && \is_scalar($note)) {
                $safeNotes[(string) $id] = (string) $note;
            }
        }

        $_SESSION['return_form_data'] = [
            'id_loan' => $loanId,
            'items' => array_values(array_unique(array_filter(array_map('intval', $selected), static fn(int $id): bool => $id > 0))),
            'condition' => $safeConditions,
            'notes' => $safeNotes,
            'general_notes' => $generalNotes,
        ];
        $_SESSION['return_form_errors'] = $errors;
        $_SESSION['flash_error'] = 'Vérifiez les champs signalés.';
        $this->app->redirect($url);
    }
}
