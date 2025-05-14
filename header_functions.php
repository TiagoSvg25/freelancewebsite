<?php

/**
 * Generates the top navigation bar for the Freelance website
 * 
 * @param bool $customClass Whether to add custom classes to the top bar
 * @param array $classes Additional CSS classes to add to the TopBar
 * @return string HTML content for the top navigation bar
 */
function renderTopBar($customClass = false, $classes = [])
{
    ob_start(); // Start output buffering
    $classString = $customClass ? 'class="' . implode(' ', $classes) . '"' : '';
?>
    <header id="TopBar" <?php echo $classString; ?>>
        <h1>FreeLance</h1>
        <form action="search.php" method="get" role="search">
            <input class="searchbar" type="search" name="search" placeholder="Search…">
        </form>
        <nav class="user-nav">
            <ul id="user-controls">
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <li><a href="#" onclick="openAuthPopup('login')">Login</a></li>
                    <li><a href="#" onclick="openAuthPopup('register')">Register</a></li>
                <?php else: ?>
                    <li><a href="messages.php">Messages</a></li>
                    <li class="profile-dropdown">
                        <div class="profile-icon">
                            <!-- Fixed the profile image handling to ensure it displays properly -->
                            <img src="<?php echo htmlspecialchars($_SESSION['profileImage'] ?? 'images/default_user.jpg'); ?>" alt="Avatar">
                            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        </div>
                        <ul class="dropdown-menu">
                            <li><a href="profile.php">Profile</a></li>
                            <li><a href="logout.php" class="logout">Logout</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
<?php
    return ob_get_clean(); // Return the buffered content and clean the buffer
}

/**
 * Renders the authentication popup forms
 * 
 * @return string HTML content for the authentication popup
 */
function renderAuthPopup()
{
    ob_start(); // Start output buffering

    // Get current page URL for redirect after login
    $current_url = htmlspecialchars($_SERVER['REQUEST_URI']);
?>
    <div id="authPopup">
        <div class="popup-content">
            <section id="loginForm">
                <h3>Login</h3>
                <form action="login.php" method="post">
                    <input type="text" name="username" placeholder="Username" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <!-- Add hidden field to store the current page URL -->
                    <input type="hidden" name="redirect_url" value="<?php echo $current_url; ?>">
                    <button type="submit">Login</button>
                </form>
                <p>Don't have an account? <a href="#" onclick="showAuthForm('register')">Register here</a></p>
            </section>
            <section id="registerForm">
                <h3>Register</h3>
                <form action="register.php" method="post">
                    <input type="text" name="name" placeholder="Name" required>
                    <input type="text" name="username" placeholder="Username" required>
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                    <select name="userStatus">
                        <option value="client">Client</option>
                        <option value="seller">Seller</option>
                    </select>
                    <!-- Add hidden field to store the current page URL for register form too -->
                    <input type="hidden" name="redirect_url" value="<?php echo $current_url; ?>">
                    <button type="submit">Register</button>
                </form>
                <p>Already have an account? <a href="#" onclick="showAuthForm('login')">Login here</a></p>
            </section>
            <button class="close-btn" onclick="closeAuthPopup()">Close</button>
        </div>
    </div>

    <!-- Auth Popup JavaScript -->
    <script>
        function openAuthPopup(form) {
            document.getElementById('authPopup').style.display = 'block';
            showAuthForm(form);
        }

        function closeAuthPopup() {
            document.getElementById('authPopup').style.display = 'none';
        }

        function showAuthForm(form) {
            document.getElementById('loginForm').classList.remove('active');
            document.getElementById('registerForm').classList.remove('active');
            document.getElementById(form + 'Form').classList.add('active');
        }
        document.getElementById('authPopup').addEventListener('click', e => {
            if (e.target.id === 'authPopup') closeAuthPopup();
        });
    </script>
<?php
    return ob_get_clean(); // Return the buffered content and clean the buffer
}

/**
 * Renders the standard page header including meta tags, title, and CSS
 * 
 * @param string $pageTitle The title of the page
 * @param array $additionalCss Additional CSS files to include
 * @param array $additionalJs Additional JavaScript files to include
 * @return string HTML content for the page header
 */
function renderPageHeader($pageTitle = 'Freelance', $additionalCss = [], $additionalJs = [])
{
    ob_start(); // Start output buffering
?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1.0">
        <title><?php echo htmlspecialchars($pageTitle); ?></title>
        <link rel="icon" href="images/Captura de ecrã 2025-04-16 174318.png">
        <link rel="stylesheet" href="css/style.css">
        <?php foreach ($additionalCss as $css): ?>
            <link rel="stylesheet" href="<?php echo htmlspecialchars($css); ?>">
        <?php endforeach; ?>
        <?php foreach ($additionalJs as $js): ?>
            <script src="<?php echo htmlspecialchars($js); ?>"></script>
        <?php endforeach; ?>
    </head>

    <body>
    <?php
    return ob_get_clean(); // Return the buffered content and clean the buffer
}

/**
 * Renders the page footer
 * 
 * @param int $year Optional year for copyright notice, defaults to current year
 * @return string HTML content for the page footer
 */
function renderFooter($year = null)
{
    if ($year === null) {
        $year = date("Y");
    }

    ob_start(); // Start output buffering
    ?>
        <footer>
            <h3>About us</h3>
            <p>Contact us at support@freelance.com</p>
            <p>Follow us on social media</p>
            <p>© <?php echo $year; ?> Freelance Inc.</p>
        </footer>
    <?php
    return ob_get_clean(); // Return the buffered content and clean the buffer
}
    ?>