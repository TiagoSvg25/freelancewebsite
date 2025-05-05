<?php
    declare(strict_types=1);
    require_once(__DIR__ . '/../templates/common.php');
    require_once(__DIR__ . '/../view/homepageView.php');

    drawHeader();         
    drawTopBar();         
    drawNavCategories();
    drawSellers();
    drawServices();
    drawCommunity();
    drawPopup();
    drawFooter();         
?>


