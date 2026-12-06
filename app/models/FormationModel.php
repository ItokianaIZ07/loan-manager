<?php

namespace app\models;

use Flight;
use PDO;

class FormationModel {
    private $db;
    private $table = "formations";

    public function __construct($db){
        $this->db = $db;
    }

    public function getAll(){
        $stmt = $this->db->query("SELECT * FROM $this->table");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function save($titre, $description, $niveau){
        $query = "INSERT INTO formations (titre, description, niveau) VALUES(?, ?, ?)";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$titre, $description, $niveau]);
    }
}