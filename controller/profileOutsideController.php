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
    if ($user_id === 'null') {
        header("Location: /pages/homepage.php");
        exit;
    }
    $userRep = new UserRepository($db);
    $service = new Service($db);
    $user = $userRep->getUserbyId($user_id);
    $services = [];
    $sellerOrders = [];
    $orders = [];
    if($_SERVER['REQUEST_METHOD']==='GET' && isset($_GET['id'])){
        $profile_id =  (int)$_GET['id'];
        $owner=$profile_id === $user_id;
        if($owner){
            header("Location:/pages/profile.php");
            
             exit;
        }
        else{
            header("Location:/pages/profileOutsider.php");
            exit;
        }
    }

?>