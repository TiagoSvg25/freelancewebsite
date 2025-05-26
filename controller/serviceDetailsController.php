<?php

    require_once (__DIR__ . '/../model/authenticationClass.php');
    require_once (__DIR__ . '/../database/db.php');
    require_once (__DIR__ . '/../model/serviceImageClass.php');
    require_once (__DIR__ . '/../model/serviceClass.php');
    require_once (__DIR__ . '/../model/tagsClass.php');
    require_once (__DIR__ . '/../model/userRepositoryClass.php');

    $pd = Database::getInstance();
    $auth = Authentication::getInstance();
    $userId = $auth->getUser();
    $service = new Service($pd);
    $serviceImages = new ServiceImage($pd);
    $tags = new Tags($pd);
    $userRep = new UserRepository($pd);
    $user = $userRep->getUserbyId($userId);

    // Check if service ID is provided
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        header("Location: /pages/homepage.php");
        exit;
    }  
    $serviceId = (int)$_GET['id'];
    $serviceInfo = $service->getServiceDetails($serviceId);

    if (!$serviceInfo) {
        header("Location: /pages/homepage.php");
        exit;
    }

    $imagesService = $serviceImages->getServiceImages($serviceId);

    if (empty($imagesService)) {
        $imagesService[] = '../images/default_service.jpg';
    }

    $tagsService = $tags-> getTagsService($serviceId);
    $relatedServices = $service->recommendServices($serviceId,$serviceInfo['category']);

    $isOwner = ($userId && $userId == $serviceInfo['seller_id']);
?>