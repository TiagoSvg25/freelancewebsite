<?php 
    require_once(__DIR__ . '/../model/authenticationClass.php');
    require_once(__DIR__ . '/../model/categoryClass.php');
    require_once(__DIR__ . '/../database/db.php');
    require_once(__DIR__ . '/../model/serviceClass.php');

    $db = Database::getInstance();
    $category = new Category($db);
    $service = new Service($db);
    $auth = Authentication::getInstance()->getUser();

    if ($_SERVER['REQUEST_METHOD'] == 'POST'){

        $price = $_POST['price'];
        $date = $_POST['date'];
        $title = $_POST['title'];
        $description = $_POST['description'];
        $categories = $_POST['category'];

        $currentdate = time();

        $time = strtotime($date);

        $deliverTime = floor(($time - $currentdate) / 86400);

        $stmt = $db->query("SELECT * FROM Categories");

        $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Exibir as categorias
        echo "<h3>Categorias no banco de dados:</h3>";
        if ($categorias) {
            foreach ($categorias as $categoria) {
                echo "ID: " . htmlspecialchars($categoria['id']) . " - Nome: " . htmlspecialchars($categoria['name']) . "<br>";
            }
        } else {
            echo "Nenhuma categoria encontrada.";
        }


        echo "<h3>Dados Recebidos:</h3>";
        echo "Título: " . htmlspecialchars($title) . "<br>";
        echo "Descrição: " . htmlspecialchars($description) . "<br>";
        echo "Preço: " . htmlspecialchars($price) . "<br>";
        echo "Data de Entrega: " . htmlspecialchars($deliverTime) . " dias <br>";
        echo "Categoria: " . htmlspecialchars($categories) . "<br>";

        $idcategory = $category->getCategoryIdbyName($categories);

        if ($idcategory !== NULL){
            $service->storeService($auth,$title,$description,$price, $idcategory,$deliverTime);
        }
    }

?>