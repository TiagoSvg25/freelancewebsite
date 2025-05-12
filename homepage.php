<?php
// homepage.php
session_start();
require_once "database/db.php";
require_once "header_functions.php"; // Include our new functions
?>
<?php echo renderPageHeader(); ?>

<?php echo renderTopBar(); ?>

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
            <p>Check out all the available services—and if you've got skills to offer, why not become a freelancer?</p>
            <button onclick="openAuthPopup('register')">Join Now</button>
        </aside>
    </section>
</main>

<?php echo renderFooter(); ?>
<?php echo renderAuthPopup(); ?>

</body>

</html>