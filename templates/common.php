<?php 
declare(strict_types=1);
require_once(__DIR__ . '/../model/authenticationClass.php');
?>

<?php function drawHeader() { ?>
    <!DOCTYPE html>
    <html lang='en-US'>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1.0">
        <title>Freelance</title>
        <link rel="icon" href="images/Captura de ecrã 2025-04-16 174318.png">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
<?php } ?>

<?php function drawTopBar(string $status) { ?>
    <header id="TopBar">
        <h1><a href="../pages/homepage.php">FreeLance</a></h1>
        <form action="search.php" method="get" role="search">
            <input class="searchbar" type="search" name="search" placeholder="Search…">
        </form>
        <nav class="user-nav">
            <ul id="user-controls">
                <?php if (Authentication::getInstance()->getUser()) drawLogoutForm($status); else drawLoginForm(); ?>
            </ul>
        </nav>
    </header>
<?php } ?>

<?php function drawLoginForm() { ?>
    <li><a href="#" onclick="openAuthPopup('login')">Login</a></li>
    <li><a class="register" href="#" onclick="openAuthPopup('register')">Join Now</a></li>
<?php } ?>

<?php function drawLogoutForm(string $status) { ?>
    <?php if ($status == 'seller') {?>
    <li>
        <a href="service.php">
            <img src="../icons/plusicon" width="25">  
            Create new Service
        </a> 
    </li>
    <?php } ?>
    <li><a href="messages.php">Messages</a></li>
    <li class="profile-dropdown">
        <div class="profile-icon">
            <img src="<?php echo htmlspecialchars($_SESSION['profileImage'] ?? 'images/default_user.png'); ?>" alt="Avatar">
            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
        </div>
        <ul class="dropdown-menu">
            <li><a href="profile.php">Profile</a></li>
            <li><a href="../controller/logoutController.php" class="logout">Logout</a></li>
        </ul>
    </li>
<?php } ?>


<?php function drawFooter() { ?>
    <footer>
        <h3>About us</h3>
        <p>Contact us at support@freelance.com</p>
        <p>Follow us on social media</p>
        <p>© 2023 Freelance Inc.</p>
    </footer>
    </body>
    </html>
<?php } ?>
