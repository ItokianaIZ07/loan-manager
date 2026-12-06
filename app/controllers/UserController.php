<?php

namespace app\controllers;

use app\models\UserModel;
use flight\Engine;
use Flight;

class UserController{
    public static function addUser(String $username, $email,$password){
        $UserModel = new UserModel(Flight::db());

        return $username != "" ? $UserModel->save($username, $email,$password): "error";
    }

    public static function getIdOf($username){
        $UserModel = new UserModel(Flight::db());

        return $UserModel->getById($username);
    }

    public static function getUsers(){
        $UserModel = new UserModel(Flight::db());
        return $UserModel->getAll();
    }
}
