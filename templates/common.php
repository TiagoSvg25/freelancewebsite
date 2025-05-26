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
        <link rel="stylesheet" href="../css/profile.css">
        <link rel="stylesheet" href="../css/newservice.css">
        <link rel="stylesheet" href="../css/service.css">
        <link rel="stylesheet" href="../css/filter.css">
        <link rel="stylesheet" href="../css/admin.css">
        <link rel="stylesheet" href="../css/editService.css">
    </head>
    <body>
        <script src="../js/authPopup.js" defer></script>
<?php } ?>

<?php function drawTopBar($status, $isAdmin) { ?>
    <header id="TopBar">
        <a href="../pages/homepage.php"><h1>FreeLance</h1></a>
        <div class="search-wrapper">
            <form method="get" action="../pages/filter.php" role="search" autocomplete="off" id="search-form">
                <input id="search-input" class="searchbar" type="search" name="search" placeholder="Search…">
                <div id="results-box"></div>
            </form>
        </div>
        <nav class="user-nav">
            <ul id="user-controls">
                <?php if (!Authentication::getInstance()->getUser()): ?>
                    <li><a href="#" onclick="openAuthPopup('login')">Login</a></li>
                    <li><a class="register" href="#" onclick="openAuthPopup('register')">Join Now</a></li>
                <?php else: ?>
                    <?php if ($isAdmin == 1): ?>
                        <li><a href="admin.php">Admin Panel</a></li>
                    <?php endif; ?>
                    <li><a href="../pages/messages.php">Messages</a></li>
                    <li class="profile-dropdown">
                        <div class="profile-icon">
                            <img src="<?php echo htmlspecialchars($_SESSION['profileImage'] ?? '../images/default_user.jpg'); ?>" alt="Avatar">
                            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        </div>
                        <ul class="dropdown-menu">
                            <li><a href="../pages/profile.php">Profile</a></li>
                            <li><a href="../controller/logoutController.php" class="logout">Logout</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
<?php } ?>

<?php function drawLoginForm() { ?>
    <li><a href="#" onclick="openAuthPopup('login')">Login</a></li>
    <li><a class="register" href="#" onclick="openAuthPopup('register')">Join Now</a></li>
<?php } ?>

<?php function drawLogoutForm($status, $isAdmin) { ?>
    <?php if ($isAdmin == 1): ?>
        <li><a href="admin.php">Admin Panel</a></li>
    <?php endif; ?>
    <li><a href="../pages/messages.php">Messages</a></li>
    <li class="profile-dropdown">
        <div class="profile-icon">
            <img src="<?php echo htmlspecialchars(Authentication::getInstance()->getProfileImage() ?? '/images/default_user.jpg'); ?>" alt="Avatar">
            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
        </div>
        <ul class="dropdown-menu">
            <li><a href="../pages/profile.php">Profile</a></li>
            <li><a href="../controller/logoutController.php" class="logout">Logout</a></li>
        </ul>
    </li>
<?php } ?>

<?php function drawFooter() { ?>
    <footer>
        <h3>About us</h3>
        <p>Contact us at support@freelance.com</p>
        <p>Follow us on social media</p>
        <p>© 2025 Freelance Inc.</p>
    </footer>
    <script src="../js/search.js"></script>
    </body>
    </html>
<?php } ?>