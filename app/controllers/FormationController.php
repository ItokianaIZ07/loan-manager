<?php

namespace app\controllers;

use app\models\FormationModel;
use Flight;

class FormationController{
    public static function findAll(){
        $model = new FormationModel(Flight::db());

        $data  = $model->getAll();

        Flight::json($data, 200);
    }

    public static function save($data){
        $decodedData = json_decode($data, true);

        if ($decodedData["titre"] == "" || $decodedData["titre"] == null) {
            Flight::json("Bad request: Empty value submitted", 400);
            return;
        }

        $model = new FormationModel(Flight::db());
        $model->save($decodedData["titre"], $decodedData["description"], $decodedData["niveau"]);
        Flight::json($data, 201);
    }
}