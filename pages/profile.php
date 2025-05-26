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

// Get current user ID (from your existing auth system)
$userId = $_SESSION['user_id']; // This should be the logged-in user's ID from userController.php

// Check if viewing someone else's profile
$viewedUserId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$isOwnProfile = true;
$viewedUser = $user ?? null; // Default to logged-in user
$viewedUserStatus = $status;
$viewedUserServices = $services ?? [];

// Get database connection
$pdo = Database::getInstance();

if ($viewedUserId && $viewedUserId !== $userId) {
    // Viewing someone else's profile
    $isOwnProfile = false;

    try {
        // Fetch the viewed user's information using your existing UserRepository
        $user_repository = new UserRepository($pdo);
        $viewedUser = $user_repository->getUserbyId($viewedUserId);

        if (!$viewedUser) {
            // User not found, redirect to home or show error
            header('Location: index.php');
            exit;
        }

        $viewedUserStatus = $viewedUser->getUserStatus();

        // Get the viewed user's services if they are a seller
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
        // Handle error - optionally log the error
        error_log("Error fetching user profile: " . $e->getMessage());
        header('Location: index.php');
        exit;
    }
} else {
    // For own profile, ensure we have the database connection for services
    if ($viewedUserStatus === 'seller' && empty($viewedUserServices)) {
        // Fetch own services if not already loaded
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

// Show edit form only for own profile
if ($isOwnProfile) {
    drawEditForm($viewedUser, $isOwnProfile);
}

// Show services for both own profile and public profiles
drawServiceCard($viewedUserStatus, $viewedUserServices, $pdo, $isOwnProfile, $viewedUserId);

// Only show orders for own profile
if ($isOwnProfile) {
    drawOrderStatus($viewedUserStatus, $sellerOrders ?? [], $orders ?? [], $isOwnProfile);
}

drawFooter();

?>