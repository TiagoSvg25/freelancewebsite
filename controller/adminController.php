<?php
    require_once (__DIR__  . '/../model/userRepositoryClass.php');
    require_once (__DIR__ . '/../model/userClass.php');
    require_once (__DIR__ . '/../database/db.php');
    require_once (__DIR__ . '/../model/authenticationClass.php');
    require_once (__DIR__ . '/../model/serviceImageClass.php');
    require_once(__DIR__.'/../model/categoryClass.php');
    require_once(__DIR__.'/../model/tagsClass.php');
    require_once (__DIR__ . '/../model/serviceClass.php');

    $db = Database::getInstance();

    $auth = Authentication::getInstance();
    $user_id = $auth->getUser();
    $userR = new UserRepository($db);
    $user = $userR->getUserbyId($user_id);
    $service = new Service($db);
    $serviceImage = new ServiceImage($db);
    $category=new Category($db);
    $tag= new Tags($db);
    $services = null;
    $reviews = null;
    $users = null;
    $tags=$tag->getAllTags();
    $categories=$category->getAllCategories();
    if ($user_id == null || $user->getIsAdmin() == null || $user->getIsAdmin() != 1) {
        header("Location: /pages/homepage.php");
        exit;
    }

    $activeTab = $_GET['tab'] ?? 'users';

    switch ($activeTab) {
        case 'users':
            $users = $userR->getUsers();
            break;

        case 'services':
            $services = $service->getServices();

            foreach ($services as &$service) {
                $image = $serviceImage->getImagebyService($service['id']);
                $service['image'] = $image ? ('../' . $image) : '../images/default_service.jpg';
            }
            break;

        case 'reviews':
            $reviews = $service->getReviews();
            break;
        case 'tags':
            $tags;
            break;
        case 'categories':
            $categories;
            break;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        header('Content-Type: application/json');
        $response = ['success' => false];
    
        if ($_POST['action'] === 'add_category' && !empty($_POST['categoryName'])) {
            $categoryName = trim($_POST['categoryName']);
            $category->createNewCategory($categoryName);
            $categories = $category->getAllCategories();
            $response['success'] = true;
            $response['categories'] = $categories;
            echo json_encode($response);
            exit;
        }
    
        if ($_POST['action'] === 'delete_category' && !empty($_POST['categoryId'])) {
            $categoryId = (int)$_POST['categoryId'];
            $category->deleteCategory($categoryId);
            $categories = $category->getAllCategories();
            $response['success'] = true;
            $response['categories'] = $categories;
            echo json_encode($response);
            exit;
        }
        if ($_POST['action'] === 'add_tag' && !empty($_POST['tagName']) &&!empty($_POST['categoryId'])) {
            $tagName = trim($_POST['tagName']);
            $categoryId=trim($_POST['categoryId']);
            $tag->addTag($tagName,$categoryId);
            $tags = $tag->getAllTags();
            $response['success'] = true;
            $response['tags'] = $tags;
            echo json_encode($response);
            exit;
        }
    
        if ($_POST['action'] === 'delete_tag' && !empty($_POST['tagId'])) {
            $tagId = (int)$_POST['tagId'];
            $tag->deleteTag($tagId);
            $tags = $tag->getAllTags();
            $response['success'] = true;
            $response['tags'] = $tags;
            echo json_encode($response);
            exit;
        }
        if ($_POST['action'] === 'delete_user' && !empty($_POST['userId'])) {
            $userId = (int)$_POST['userId'];
            $userR->deleteUser($userId); 
            $response['success'] = true;
            echo json_encode($response);
            exit;
        }
        if ($_POST['action'] === 'promote_user' && !empty($_POST['userId'])) {
            $userId = (int)$_POST['userId'];
            $userR->promote($userId); 
            $response['success'] = true;
            echo json_encode($response);
            exit;
        }
        if ($_POST['action'] === 'delete_service' && !empty($_POST['serviceId'])) {
            $serviceId = (int)$_POST['serviceId'];
            $service->deleteService($serviceId); 
            $response['success'] = true;
            echo json_encode($response);
            exit;
        }
        if ($_POST['action'] === 'delete_review' && !empty($_POST['reviewId'])) {
            $reviewId = (int)$_POST['reviewId'];
            $service->deleteReview($reviewId); 
            $response['success'] = true;
            echo json_encode($response);
            exit;
        }
        if ($_POST['action'] === 'delete_category' && !empty($_POST['categoryId'])) {
            $categoryId = (int)$_POST['categoryId'];
            $category->deleteCategory($categoryId);
            $categories = $category->getAllCategories();
            $response['success'] = true;
            $response['categories'] = $categories;
            echo json_encode($response);
            exit;
        }
        
    



    
        $response['message'] = 'Invalid request.';
        echo json_encode($response);
        exit;
    }
?>
