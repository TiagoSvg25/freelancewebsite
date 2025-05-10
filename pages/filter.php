<?php
    declare(strict_types=1);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);

    require_once(__DIR__ . '/../view/filterPage.php');

    $categoryName = isset($_GET['category']) ? htmlspecialchars(trim($_GET['category'])) : 'Categoria não encontrada';
    
    drawTitle($categoryName);

?>  