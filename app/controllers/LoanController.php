<?php
declare(strict_types=1);
namespace App\Controllers;

class LoanController
{
    public function index(): void
    {
        render_page('loans/index.php', ['title'=>'Mes emprunts','pageHeading'=>'Mes emprunts','currentUser'=>current_user(),'loans'=>[
            ['id'=>501,'items'=>'Ordinateur HP ProBook (PC-002)','borrowed'=>'02/12/2026','due'=>'10/12/2026','status'=>'EN_COURS'],
            ['id'=>492,'items'=>'Vidéoprojecteur Epson (VP-003)','borrowed'=>'20/11/2026','due'=>'24/11/2026','status'=>'TERMINE']
        ]]);
    }

    public function show(int $id): void
    {
        render_page('loans/show.php', ['title'=>'Emprunt #'.$id,'pageHeading'=>'Détail de l’emprunt','currentUser'=>current_user(),'loan'=>[
            'id'=>$id,'borrowed'=>'02/12/2026','due'=>'10/12/2026','status'=>'EN_COURS',
            'items'=>[['code'=>'PC-002','name'=>'Ordinateur HP ProBook','condition'=>'BON']]
        ]]);
    }
}
