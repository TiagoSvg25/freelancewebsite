<?php

require_once(__DIR__ . '/../database/db.php');
require_once(__DIR__ . '/../model/authenticationClass.php');
require_once(__DIR__ . '/../model/serviceImageClass.php');
require_once(__DIR__ . '/../model/tagsClass.php');
require_once(__DIR__ . '/../model/serviceClass.php');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$db = Database::getInstance();

$auth = Authentication::getInstance();
$service = new Service($db);
$tags = new Tags($db);
$user_id = $auth->getUser();
$serviceImages = new ServiceImage($db);

$order_id = null; 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['rating'])) {
    $order_id_post = (int)$_POST['order_id'];
    $rating = (int)$_POST['rating'];
    $reviewText = isset($_POST['review']) ? trim($_POST['review']) : ''; // Corrected from reviewText to review

    if ($rating < 1 || $rating > 5) {
        $_SESSION['error_message'] = "Invalid rating value.";
        header("Location: /pages/orderDetails.php?id=" . $order_id_post);
        exit;
    }

    $orderForReview = $service->getOrderServicebyId($order_id_post);

    if (!$orderForReview) {
        $_SESSION['error_message'] = "Order not found.";
        header("Location: /pages/my_orders.php"); // Example redirect
        exit;
    }

    if (!isset($orderForReview['buyer']) || $user_id != $orderForReview['buyer']) {
        $_SESSION['error_message'] = "You are not authorized to review this order.";
        header("Location: /pages/orderDetails.php?id=" . $order_id_post);
        exit;
    }

    if ($orderForReview['orderStatus'] !== 'DELIVERED' || !empty($orderForReview['rating'])) {
        $_SESSION['error_message'] = "This order cannot be reviewed at this time or has already been reviewed.";
        header("Location: /pages/orderDetails.php?id=" . $order_id_post);
        exit;
    }

    if ($service->addReview($order_id_post, $rating, $reviewText)) { 
        $_SESSION['success_message'] = "Review submitted successfully!";
    } else {
        $_SESSION['error_message'] = "Failed to submit review. Please try again.";
    }
    header("Location: /pages/orderDetails.php?id=" . $order_id_post);
    exit;
}

if (isset($_GET['id'])) {
    $order_id = (int)$_GET['id'];
    $orderInfo = $service->getOrderServicebyId($order_id);

    if (!$orderInfo) {
        $_SESSION['error_message'] = "Order not found.";
        header("Location: /pages/my_orders.php"); // Example redirect
        exit;
    }
} else {
    $_SESSION['error_message'] = "No order specified.";
    header("Location: /pages/my_orders.php"); // Example redirect
    exit;
}


$service_id = $orderInfo['service'];

$serviceInfo = $service->getServiceDetails($service_id);
if (!$serviceInfo) {
    $_SESSION['error_message'] = "Service details for this order could not be found.";
    header("Location: /pages/orderDetails.php?id=" . $order_id); // Or another appropriate page
    exit;
}


$imagesService = $serviceImages->getServiceImages($service_id);

if (empty($imagesService)) {
    $imagesService[] = ['image' => 'images/default_service.jpg']; // Using array structure like other images
}

$tagsService = $tags->getTagsService($service_id);

