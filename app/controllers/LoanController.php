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

    public function __construct(Engine $app, PDO $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(array $user): void
    {
        $isAdmin = ($user['role_label'] ?? '') === 'ADMINISTRATEUR';
        $model = new LoanModel($this->db);
        $loans = $model->searchPaginated($isAdmin ? null : (int) $user['id'], null, null, 1, 100)['items'];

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
