<?php
declare(strict_types=1);
namespace App\Controllers;

use app\models\EquipmentModel;
use app\models\CategoryModel;
use app\models\EquipmentUnitModel;
use app\services\Access;
use Exception;
use flight\Engine;
use PDO;

class EquipmentController
{
    private Engine $app;
    private PDO $db;

    public function __construct($app, $db)
    {
        $this->db = $db;
        $this->app = $app;
    }

    public function index(): void
    {
        $search = trim((string) ($_GET['search'] ?? ''));

        $rawCategory = $_GET['category'] ?? '';
        $categoryId = ($rawCategory !== '' && ctype_digit((string) $rawCategory))
            ? (int) $rawCategory
            : null;

        $rawAvailable = $_GET['available'] ?? '';
        $onlyAvailable = match ($rawAvailable) {
            '1', 'true' => true,
            '0', 'false' => false,
            default => null,
        };

        $sortBy = (string) ($_GET['sort'] ?? 'id');
        $sortDir = (string) ($_GET['dir'] ?? 'DESC');

        $page = (isset($_GET['page']) && ctype_digit((string) $_GET['page']))
            ? max(1, (int) $_GET['page'])
            : 1;

        $perPage = 9; // Grille 3 colonnes : multiple de 3 pratique

        $equipmentModel = new EquipmentModel($this->db);
        $categoryModel = new CategoryModel($this->db);

        $pagination = $equipmentModel->searchPaginated(
            search: $search,
            categoryId: $categoryId,
            onlyAvailable: $onlyAvailable,
            includeArchived: false,
            sortBy: $sortBy,
            sortDir: $sortDir,
            page: $page,
            perPage: $perPage
        );

        $categories = $categoryModel->getAll();

        render_page('equipment/index.php', [
            'equipments' => $pagination['items'],
            'total' => $pagination['total'],
            'page' => $pagination['page'],
            'perPage' => $pagination['per_page'],
            'totalPages' => $pagination['total_pages'],
            'search' => $search,
            'selectedCategory' => $categoryId,
            'onlyAvailable' => $onlyAvailable,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'categories' => $categories,
        ]);
    }

    public function show(int $id): void
    {
        if ($id <= 0) {
            $this->app->halt(404, 'Équipement introuvable');
            return;
        }

        $currentUser = $_SESSION['user'];
        $includeArchived = Access::isStaff($currentUser);

        $equipmentModel = new EquipmentModel($this->db);
        $item = $equipmentModel->getById($id, $includeArchived);

        if (!$item) {
            $this->app->halt(404, 'Équipement introuvable');
            return;
        }

        $item['icon'] = $item['icon'] ?? $this->resolveCategoryIcon($item['category_name'] ?? null);
        $item['available_quantity'] = (int) ($item['available_quantity'] ?? 0);
        $item['total_quantity'] = (int) ($item['total_quantity'] ?? 0);

        render_page('equipment/show.php', [
            'title' => $item['name'],
            'pageHeading' => 'Détail équipement',
            'currentUser' => $currentUser,
            'equipment' => $item,
        ]);
    }

    public function addUnits(int $id): void
    {
        if (!Access::isStaff($_SESSION['user'] ?? null)) {
            $this->app->halt(403, 'Accès refusé');
            return;
        }

        $equipment = (new EquipmentModel($this->db))->getById($id);
        if (!$equipment) {
            $this->app->halt(404, 'Équipement introuvable ou archivé');
            return;
        }

        $rawQuantity = $_POST['quantity'] ?? null;
        $quantity = \is_scalar($rawQuantity) ? filter_var($rawQuantity, FILTER_VALIDATE_INT) : false;
        $condition = \is_string($_POST['condition'] ?? null) ? $_POST['condition'] : '';
        if (!$quantity || $quantity < 1 || $quantity > 1000 ||
            !\in_array($condition, ['NEUF', 'BON'], true)) {
            $_SESSION['flash_error'] = 'Saisissez une quantité entre 1 et 1000 et un état valide.';
            $this->app->redirect('/equipments/' . $id);
            return;
        }

        $created = (new EquipmentUnitModel($this->db))->createMany($id, $quantity, $condition);
        if ($created !== $quantity) {
            $_SESSION['flash_error'] = 'Les exemplaires n’ont pas pu être ajoutés au stock.';
            $this->app->redirect('/equipments/' . $id);
            return;
        }

        $_SESSION['flash_success'] = $quantity . ' exemplaire(s) ajouté(s) au stock.';
        $this->app->redirect('/equipments/' . $id);
    }

