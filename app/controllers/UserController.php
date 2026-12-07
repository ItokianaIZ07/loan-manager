<?php
declare(strict_types=1);
namespace App\Controllers;

class UserController
{
    public function index(): void
    {
        render_page('users/index.php', ['title'=>'Utilisateurs','pageHeading'=>'Gestion des utilisateurs','currentUser'=>current_user(),'users'=>[
            ['id'=>1,'name'=>'Rakoto Aina','email'=>'aina@universite.mg','role'=>'ETUDIANT','active'=>1],
            ['id'=>2,'name'=>'Rasoanaivo Hery','email'=>'hery@universite.mg','role'=>'RESPONSABLE_MATERIEL','active'=>1],
            ['id'=>3,'name'=>'Andry Miora','email'=>'miora@universite.mg','role'=>'ENSEIGNANT','active'=>1]
        ]], 'layouts/admin.php');
    }

    public function create(): void
    {
        render_page('users/create.php', ['title'=>'Ajouter un utilisateur','pageHeading'=>'Nouvel utilisateur','currentUser'=>current_user()], 'layouts/admin.php');
    }

    public function store(): void
    {
        // TODO : valider et créer le compte avec password_hash().
        Flight::redirect('/admin/users');
    }

    public function show(int $id): void
    {
        render_page('users/show.php', ['title'=>'Profil utilisateur','pageHeading'=>'Profil utilisateur','currentUser'=>current_user(),'user'=>[
            'id'=>$id,'first_name'=>'Rakoto','last_name'=>'Aina','email'=>'aina@universite.mg','role'=>'ETUDIANT','student_number'=>'ETU-2026-001'
        ]], 'layouts/admin.php');
    }
}
