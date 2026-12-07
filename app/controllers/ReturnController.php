<?php
declare(strict_types=1);
namespace App\Controllers;

class ReturnController
{
    public function index(): void
    {
        render_page('returns/index.php', ['title'=>'Historique des retours','pageHeading'=>'Retours','currentUser'=>current_user(),'returns'=>[
            ['id'=>81,'loan'=>492,'date'=>'24/11/2026','received_by'=>'Responsable matériel','items'=>'Vidéoprojecteur Epson'],
            ['id'=>80,'loan'=>488,'date'=>'21/11/2026','received_by'=>'Responsable matériel','items'=>'2 ordinateurs HP']
        ]], 'layouts/admin.php');
    }

    public function create(): void
    {
        render_page('returns/create.php', ['title'=>'Enregistrer un retour','pageHeading'=>'Enregistrer un retour','currentUser'=>current_user(),'loanItems'=>[
            ['id'=>501,'code'=>'PC-002','name'=>'Ordinateur HP ProBook']
        ]], 'layouts/admin.php');
    }

    public function store(): void
    {
        // TODO : enregistrer le retour et mettre à jour l'état/statut de l'exemplaire en transaction.
        Flight::redirect('/admin/returns');
    }
}
