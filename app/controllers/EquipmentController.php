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

    private function sample(): array
    {
        return [
            ['id' => 1, 'name' => 'Ordinateur portable HP ProBook', 'category_name' => 'Informatique', 'available_quantity' => 8, 'total_quantity' => 12, 'description' => 'Ordinateur portable destiné aux travaux pratiques et aux présentations.', 'icon' => '💻'],
            ['id' => 2, 'name' => 'Vidéoprojecteur Epson', 'category_name' => 'Audiovisuel', 'available_quantity' => 4, 'total_quantity' => 6, 'description' => 'Vidéoprojecteur pour les cours, réunions et soutenances.', 'icon' => '📽️'],
            ['id' => 3, 'name' => 'Appareil photo Canon', 'category_name' => 'Audiovisuel', 'available_quantity' => 2, 'total_quantity' => 3, 'description' => 'Appareil photo numérique pour les activités pédagogiques.', 'icon' => '📷'],
            ['id' => 4, 'name' => 'Microphone sans fil', 'category_name' => 'Sonorisation', 'available_quantity' => 5, 'total_quantity' => 5, 'description' => 'Microphone pour conférences et événements universitaires.', 'icon' => '🎙️']
        ];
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

    public function edit(int $id): void
    {
        $item = array_values(array_filter($this->sample(), fn($x) => $x['id'] === $id))[0] ?? null;
        render_page('equipment/edit.php', ['title' => 'Modifier un équipement', 'pageHeading' => 'Modifier', 'currentUser' => current_user(), 'equipment' => $item ?? ['id' => $id, 'name' => '', 'category_name' => '', 'description' => '']]);
    }

    // public function update(int $id): void
    // {
    //     // TODO : mettre à jour l'équipement avec une requête préparée.
    //     Flight::redirect('/equipments/' . $id);
    // }

    public function units(): void
    {
        render_page('equipment/units.php', [
            'title' => 'Inventaire des exemplaires',
            'pageHeading' => 'Inventaire',
            'currentUser' => current_user(),
            'units' => [
                ['code' => 'PC-001', 'equipment' => 'Ordinateur HP ProBook', 'condition' => 'BON', 'status' => 'DISPONIBLE'],
                ['code' => 'PC-002', 'equipment' => 'Ordinateur HP ProBook', 'condition' => 'BON', 'status' => 'EMPRUNTE'],
                ['code' => 'VP-001', 'equipment' => 'Vidéoprojecteur Epson', 'condition' => 'NEUF', 'status' => 'DISPONIBLE'],
                ['code' => 'AP-001', 'equipment' => 'Appareil photo Canon', 'condition' => 'ENDOMMAGE', 'status' => 'MAINTENANCE']
            ]
        ], 'layouts/admin.php');
    }
}
