<?php
    require_once (__DIR__ . '/../model/userClass.php');
    require_once (__DIR__ . '/../model/userRepositoryClass.php');
    require_once (__DIR__ . '/../database/db.php');
    require_once (__DIR__ . '/../model/authenticationClass.php');
    require_once (__DIR__ . '/../controller/userController.php');
    require_once (__DIR__ . '/../model/serviceClass.php');

    $db = Database::getInstance();

    $auth = Authentication::getInstance();
    $user_id = $auth->getUser();
    $userRep = new UserRepository($db);
    $service = new Service($db);
    $user = $userRep->getUserbyId($user_id);
    $services = [];
    $sellerOrders = [];
    $orders = [];

    if ($user_id === 'null'){
        header("Location: index.php");
        exit;
    } 

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status_submit'])) {
        $newStatus = ($_POST['toggle_status'] === 'seller') ? 'seller' : 'client';

        $userRep->setUserStatus($newStatus,$user->getUserStatus(),$user_id);

        $_SESSION['userStatus'] = $newStatus;
        $status = $newStatus;

        header("Location: ../pages/profile.php?status_updated=true");
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
        echo 2;
        $name = $_POST['name'] ?? $user['name'];
        $username = $_POST['username'] ?? $user['username'];
        $email = $_POST['email'] ?? $user['email'];
        $country = $_POST['country'] ?? $user['country'];
        $phoneNumber = $_POST['phoneNumber'] ?? $user['phoneNumber'];

        $userRep->setUserInfo($name,$username,$email,$country,$phoneNumber,$user_id);

        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/profile/';

            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $fileName = $userId . '_' . time() . '_' . basename($_FILES['profile_image']['name']);
            $targetFile = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $targetFile)) {
                $_SESSION['profileImage'] = $targetFile;
                if (!empty($user->getProfileImage()) && $user->getProfileImage() !== '../images/default_user.jpg' && file_exists($user->getProfileImage())) {
                    @unlink($user->getProfileImage());
                }
                
                $service->uploadImage($user_id,$targetFile);
                
            
            }
        }
        header("Location: ../pages/profile.php?updated=true");
        exit;
    }


    if ($user->getUserStatus() === 'seller'){
        $services = $service->getServicesbySeller($user_id);
        $sellerOrders = $service->getOrdersSeller($user_id);
    }

    if ($user->getUserStatus() === 'client'){
        $orders = $service->getOrdersClient($user_id);
    }
?>