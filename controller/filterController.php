<?php
    declare(strict_types=1);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);

    require_once(__DIR__ . '/../database/db.php');
    require_once (__DIR__ . '/../model/userClass.php');
    require_once (__DIR__ . '/../model/userRepositoryClass.php');
    require_once(__DIR__ . '/../model/categoryClass.php');
    require_once(__DIR__ . '/../model/authenticationClass.php');
    require_once (__DIR__ . '/../model/serviceClass.php');

    $auth = Authentication::getInstance();
    $user_id = $auth->getUser();
    $database = Database::getInstance();
    $category = new Category($database);
    $service = new Service($database);
    $userRepository = new UserRepository($database);
    

    if ($user_id === null) {
        $user = null;
        $status = null;
        $logged = false;
    } else {
        $user = $userRepository->getUserbyId($user_id);
        $status = $user->getUserStatus();
        $logged = true;
    }

    
    $categoryid = (int) $_GET['category'] ?? null;


    if ($categoryid === null) {
        echo "Categoria não definida ou inválida.";
        exit;
    }
    
    $categoryName = $category->getCategoryNamebyId($categoryid);


    $serviceList = $service->getServicesbyCategory($categoryid);
?>