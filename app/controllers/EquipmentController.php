<?php
declare(strict_types=1);
namespace App\Controllers;

use app\models\EquipmentModel;
use app\models\CategoryModel;
use app\models\EquipmentUnitModel;
use app\services\Access;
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
        $stockForms = $_SESSION['equipment_stock_form_state'][$id] ?? [];
        unset($_SESSION['equipment_stock_form_state'][$id]);

        render_page('equipment/show.php', [
            'title' => $item['name'],
            'pageHeading' => 'Détail équipement',
            'currentUser' => $currentUser,
            'equipment' => $item,
            'stockForms' => $stockForms,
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
        $input = ['quantity' => \is_scalar($rawQuantity) ? (string) $rawQuantity : '', 'condition' => $condition];
        if ($quantity === false || $quantity < 1 || $quantity > 1000 ||
            !\in_array($condition, ['NEUF', 'BON'], true)) {
            $errors = [];
            if ($quantity === false || $quantity < 1 || $quantity > 1000) {
                $errors['quantity'] = 'Saisissez un entier entre 1 et 1000.';
            }
            if (!\in_array($condition, ['NEUF', 'BON'], true)) {
                $errors['condition'] = 'Choisissez un état valide.';
            }
            $this->failStockForm($id, 'units', $input, $errors);
            return;
        }

        $created = (new EquipmentUnitModel($this->db))->createMany($id, $quantity, $condition);
        if ($created !== $quantity) {
            $this->failStockForm($id, 'units', $input, [
                'form' => 'Les exemplaires n’ont pas pu être ajoutés au stock.',
            ]);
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
        $input = ['target_quantity' => \is_scalar($rawTarget) ? (string) $rawTarget : '', 'condition' => $condition];
        if ($target === false || $target < 0 || $target > 10000 ||
            !\in_array($condition, ['NEUF', 'BON'], true)) {
            $errors = [];
            if ($target === false || $target < 0 || $target > 10000) {
                $errors['target_quantity'] = 'Saisissez un entier entre 0 et 10000.';
            }
            if (!\in_array($condition, ['NEUF', 'BON'], true)) {
                $errors['condition'] = 'Choisissez un état valide.';
            }
            $this->failStockForm($id, 'stock', $input, $errors);
            return;
        }

        $unitModel = new EquipmentUnitModel($this->db);
        $counts = $unitModel->countByStatus($id);
        $borrowed = (int) ($counts['EMPRUNTE'] ?? 0);
        if ($target < $borrowed) {
            $this->failStockForm($id, 'stock', $input, [
                'target_quantity' => 'Le total ne peut pas être inférieur aux exemplaires actuellement empruntés.',
            ]);
            return;
        }
        if (!$unitModel->reconcileStock($id, $target, $condition)) {
            $this->failStockForm($id, 'stock', $input, [
                'form' => 'Le stock n’a pas été modifié : la réduction dépasse les exemplaires disponibles pouvant être retirés.',
            ]);
            return;
        }

        $_SESSION['flash_success'] = 'Le stock a été ajusté au total cible de ' . $target . ' exemplaire(s).';
        $this->app->redirect('/equipments/' . $id);
    }

    private function failStockForm(int $id, string $form, array $input, array $errors): void
    {
        $_SESSION['equipment_stock_form_state'][$id][$form] = [
            'data' => $input,
            'errors' => $errors,
        ];
        if (isset($errors['form'])) {
            $_SESSION['flash_error'] = $errors['form'];
        } else {
            unset($_SESSION['flash_error']);
        }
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
        $formState = $this->consumeFormState('equipment:create');

        render_page('equipment/create.php', [
            'title' => 'Ajouter un équipement',
            'pageHeading' => 'Nouvel équipement',
            'categories' => $categories,
            'oldInput' => $formState['data'],
            'errors' => $formState['errors'],
        ]);
    }

    public function store(): void
    {
        $input = $this->equipmentFormInput();
        $errors = $this->validateEquipmentInput($input);
        if ($errors !== []) {
            $this->failEquipmentForm('equipment:create', '/equipments/create', $input, $errors);
            return;
        }

        $createdId = (new EquipmentModel($this->db))->create(
            $input['name'],
            $input['purchase_date'] !== '' ? $input['purchase_date'] : null,
            $input['purchase_price'] !== '' ? (float) $input['purchase_price'] : null,
            $input['id_category'] !== '' ? (int) $input['id_category'] : null
        );
        if ($createdId === false) {
            $this->failEquipmentForm('equipment:create', '/equipments/create', $input, [
                'form' => 'L’équipement n’a pas pu être enregistré. Vérifiez la catégorie et réessayez.',
            ]);
            return;
        }

        $_SESSION['flash_success'] = 'L’équipement a été créé.';
        $this->app->redirect('/equipments');
    }

    public function editForm(int $id): void
    {
        $equipment = (new EquipmentModel($this->db))->getById($id, true);
        if (!$equipment) {
            $this->app->halt(404, 'Équipement introuvable');
            return;
        }

        $formState = $this->consumeFormState('equipment:edit:' . $id);
        render_page('equipment/edit.php', [
            'title' => 'Modifier un équipement',
            'pageHeading' => 'Modifier un équipement',
            'currentUser' => current_user(),
            'equipment' => $equipment,
            'categories' => (new CategoryModel($this->db))->getAll(),
            'oldInput' => $formState['data'],
            'errors' => $formState['errors'],
        ]);
    }

    public function update(int $id): void
    {
        $input = $this->equipmentFormInput();
        $errors = $this->validateEquipmentInput($input);
        if ($errors !== []) {
            $this->failEquipmentForm('equipment:edit:' . $id, '/equipments/' . $id . '/edit', $input, $errors);
            return;
        }

        $updated = (new EquipmentModel($this->db))->update(
            $id,
            $input['name'],
            $input['purchase_date'] !== '' ? $input['purchase_date'] : null,
            $input['purchase_price'] !== '' ? (float) $input['purchase_price'] : null,
            $input['id_category'] !== '' ? (int) $input['id_category'] : null
        );
        if (!$updated) {
            $this->failEquipmentForm('equipment:edit:' . $id, '/equipments/' . $id . '/edit', $input, [
                'form' => 'L’équipement n’a pas pu être mis à jour. Vérifiez la catégorie et réessayez.',
            ]);
            return;
        }

        $_SESSION['flash_success'] = 'L’équipement a été mis à jour.';
        $this->app->redirect('/equipments/' . $id);
    }

    private function equipmentFormInput(): array
    {
        return [
            'name' => \is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '',
            'id_category' => \is_string($_POST['id_category'] ?? null) ? trim($_POST['id_category']) : '',
            'purchase_date' => \is_string($_POST['purchase_date'] ?? null) ? trim($_POST['purchase_date']) : '',
            'purchase_price' => \is_string($_POST['purchase_price'] ?? null) ? trim($_POST['purchase_price']) : '',
        ];
    }

    private function validateEquipmentInput(array $input): array
    {
        $errors = [];
        if ($input['name'] === '') {
            $errors['name'] = 'Le nom de l’équipement est obligatoire.';
        } elseif (strlen($input['name']) > 200) {
            $errors['name'] = 'Le nom ne peut pas dépasser 200 caractères.';
        }

        if ($input['id_category'] !== '') {
            $categoryId = filter_var($input['id_category'], FILTER_VALIDATE_INT);
            if ($categoryId === false || $categoryId < 1 ||
                (new CategoryModel($this->db))->getById($categoryId) === null) {
                $errors['id_category'] = 'Choisissez une catégorie existante.';
            }
        }

        if ($input['purchase_date'] !== '') {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $input['purchase_date']);
            if ($date === false || $date->format('Y-m-d') !== $input['purchase_date']) {
                $errors['purchase_date'] = 'Saisissez une date d’achat valide.';
            }
        }

        if ($input['purchase_price'] !== '' &&
            (!is_numeric($input['purchase_price']) || (float) $input['purchase_price'] < 0)) {
            $errors['purchase_price'] = 'Le prix doit être un nombre positif ou nul.';
        }
        return $errors;
    }

    private function failEquipmentForm(string $key, string $url, array $input, array $errors): void
    {
        $_SESSION['equipment_form_state'][$key] = ['data' => $input, 'errors' => $errors];
        $_SESSION['flash_error'] = $errors['form'] ?? 'Vérifiez les champs signalés.';
        $this->app->redirect($url);
    }

    private function consumeFormState(string $key): array
    {
        $state = $_SESSION['equipment_form_state'][$key] ?? ['data' => [], 'errors' => []];
        unset($_SESSION['equipment_form_state'][$key]);
        return $state;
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
