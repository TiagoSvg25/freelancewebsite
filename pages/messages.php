<?php
    declare(strict_types=1);
    require_once(__DIR__ . '/../templates/common.php');
    require_once(__DIR__ . '/../controller/messagesController.php');
    require_once(__DIR__ . '/../view/messagesView.php');

    drawHeader();         
    drawTopBar();
    drawLayoutConversations($conversations,$user_id);
    drawChatArea();
    drawFooter();  

?>