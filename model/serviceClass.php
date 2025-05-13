<?php

    require_once(__DIR__ . '/../database/db.php');

    class Service {
        private PDO $database;

        public function __construct(PDO $db){
            $this->database = $db;
        }


        public function storeService(int $sellerId, string $title, string $description, float $price, int $categoryId, int $deliverTime){
            $stmt = $this->database->prepare(
                "
                INSERT INTO Service (seller, title, description, price, category, deliverTime) VALUES 
                (:seller, :title, :description, :price, :category, :deliverTime)
                "
            );
            $stmt->execute([$sellerId,$title,$description,$price,$categoryId,$deliverTime]);
        }

        public function getServicebyCategory(int $categoryID){
            $st = $this->database->prepare('SELECT * FROM Service WHERE category = :categoryId');
            $st->execute();
            return $st->fetchAll();
        }
    }

?>