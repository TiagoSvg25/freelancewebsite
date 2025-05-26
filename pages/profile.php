<?php

declare(strict_types=1);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once(__DIR__ . '/../controller/userController.php');
require_once(__DIR__ . '/../templates/common.php');
require_once(__DIR__ . '/../view/serviceView.php');
require_once(__DIR__ . '/../view/profileView.php');
require_once(__DIR__ . '/../controller/profileController.php');

$userId = $_SESSION['user_id'];

$viewedUserId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$isOwnProfile = true;
$viewedUser = $user ?? null;
$viewedUserStatus = $status;
$viewedUserServices = $services ?? [];

$pdo = Database::getInstance();

if ($viewedUserId && $viewedUserId !== $userId) {
    $isOwnProfile = false;

    try {
        $user_repository = new UserRepository($pdo);
        $viewedUser = $user_repository->getUserbyId($viewedUserId);

        if (!$viewedUser) {
            header('Location: index.php');
            exit;
        }

        $viewedUserStatus = $viewedUser->getUserStatus();

        $viewedUserServices = [];
        if ($viewedUserStatus === 'seller') {
            $stmt = $pdo->prepare('
                SELECT s.*, 
                       COALESCE(AVG(so.rating), 0) as average_rating,
                       COUNT(so.id) as order_count
                FROM Service s
                LEFT JOIN ServiceOrder so ON s.id = so.service AND so.orderStatus = "COMPLETED"
                WHERE s.seller = ?
                GROUP BY s.id
                ORDER BY s.id DESC
            ');
            $stmt->execute([$viewedUserId]);
            $viewedUserServices = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        error_log("Error fetching user profile: " . $e->getMessage());
        header('Location: index.php');
        exit;
    }
} else {
    if ($viewedUserStatus === 'seller' && empty($viewedUserServices)) {
        $stmt = $pdo->prepare('
            SELECT s.*, 
                   COALESCE(AVG(so.rating), 0) as average_rating,
                   COUNT(so.id) as order_count
            FROM Service s
            LEFT JOIN ServiceOrder so ON s.id = so.service AND so.orderStatus = "COMPLETED"
            WHERE s.seller = ?
            GROUP BY s.id
            ORDER BY s.id DESC
        ');
        $stmt->execute([$userId]);
        $viewedUserServices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

drawHeader();
drawTopBar($status, $isAdmin);
drawProfileHead($viewedUserStatus, $viewedUser, $isOwnProfile);

if ($isOwnProfile) {
    drawEditForm($viewedUser, $isOwnProfile);
}

drawServiceCard($viewedUserStatus, $viewedUserServices, $pdo, $isOwnProfile, $viewedUserId);

if ($isOwnProfile) {
    drawOrderStatus($viewedUserStatus, $sellerOrders ?? [], $orders ?? [], $isOwnProfile);
}

drawFooter();

?>