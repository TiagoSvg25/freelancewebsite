<?php

    require_once(__DIR__ . '/../database/db.php');

    class Service {
        private PDO $database;

        public function __construct(PDO $db){
            $this->database = $db;
        }


        public function storeService(int $sellerId, string $title, string $description, float $price, int $categoryId, int $deliverTime){
            $stmt = $this->database->prepare("
                    INSERT INTO Service (seller, title, description, price, category, deliverTime)
                    VALUES (:seller, :title, :description, :price, :category, :deliverTime)
                ");
            $stmt->execute([
                'seller'      => $sellerId,
                'title'       => $title,
                'description' => $description,
                'price'       => $price,
                'category'    => $categoryId,
                'deliverTime' => $deliverTime,
            ]);
            $serviceId = $this->database->lastInsertId();
            return $serviceId;
        }

        public function getServicebyCategory(int $categoryID){
            $st = $this->database->prepare('SELECT * FROM Service WHERE category = :categoryId');
            $st->execute();
            return $st->fetchAll();
        }


        public function uploadImage($userId,$targetFile){
            $imageStmt = $this->database->prepare("UPDATE User SET profileImage = :image WHERE id = :id");
            $imageStmt->execute([
                'image' => $targetFile,
                'id' => $userId
            ]);
        }

        public function getServicesbySeller(int $userId){
            // Fetch user's orders as a client
             $servicesStmt = $this->database->prepare("
                SELECT s.*, AVG(o.rating) as average_rating, COUNT(o.id) as order_count
                FROM Service s
                LEFT JOIN ServiceOrder o ON s.id = o.service
                WHERE s.seller = :seller_id
                GROUP BY s.id
            ");
            $servicesStmt->execute(['seller_id' => $userId]);
            $services = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);
            return $services;
        }
        
        public function getOrdersClient(int $userId){
            $ordersStmt = $this->database->prepare("
                SELECT o.*, s.title as service_title, u.name as seller_name 
                FROM ServiceOrder o
                JOIN Service s ON o.service = s.id
                JOIN User u ON s.seller = u.id
                WHERE o.buyer = :buyer_id
                ORDER BY o.id DESC
            ");
            $ordersStmt->execute(['buyer_id' => $userId]);
            $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);
            return $orders;
        }
        public function getOrdersSeller(int $userId){
            $sellerOrdersStmt = $this->database->prepare("
                SELECT o.*, s.title as service_title, u.name as buyer_name
                FROM ServiceOrder o
                JOIN Service s ON o.service = s.id
                JOIN User u ON o.buyer = u.id
                WHERE s.seller = :seller_id
                ORDER BY o.id DESC
            ");
            $sellerOrdersStmt->execute(['seller_id' => $userId]);
            $sellerOrders = $sellerOrdersStmt->fetchAll(PDO::FETCH_ASSOC);
            return $sellerOrders;
        }
    }

?>