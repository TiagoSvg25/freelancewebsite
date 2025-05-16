<?php
    require_once (__DIR__ . '/../controller/userController.php');
    require_once (__DIR__ . '/../templates/common.php');


    drawHeader();
    drawTopBar($status);
    drawMessagesSection();
    
    drawFooter();
?>