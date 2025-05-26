<?php

    require_once (__DIR__ . '/../database/db.php');
    require_once (__DIR__ . '/../model/authenticationClass.php');
    require_once (__DIR__ . '/../model/serviceImageClass.php');
    require_once (__DIR__ . '/../model/tagsClass.php');
    require_once (__DIR__ . '/../model/serviceClass.php');

    $db = Database::getInstance();

    $auth = Authentication::getInstance();
    $service = new Service($db);
    $tags = new Tags($db);
    $user_id = $auth->getUser();
    $serviceImages = new ServiceImage($db);

    if($_SERVER['REQUEST_METHOD'] === 'POST' && isset(($_POST['order_id'])) && isset($_POST['rating'])) {
        $order_id=$_POST['order_id'];
        $rating = $_POST['rating'];
        $reviewText = trim($_POST['reviewText']);
        $service->addReview($order_id, $rating, $reviewText);
        header("Location: /pages/orderDetails.php?id=$order_id");
        exit;
    }
    if(isset($_GET['id'])){
        $order_id =(int)$_GET['id'];
        $orderInfo = $service->getOrderServicebyId($order_id);   
    }
   
    $service_id = $orderInfo['service'];

    $serviceInfo = $service->getServiceDetails($service_id);

    $imagesService = $serviceImages->getServiceImages($service_id);

    if (empty($imagesService)) {
        $imagesService[] = '../images/default_service.jpg';
    }

    $tagsService = $tags->getTagsService($service_id);


?>