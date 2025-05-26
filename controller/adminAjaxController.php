<?php
require_once(__DIR__ . "/../database/db.php");
require_once(__DIR__ . '/../model/authenticationClass.php');
require_once(__DIR__ . '/../model/userRepositoryClass.php');
require_once(__DIR__ . '/../model/serviceClass.php');

$db = Database::getInstance();

$userR = new UserRepository($db);
$service = new Service($db);

// Get active tab
$activeTab = $_GET['tab'] ?? 'users';

// Get data based on active tab
$users = [];
$services = [];
$reviews = [];
$categories = [];
$tags = [];

switch ($activeTab) {
    case 'users':
        $users = $userR->getAllUsers();
        break;
    case 'services':
        $services = $service->getAllServicesForAdmin();
        break;
    case 'reviews':
        $reviews = $service->getAllReviews();
        break;
    case 'categories':
        $categories = getAllCategories($db);
        $tags = getAllTags($db);
        break;
}

// Handle AJAX requests
if (isset($_POST['action'])) {
    header('Content-Type: application/json');

    try {
        switch ($_POST['action']) {
            case 'delete_user':
                if (isset($_POST['userId'])) {
                    $success = $userR->deleteUser($_POST['userId']);
                    echo json_encode(['success' => $success]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'User ID not provided']);
                }
                break;

            case 'promote_user':
                if (isset($_POST['userId'])) {
                    $success = $userR->elevateUsertoAdmin($_POST['userId']);
                    echo json_encode(['success' => $success]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'User ID not provided']);
                }
                break;

            case 'delete_service':
                if (isset($_POST['serviceId'])) {
                    $success = $service->deleteService($_POST['serviceId']);
                    echo json_encode(['success' => $success]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Service ID not provided']);
                }
                break;

            case 'delete_review':
                if (isset($_POST['reviewId'])) {
                    $success = $service->deleteReview($_POST['reviewId']);
                    echo json_encode(['success' => $success]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Review ID not provided']);
                }
                break;

            case 'add_category':
                if (isset($_POST['categoryName']) && !empty(trim($_POST['categoryName']))) {
                    $categoryName = trim($_POST['categoryName']);
                    $success = addCategory($db, $categoryName);
                    if ($success) {
                        $categories = getAllCategories($db);
                        echo json_encode([
                            'success' => true,
                            'categories' => $categories,
                            'message' => 'Category added successfully'
                        ]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to add category']);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => 'Category name is required']);
                }
                break;

            case 'delete_category':
                if (isset($_POST['categoryId'])) {
                    $success = deleteCategory($db, $_POST['categoryId']);
                    echo json_encode(['success' => $success]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Category ID not provided']);
                }
                break;

            case 'add_tag':
                if (
                    isset($_POST['tagName']) && isset($_POST['categoryId']) &&
                    !empty(trim($_POST['tagName'])) && !empty($_POST['categoryId'])
                ) {
                    $tagName = trim($_POST['tagName']);
                    $categoryId = $_POST['categoryId'];
                    $success = addTag($db, $tagName, $categoryId);
                    if ($success) {
                        $tags = getAllTags($db);
                        echo json_encode([
                            'success' => true,
                            'tags' => $tags,
                            'message' => 'Tag added successfully'
                        ]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to add tag']);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => 'Tag name and category are required']);
                }
                break;

            case 'delete_tag':
                if (isset($_POST['tagId'])) {
                    $success = deleteTag($db, $_POST['tagId']);
                    echo json_encode(['success' => $success]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Tag ID not provided']);
                }
                break;

            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
                break;
        }
    } catch (PDOException $e) {
        // Log the error for debugging
        error_log("Admin Controller Error: " . $e->getMessage());

        // Return user-friendly error message
        $errorMessage = $e->getMessage();
        if (strpos($errorMessage, 'UNIQUE constraint failed') !== false) {
            if (strpos($errorMessage, 'Categories') !== false) {
                $errorMessage = 'Category already exists';
            } elseif (strpos($errorMessage, 'Tags') !== false) {
                $errorMessage = 'Tag already exists in this category';
            }
        } elseif (strpos($errorMessage, 'Cannot delete category') !== false) {
            $errorMessage = 'Cannot delete category with associated tags or services';
        } elseif (strpos($errorMessage, 'Cannot delete tag') !== false) {
            $errorMessage = 'Cannot delete tag that is used by services';
        }

        echo json_encode(['success' => false, 'message' => $errorMessage]);
    } catch (Exception $e) {
        error_log("Admin Controller General Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An unexpected error occurred']);
    }
    exit;
}

// Category and Tag functions
function getAllCategories($db)
{
    try {
        $stmt = $db->prepare("SELECT * FROM Categories ORDER BY name");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting categories: " . $e->getMessage());
        return [];
    }
}

function getAllTags($db)
{
    try {
        $stmt = $db->prepare("
            SELECT t.*, c.name as category_name 
            FROM Tags t 
            LEFT JOIN Categories c ON t.category = c.id 
            ORDER BY c.name, t.name
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting tags: " . $e->getMessage());
        return [];
    }
}

function addCategory($db, $name)
{
    try {
        $stmt = $db->prepare("INSERT INTO Categories (name) VALUES (?)");
        return $stmt->execute([$name]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000 || strpos($e->getMessage(), 'UNIQUE constraint failed') !== false) {
            throw new PDOException("Category already exists");
        }
        throw $e;
    }
}

function deleteCategory($db, $categoryId)
{
    try {
        // First check if category has associated tags or services
        $stmt = $db->prepare("SELECT COUNT(*) FROM Tags WHERE category = ?");
        $stmt->execute([$categoryId]);
        $tagCount = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COUNT(*) FROM Service WHERE category = ?");
        $stmt->execute([$categoryId]);
        $serviceCount = $stmt->fetchColumn();

        if ($tagCount > 0 || $serviceCount > 0) {
            throw new PDOException("Cannot delete category with associated tags or services");
        }

        $stmt = $db->prepare("DELETE FROM Categories WHERE id = ?");
        return $stmt->execute([$categoryId]);
    } catch (PDOException $e) {
        throw $e;
    }
}

function addTag($db, $name, $categoryId)
{
    try {
        // First check if category exists
        $stmt = $db->prepare("SELECT COUNT(*) FROM Categories WHERE id = ?");
        $stmt->execute([$categoryId]);
        if ($stmt->fetchColumn() == 0) {
            throw new PDOException("Selected category does not exist");
        }

        // Check if tag already exists in this category
        $stmt = $db->prepare("SELECT COUNT(*) FROM Tags WHERE name = ? AND category = ?");
        $stmt->execute([$name, $categoryId]);
        if ($stmt->fetchColumn() > 0) {
            throw new PDOException("Tag already exists in this category");
        }

        $stmt = $db->prepare("INSERT INTO Tags (name, category) VALUES (?, ?)");
        return $stmt->execute([$name, $categoryId]);
    } catch (PDOException $e) {
        throw $e;
    }
}

function deleteTag($db, $tagId)
{
    try {
        // First check if tag is used by any services
        $stmt = $db->prepare("SELECT COUNT(*) FROM ServiceTags WHERE tag = ?");
        $stmt->execute([$tagId]);
        $serviceCount = $stmt->fetchColumn();

        if ($serviceCount > 0) {
            throw new PDOException("Cannot delete tag that is used by services");
        }

        $stmt = $db->prepare("DELETE FROM Tags WHERE id = ?");
        return $stmt->execute([$tagId]);
    } catch (PDOException $e) {
        throw $e;
    }
}
