<?php
// index.php
session_start();
require_once "database/db.php";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Freelance</title>
    <link rel="icon" href="images/Captura de ecrã 2025-04-16 174318.png">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <header id="TopBar">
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
                            <img src="<?php echo htmlspecialchars($_SESSION['profileImage'] ?? 'images/default_user.png'); ?>" alt="Avatar">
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


    <nav aria-label="Popular Categories">
        <aside class="promo">
            <p>If you need a service, we've got you covered. If you want to create your own, the opportunity is yours.</p>
            <img src="images/freelancer.png" alt="Freelancer">
        </aside>
        <h2>Popular Categories</h2>
        <ul id="category">
            <?php
            $stmt = $pdo->query('SELECT name FROM Categories');
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo '<li>' . htmlspecialchars($row['name']) . '</li>';
            }
            ?>
        </ul>
    </nav>

    <main>
        <section id="sellers">
            <h2>Top Sellers</h2>
            <?php
            $stmt = $pdo->query('SELECT id, name, username, profileImage FROM User WHERE userStatus="seller" LIMIT 3');
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $img = $r['profileImage'] ?: 'images/default_user.jpg';
                echo '<article>';
                echo   '<img src="' . htmlspecialchars($img) . '" alt="User">';
                echo   '<p class="name">' . htmlspecialchars($r['name']) . '</p>';
                echo   '<p class="job">' . htmlspecialchars($r['username']) . '</p>';
                echo '</article>';
            }
            ?>
        </section>

        <section id="services">
            <h2>Trending Services</h2>
            <?php
            $stmt = $pdo->query("
        SELECT s.id, s.title, s.description, u.name AS seller, AVG(o.rating) AS avg_rating
        FROM Service s
        JOIN User u ON s.seller=u.id
        LEFT JOIN ServiceOrder o ON s.id=o.service
        GROUP BY s.id
        LIMIT 3
      ");
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $imgStmt = $pdo->prepare('SELECT image FROM ServiceImages WHERE service=:svc LIMIT 1');
                $imgStmt->execute(['svc' => $r['id']]);
                $img = $imgStmt->fetchColumn() ?: 'images/default_service.jpg';
                echo '<article>';
                echo   '<img src="' . htmlspecialchars($img) . '" alt="Service">';
                echo   '<h3>' . htmlspecialchars($r['title']) . '</h3>';
                echo   '<p>' . htmlspecialchars($r['description']) . '</p>';
                echo   '<p>Rating: ' . ($r['avg_rating'] ? number_format($r['avg_rating'], 1) : 'N/A') . '</p>';
                echo   '<p>By ' . htmlspecialchars($r['seller']) . '</p>';
                echo '</article>';
            }
            ?>
        </section>

        <section id="freelance">
            <img src="icons/image1.jpg" alt="Community">
            <aside class="cta-content">
                <h2>Ready to join the community?</h2>
                <p>Check out all the available services—and if you’ve got skills to offer, why not become a freelancer?</p>
                <button onclick="openAuthPopup('register')">Join Now</button>
            </aside>
        </section>
    </main>

    <footer>
        <h3>About us</h3>
        <p>Contact us at support@freelance.com</p>
        <p>Follow us on social media</p>
        <p>© 2023 Freelance Inc.</p>
    </footer>

    <div id="authPopup">
        <div class="popup-content">
            <section id="loginForm">
                <h3>Login</h3>
                <form action="login.php" method="post">
                    <input type="text" name="username" placeholder="Username" required>
                    <input type="password" name="password" placeholder="Password" required>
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
                    <button type="submit">Register</button>
                </form>
                <p>Already have an account? <a href="#" onclick="showAuthForm('login')">Login here</a></p>
            </section>
            <button class="close-btn" onclick="closeAuthPopup()">Close</button>
        </div>
    </div>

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

</body>

</html>