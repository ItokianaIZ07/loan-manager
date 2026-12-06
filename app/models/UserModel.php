<?php

namespace app\models;

use Flight;
use PDO;

class UserModel{
    private $db;
    
    public function __construct($db){
        $this->db = $db;
    }

    public function save(String $userName, $email, $password){
        $stmt = $this->db->prepare("INSERT INTO User(username,email,password) VALUES (?,?,?)");
        try{
            if(!$this->ifExist($userName,$email,$password)){
                $stmt->execute([$userName,$email,password_hash($password, PASSWORD_DEFAULT)]);
            }
            return "ok";
        }catch(Exception $e){
            return "error";
        }
    }

    public function getAll(){
        $stmt = $this->db->query("SELECT * FROM User");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($userName){
        $stmt = $this->db->query("SELECT id FROM User WHERE username = '$userName'");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function ifExist($email,$password){
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM User WHERE email='$email' AND password='$password_hash'");
        // $stmt->execute([$username]);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC)[0]["count"];
        return $result > 0 ? true: false;
    }
}