    public function adjustStock(int $id): void
    {
        $equipmentModel = new EquipmentModel($this->db);
        $equipment = $equipmentModel->getById($id);
        if (!$equipment) {
            $this->app->halt(404, 'Équipement introuvable ou archivé');
            return;
        }

        $rawTarget = $_POST['target_quantity'] ?? null;
        $target = \is_scalar($rawTarget) ? filter_var((string) $rawTarget, FILTER_VALIDATE_INT) : false;
        $condition = \is_string($_POST['condition'] ?? null) ? $_POST['condition'] : '';
        if ($target === false || $target < 0 || $target > 10000 ||
            !\in_array($condition, ['NEUF', 'BON'], true)) {
            $_SESSION['flash_error'] = 'Saisissez un total cible entre 0 et 10000 et un état valide.';
            $this->app->redirect('/equipments/' . $id);
            return;
        }

        $unitModel = new EquipmentUnitModel($this->db);
        $counts = $unitModel->countByStatus($id);
        $borrowed = (int) ($counts['EMPRUNTE'] ?? 0);
        if ($target < $borrowed) {
            $_SESSION['flash_error'] = 'Le total cible ne peut pas être inférieur aux exemplaires actuellement empruntés.';
            $this->app->redirect('/equipments/' . $id);
            return;
        }
        if (!$unitModel->reconcileStock($id, $target, $condition)) {
            $_SESSION['flash_error'] = 'Le stock n’a pas été modifié : la réduction dépasse les exemplaires disponibles pouvant être retirés.';
            $this->app->redirect('/equipments/' . $id);
            return;
        }

        $_SESSION['flash_success'] = 'Le stock a été ajusté au total cible de ' . $target . ' exemplaire(s).';
        $this->app->redirect('/equipments/' . $id);
    }

    private function resolveCategoryIcon(?string $categoryName): string
    {
        return match (strtolower(trim((string) $categoryName))) {
            'informatique' => '💻',
            'audio-visuel' => '🎥',
            'réseau & labo',
            'reseau & labo' => '🔌',
            'outillage' => '🛠️',
            default => '📦',
        };
    }

    public function create(): void
    {
        $categoryModel = new CategoryModel($this->db);
        $categories = $categoryModel->getAll();

        render_page('equipment/create.php', ['title' => 'Ajouter un équipement', 'pageHeading' => 'Nouvel équipement', 'categories' => $categories]);
    }

    public function store(): void
    {
        $name = $_POST['name'];
        $categoryId = $_POST['id_category'];
        $purchase_date = $_POST['purchase_date'];
        $purchase_price = $_POST['purchase_price'];
        $message = '';

        if (!$name || !$categoryId || !$purchase_date || !$purchase_price) {
            $message = 'Veuillez remplir toutes les champs';
        }

        if ($purchase_price < 0) {
            $message = 'le prix doit être positif';
        }

        if ($message !== '') {
            $_SESSION['flash_error'] = $message;
            $this->app->redirect('/equipments/create', 400);
            $this->app->halt(400, $message);
            return;
        }

        $model = new EquipmentModel($this->db);
        try {
            $model->create($name, $purchase_date, (float) $purchase_price, (int) $categoryId);
        } catch (Exception $e) {
            $_SESSION['flash_error'] = $e;
            $this->app->redirect('/equipments/create', 500);
            $this->app->halt(500, $e);
            return;
        }

        $this->app->redirect('/equipments');
    }

