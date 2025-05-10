<?php 
    declare(strict_types=1);    
    require_once "database/db.php"; 

    class Service {
        public int $id;
        public int $seller;
        public string $title;
        public string $description;
        public int $price;
        public string $category;
        public string $delivery_time;
    
        public function __construct(
            int $id,
            int $seller,
            string $title,
            string $description,
            int $price,
            string $category,
            string $delivery_time
        ) {
            $this->id = $id;
            $this->seller = $seller;
            $this->title = $title;
            $this->description = $description;
            $this->price = $price;
            $this->category = $category;
            $this->delivery_time = $delivery_time;
        }
    
        public function createService() {
            $database = Database::getInstance();
            $st = $database->prepare('INSERT INTO SERVICE (id, seller, title, descript, price, category, deliverTime) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $st->execute([
                $this->id,
                $this->seller,
                $this->title,
                $this->description,
                $this->price,
                $this->category,
                $this->delivery_time
            ]);
        }
    }
    
?>
