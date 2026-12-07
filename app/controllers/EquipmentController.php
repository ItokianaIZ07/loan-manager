<?php
declare(strict_types=1);
namespace App\Controllers;

use flight\Engine;
use PDO;

class EquipmentController
{
    private Engine $app;
    private PDO $db;

    public function __construct($app, $db){
        $this->db = $db;
        $this->app = $app;
    }

    private function sample(): array
    {
        return [
            ['id'=>1, 'name'=>'Ordinateur portable HP ProBook', 'category_name'=>'Informatique', 'available_quantity'=>8, 'total_quantity'=>12, 'description'=>'Ordinateur portable destiné aux travaux pratiques et aux présentations.', 'icon'=>'💻'],
            ['id'=>2, 'name'=>'Vidéoprojecteur Epson', 'category_name'=>'Audiovisuel', 'available_quantity'=>4, 'total_quantity'=>6, 'description'=>'Vidéoprojecteur pour les cours, réunions et soutenances.', 'icon'=>'📽️'],
            ['id'=>3, 'name'=>'Appareil photo Canon', 'category_name'=>'Audiovisuel', 'available_quantity'=>2, 'total_quantity'=>3, 'description'=>'Appareil photo numérique pour les activités pédagogiques.', 'icon'=>'📷'],
            ['id'=>4, 'name'=>'Microphone sans fil', 'category_name'=>'Sonorisation', 'available_quantity'=>5, 'total_quantity'=>5, 'description'=>'Microphone pour conférences et événements universitaires.', 'icon'=>'🎙️']
        ];
    }

    public function index(): void
    {   
        render_page('equipment/index.php', [
            'title'=>'Catalogue des équipements', 'pageHeading'=>'Catalogue',
            'currentUser'=>current_user(), 'equipments'=>$this->sample(),
            'search'=>$_GET['search'] ?? ''
        ]);
    }

    public function show(int $id): void
    {
        $item = array_values(array_filter($this->sample(), fn($x) => $x['id'] === $id))[0] ?? null;
        if (!$item) { Flight::halt(404, 'Équipement introuvable'); return; }
        render_page('equipment/show.php', ['title'=>$item['name'], 'pageHeading'=>'Détail équipement', 'currentUser'=>current_user(), 'equipment'=>$item]);
    }

    public function create(): void
    {
        render_page('equipment/create.php', ['title'=>'Ajouter un équipement', 'pageHeading'=>'Nouvel équipement', 'currentUser'=>current_user()]);
    }

    public function store(): void
    {
        // TODO : enregistrer l'équipement puis ses exemplaires dans une transaction PDO.
        Flight::redirect('/admin/equipments/create');
    }

    public function edit(int $id): void
    {
        $item = array_values(array_filter($this->sample(), fn($x) => $x['id'] === $id))[0] ?? null;
        render_page('equipment/edit.php', ['title'=>'Modifier un équipement', 'pageHeading'=>'Modifier', 'currentUser'=>current_user(), 'equipment'=>$item ?? ['id'=>$id,'name'=>'','category_name'=>'','description'=>'']]);
    }

    public function update(int $id): void
    {
        // TODO : mettre à jour l'équipement avec une requête préparée.
        Flight::redirect('/equipments/' . $id);
    }

    public function units(): void
    {
        render_page('equipment/units.php', [
            'title'=>'Inventaire des exemplaires', 'pageHeading'=>'Inventaire', 'currentUser'=>current_user(),
            'units'=>[
                ['code'=>'PC-001','equipment'=>'Ordinateur HP ProBook','condition'=>'BON','status'=>'DISPONIBLE'],
                ['code'=>'PC-002','equipment'=>'Ordinateur HP ProBook','condition'=>'BON','status'=>'EMPRUNTE'],
                ['code'=>'VP-001','equipment'=>'Vidéoprojecteur Epson','condition'=>'NEUF','status'=>'DISPONIBLE'],
                ['code'=>'AP-001','equipment'=>'Appareil photo Canon','condition'=>'ENDOMMAGE','status'=>'MAINTENANCE']
            ]
        ], 'layouts/admin.php');
    }
}