    public function editForm(int $id): void
    {
        $equipment = (new EquipmentModel($this->db))->getById($id, true);
        if (!$equipment) {
            $this->app->halt(404, 'Équipement introuvable');
            return;
        }

        render_page('equipment/edit.php', [
            'title' => 'Modifier un équipement',
            'pageHeading' => 'Modifier un équipement',
            'currentUser' => current_user(),
            'equipment' => $equipment,
            'categories' => (new CategoryModel($this->db))->getAll(),
        ]);
    }

    public function update(int $id): void
    {
        $name = \is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $rawCategory = $_POST['id_category'] ?? '';
        $categoryId = $rawCategory === ''
            ? null
            : (\is_scalar($rawCategory) ? filter_var((string) $rawCategory, FILTER_VALIDATE_INT) : false);
        $purchaseDate = \is_string($_POST['purchase_date'] ?? null) ? trim($_POST['purchase_date']) : '';
        $rawPrice = $_POST['purchase_price'] ?? '';
        $price = $rawPrice === '' ? null : (is_scalar($rawPrice) && is_numeric((string) $rawPrice) ? (float) $rawPrice : false);

        $date = $purchaseDate === '' ? null : \DateTimeImmutable::createFromFormat('!Y-m-d', $purchaseDate);
        if ($name === '' || strlen($name) > 200 ||
            ($categoryId !== null && ($categoryId === false || $categoryId < 1)) ||
            ($purchaseDate !== '' && ($date === false || $date->format('Y-m-d') !== $purchaseDate)) ||
            $price === false || ($price !== null && $price < 0) ||
            !(new EquipmentModel($this->db))->update(
                $id,
                $name,
                $purchaseDate !== '' ? $purchaseDate : null,
                $price,
                $categoryId
            )) {
            $_SESSION['flash_error'] = 'Vérifiez les informations de l’équipement.';
            $this->app->redirect('/equipments/' . $id . '/edit');
            return;
        }

        $_SESSION['flash_success'] = 'L’équipement a été mis à jour.';
        $this->app->redirect('/equipments/' . $id);
    }

    public function units(int $id): void
    {
        $equipmentModel = new EquipmentModel($this->db);
        $equipment = $equipmentModel->getById($id, true);
        if (!$equipment) {
            $this->app->halt(404, 'Équipement introuvable');
            return;
        }

        render_page('equipment/units.php', [
            'title' => 'Inventaire des exemplaires',
            'pageHeading' => 'Inventaire',
            'currentUser' => current_user(),
            'equipment' => $equipment,
            'units' => (new EquipmentUnitModel($this->db))->getByEquipmentId($id),
        ], 'layouts/admin.php');
    }

    public function archive(int $id): void
    {
        if (!(new EquipmentModel($this->db))->archive($id)) {
            $_SESSION['flash_error'] = 'L’équipement ne peut pas être archivé tant qu’un exemplaire est emprunté.';
            $this->app->redirect('/equipments/' . $id);
            return;
        }
        $_SESSION['flash_success'] = 'L’équipement a été archivé.';
        $this->app->redirect('/equipments/' . $id);
    }

    public function restore(int $id): void
    {
        if (!(new EquipmentModel($this->db))->restore($id)) {
            $_SESSION['flash_error'] = 'L’équipement n’a pas pu être restauré.';
            $this->app->redirect('/equipments/' . $id);
            return;
        }
        $_SESSION['flash_success'] = 'L’équipement a été restauré.';
        $this->app->redirect('/equipments/' . $id);
    }

    public function deletePermanently(int $id): void
    {
        if (!(new EquipmentModel($this->db))->deletePermanently($id)) {
            $_SESSION['flash_error'] = 'Suppression impossible : archivez d’abord l’équipement et vérifiez qu’aucun exemplaire ou historique ne lui est rattaché.';
            $this->app->redirect('/equipments/' . $id);
            return;
        }

        $_SESSION['flash_success'] = 'L’équipement archivé a été supprimé définitivement.';
        $this->app->redirect('/equipments');
    }
}
