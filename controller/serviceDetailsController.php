<?php

declare(strict_types=1);

require_once __DIR__ . '/../model/authenticationClass.php';
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../model/serviceImageClass.php';
require_once __DIR__ . '/../model/serviceClass.php';
require_once __DIR__ . '/../model/tagsClass.php';
require_once __DIR__ . '/../model/categoryClass.php';
require_once __DIR__ . '/../model/userRepositoryClass.php';

$pd     = Database::getInstance();
$auth   = Authentication::getInstance();
$userId = $auth->getUser();

// ─── AJAX DELETE ─────────────────────────────────────────────
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'delete'
) {
    header('Content-Type: application/json; charset=UTF-8');

    if (!$userId) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
        exit;
    }

    if (empty($_POST['imageId']) || !is_numeric($_POST['imageId'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid imageId']);
        exit;
    }

    $imageId = (int) $_POST['imageId'];
    $si      = new ServiceImage($pd);

    if ($si->deleteServiceImage($imageId)) {
        echo json_encode(['status' => 'success']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'DB delete failed']);
    }
    exit;
}

// ─── PAGE LOAD ────────────────────────────────────────────────

// fetch logged-in user
$user = null;
if ($userId !== null) {
    $ur   = new UserRepository($pd);
    $user = $ur->getUserbyId((int) $userId);
}

// validate service id
if (empty($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: /pages/homepage.php');
    exit;
}
$serviceId = (int) $_GET['id'];

// load service
$svc         = new Service($pd);
$serviceInfo = $svc->getServiceDetailsWithCategoryId($serviceId);
if (!$serviceInfo) {
    header('Location: /pages/homepage.php');
    exit;
}

// *** FIX: Ensure category name is properly set ***
$catModel = new Category($pd);
if (!empty($serviceInfo['category_id'])) {
    $categoryName = $catModel->getCategoryNameById((int)$serviceInfo['category_id']);
    // Add the category name to serviceInfo if it's not already there
    if (!isset($serviceInfo['category_name']) && $categoryName) {
        $serviceInfo['category_name'] = $categoryName;
    }
    // Also ensure 'category' field exists for breadcrumb links
    if (!isset($serviceInfo['category'])) {
        $serviceInfo['category'] = $serviceInfo['category_id'];
    }
}

// load images (or default)
$si            = new ServiceImage($pd);
$imagesService = $si->getServiceImages($serviceId);
if (empty($imagesService)) {
    $imagesService = [
        ['id' => 0, 'image' => '../images/default_service.jpg']
    ];
}
// load tags
$tg           = new Tags($pd);
$tagsService  = $tg->getTagsService($serviceId) ?: [];

// related services - use category name if available, otherwise use category_id
$categoryForRecommendations = $serviceInfo['category_name'] ?? $serviceInfo['category_id'] ?? null;
$relatedServices = [];
if ($categoryForRecommendations) {
    $relatedServices = $svc->recommendServices($serviceId, $categoryForRecommendations) ?: [];
}

// owner?
$isOwner = ($userId !== null && $userId == $serviceInfo['seller_id']);

// now return control to pages/service.php
return;
