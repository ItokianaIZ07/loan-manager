<?php
declare(strict_types=1);
namespace App\Controllers;

use app\models\EquipmentModel;
use app\models\CategoryModel;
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
        $item = array_values(array_filter($this->sample(), fn($x) => $x['id'] === $id))[0] ?? null;
        if (!$item) {
            Flight::halt(404, 'Équipement introuvable');
            return;
        }
        render_page('equipment/show.php', ['title' => $item['name'], 'pageHeading' => 'Détail équipement', 'currentUser' => current_user(), 'equipment' => $item]);
    }

    public function create(): void
    {
        render_page('equipment/create.php', ['title' => 'Ajouter un équipement', 'pageHeading' => 'Nouvel équipement', 'currentUser' => current_user()]);
    }

    public function store(): void
    {
        // TODO : enregistrer l'équipement puis ses exemplaires dans une transaction PDO.
        Flight::redirect('/admin/equipments/create');
    }

    public function edit(int $id): void
    {
        $item = array_values(array_filter($this->sample(), fn($x) => $x['id'] === $id))[0] ?? null;
        render_page('equipment/edit.php', ['title' => 'Modifier un équipement', 'pageHeading' => 'Modifier', 'currentUser' => current_user(), 'equipment' => $item ?? ['id' => $id, 'name' => '', 'category_name' => '', 'description' => '']]);
    }

    public function update(int $id): void
    {
        // TODO : mettre à jour l'équipement avec une requête préparée.
        Flight::redirect('/equipments/' . $id);
    }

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
