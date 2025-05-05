<?php
    declare(strict_types=1);
    require_once (__DIR__ . '/../model/messageClass.php');
    require_once(__DIR__ . '/../model/authenticationClass.php');
    
    $authentication = Authentication::getInstance();
    $user_id = $authentication->getUser();
    $conversations = [];
    if (!$user_id) {
        header("Location: /");
    }

    try {
        $message = new Message();
        $message->setUserConversations($user_id);
        $conversations = $message->getConversations();
    }
    catch (Exception $e){
        $error = $e->getMessage();
        $conversations = [];
    }
    require_once(__DIR__ . '/../view/messagesView.php');
?>