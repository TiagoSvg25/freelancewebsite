<?php

declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once(__DIR__ . '/../database/db.php');
require_once(__DIR__ . '/../model/userClass.php');
require_once(__DIR__ . '/../model/userRepositoryClass.php');
require_once(__DIR__ . '/../model/categoryClass.php');
require_once(__DIR__ . '/../model/authenticationClass.php');
require_once(__DIR__ . '/../model/serviceClass.php');

$auth = Authentication::getInstance();
$user_id = $auth->getUser();
$database = Database::getInstance();

$category = new Category($database);
$service = new Service($database);
$userRepository = new UserRepository($database);

$user = $userRepository->getUserbyId((int)$user_id);
$logged = $user !== null;
$status = $logged ? $user->getUserStatus() : null;

$categoryid = isset($_GET['category']) ? (int) $_GET['category'] : null;
$search = isset($_GET['search']) ? trim($_GET['search']) : null;

$serviceList = [];
$categoryName = "";

if ($categoryid !== null) {
    $categoryName = $category->getCategoryNamebyId($categoryid);
    $serviceList = $service->getServicesbyCategory($categoryid);
} elseif (!empty($search)) {
    $serviceList = $service->getServicesBySearch($search);
} else {
    echo "Filtro de pesquisa inválido. Fornece uma categoria ou termo de pesquisa.";
    exit;
}
