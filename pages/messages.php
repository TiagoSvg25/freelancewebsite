<?php
    require_once (__DIR__ . '/../controller/userController.php');
    require_once (__DIR__ . '/../templates/common.php');
    require_once (__DIR__ . '/../view/messagesView.php');


    drawHeader();
    drawTopBar($status);
    drawMessagesSection();
    drawChatArea();
    drawFooter();
?>