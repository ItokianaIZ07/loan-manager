<?php
declare(strict_types=1);
namespace App\Controllers;

class RequestController
{
    private function equipment(): array
    {
        return [
            ['id'=>1,'name'=>'Ordinateur portable HP ProBook','available_quantity'=>8],
            ['id'=>2,'name'=>'Vidéoprojecteur Epson','available_quantity'=>4],
            ['id'=>3,'name'=>'Appareil photo Canon','available_quantity'=>2],
            ['id'=>4,'name'=>'Microphone sans fil','available_quantity'=>5]
        ];
    }

    public function index(): void
    {
        render_page('requests/index.php', ['title'=>'Mes demandes','pageHeading'=>'Mes demandes','currentUser'=>current_user(),'requests'=>[
            ['id'=>1042,'date'=>'04/12/2026','items'=>'2 équipements','return'=>'12/12/2026','status'=>'EN_ATTENTE'],
            ['id'=>1038,'date'=>'01/12/2026','items'=>'1 équipement','return'=>'08/12/2026','status'=>'ACCEPTEE'],
            ['id'=>1029,'date'=>'25/11/2026','items'=>'3 équipements','return'=>'29/11/2026','status'=>'REFUSEE']
        ]]);
    }

    public function create(): void
    {
        render_page('requests/create.php', ['title'=>'Nouvelle demande','pageHeading'=>'Nouvelle demande','currentUser'=>current_user(),'equipments'=>$this->equipment()]);
    }

    public function store(): void
    {
        // TODO : valider les dates/quantités et créer loan_request + loan_request_item dans une transaction.
        Flight::redirect('/requests');
    }

    public function show(int $id): void
    {
        render_page('requests/show.php', ['title'=>'Demande #'.$id,'pageHeading'=>'Détail de la demande','currentUser'=>current_user(),'request'=>[
            'id'=>$id,'reason'=>'Travaux pratiques et préparation de présentation.','status'=>'EN_ATTENTE','requested_at'=>'04/12/2026','borrow_date'=>'08/12/2026','return_date'=>'12/12/2026',
            'items'=>[['name'=>'Ordinateur portable HP ProBook','quantity'=>2],['name'=>'Vidéoprojecteur Epson','quantity'=>1]]
        ]]);
    }

    public function review(): void
    {
        render_page('requests/review.php', ['title'=>'Demandes à traiter','pageHeading'=>'Demandes à traiter','currentUser'=>current_user(),'requests'=>[
            ['id'=>1042,'person'=>'Rakoto Aina','equipment'=>'2 × Ordinateur HP, 1 × Vidéoprojecteur','date'=>'08/12/2026','status'=>'EN_ATTENTE'],
            ['id'=>1041,'person'=>'Rasoanaivo Hery','equipment'=>'1 × Appareil photo Canon','date'=>'09/12/2026','status'=>'EN_ATTENTE']
        ]], 'layouts/admin.php');
    }

    public function decision(int $id): void
    {
        // TODO : vérifier le rôle, enregistrer ACCEPTÉE/REFUSÉE et le motif de refus.
        Flight::redirect('/admin/requests');
    }
}
