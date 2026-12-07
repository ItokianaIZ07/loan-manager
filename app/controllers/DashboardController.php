<?php
declare(strict_types=1);
namespace App\Controllers;

use flight\Engine;
use PDO;

class DashboardController
{

    private Engine $app;
    private PDO $db;

    public function __construct($app, $db){
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $data = [
            'title' => 'Tableau de bord',
            'pageHeading' => 'Tableau de bord',
            'currentUser' => current_user(),
            'stats' => ['requests' => 5, 'pending' => 2, 'active_loans' => 1, 'late_loans' => 0],
            'requests' => [
                ['id' => 1042, 'requested_at' => '2026-12-04', 'expected_return_date' => '2026-12-12', 'status' => 'EN_ATTENTE'],
                ['id' => 1038, 'requested_at' => '2026-12-01', 'expected_return_date' => '2026-12-08', 'status' => 'ACCEPTEE'],
                ['id' => 1029, 'requested_at' => '2026-11-25', 'expected_return_date' => '2026-11-29', 'status' => 'TERMINEE']
            ]
        ];
        render_page('dashboard/index.php', $data);
    }

    public function admin(): void
    {
        $data = [
            'title' => 'Administration',
            'pageHeading' => 'Vue générale',
            'currentUser' => current_user(),
            'stats' => ['equipment' => 128, 'available' => 96, 'pending' => 12, 'active_loans' => 20],
            'requests' => [
                ['id' => 1042, 'person' => 'Rakoto Aina', 'equipment' => 'Ordinateur portable HP', 'date' => '06/12/2026', 'status' => 'EN_ATTENTE'],
                ['id' => 1041, 'person' => 'Rasoanaivo Hery', 'equipment' => 'Vidéoprojecteur Epson', 'date' => '06/12/2026', 'status' => 'EN_ATTENTE'],
                ['id' => 1039, 'person' => 'Andry Miora', 'equipment' => 'Appareil photo Canon', 'date' => '05/12/2026', 'status' => 'ACCEPTEE']
            ]
        ];
        render_page('dashboard/admin.php', $data, 'layouts/admin.php');
    }
}
