<?php

    require_once(__DIR__ . '/../database/db.php');

    class UserRepository {
        private PDO $database;


        public function __construct(PDO $db){
            $this->database = $db;
        }

        public function getUserbyId(int $id){
            $st = $this->database->prepare('SELECT * FROM User WHERE id = :id');
            $st->execute(['id' => $id]);
            $data = $st->fetch(PDO::FETCH_ASSOC);

            return $data ? new User($data) : null;
        }
    }


?>