<?php
// service.php
session_start();
require_once "database/db.php";
require_once "header_functions.php"; // Include our header functions

// Check if service ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$serviceId = (int)$_GET['id'];
$userId = $_SESSION['user_id'] ?? null;

// Fetch service details
$stmt = $pdo->prepare("
    SELECT s.*, u.id as seller_id, u.name as seller_name, u.username as seller_username, 
           u.profileImage as seller_image, c.name as category_name,
           AVG(o.rating) as average_rating, COUNT(o.id) as total_orders
    FROM Service s
    JOIN User u ON s.seller = u.id
    LEFT JOIN Categories c ON s.category = c.id
    LEFT JOIN ServiceOrder o ON s.id = o.service
    WHERE s.id = :id
    GROUP BY s.id
");
$stmt->execute(['id' => $serviceId]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

// If service not found, redirect to home
if (!$service) {
    header("Location: index.php");
    exit;
}

// Fetch service images
$imgStmt = $pdo->prepare("SELECT image FROM ServiceImages WHERE service = :id");
$imgStmt->execute(['id' => $serviceId]);
$images = $imgStmt->fetchAll(PDO::FETCH_COLUMN);

// If no images, add default image
if (empty($images)) {
    $images[] = 'images/default_service.jpg';
}

// Fetch tags for this service
$tagsStmt = $pdo->prepare("
    SELECT t.name 
    FROM ServiceTags st
    JOIN Tags t ON st.tag = t.id
    WHERE st.service = :id
");
$tagsStmt->execute(['id' => $serviceId]);
$tags = $tagsStmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch related services in the same category
$relatedStmt = $pdo->prepare("
    SELECT s.id, s.title, s.price, si.image 
    FROM Service s
    LEFT JOIN ServiceImages si ON s.id = si.service
    WHERE s.category = :category AND s.id != :id
    GROUP BY s.id
    LIMIT 3
");
$relatedStmt->execute([
    'category' => $service['category'],
    'id' => $serviceId
]);
$relatedServices = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);

// Check if the current user is the seller
$isOwner = ($userId && $userId == $service['seller_id']);

// Fetch user info if logged in
$user = null;
if ($userId) {
    $userStmt = $pdo->prepare("SELECT * FROM User WHERE id = :id");
    $userStmt->execute(['id' => $userId]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);
}

// Render the page header with additional CSS
echo renderPageHeader(
    htmlspecialchars($service['title']) . ' | Freelance',
    ['css/service.css', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css']
);

// Render top bar
echo renderTopBar();
?>

<main class="service-page-container">
    <div class="service-breadcrumb">
        <a href="index.php">Home</a> &gt;
        <?php if (!empty($service['category_name'])): ?>
            <a href="search.php?category=<?php echo $service['category']; ?>"><?php echo htmlspecialchars($service['category_name']); ?></a> &gt;
        <?php endif; ?>
        <span class="breadcrumb-current"><?php echo htmlspecialchars($service['title']); ?></span>
    </div>

    <div class="service-content">
        <div class="service-gallery">
            <div class="main-image">
                <img id="current-image" src="<?php echo htmlspecialchars($images[0]); ?>" alt="<?php echo htmlspecialchars($service['title']); ?>">
            </div>

            <?php if (count($images) > 1): ?>
                <div class="thumbnail-container">
                    <?php foreach ($images as $index => $image): ?>
                        <div class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" data-index="<?php echo $index; ?>">
                            <img src="<?php echo htmlspecialchars($image); ?>" alt="Thumbnail <?php echo $index + 1; ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="service-details">
            <h1 class="service-title"><?php echo htmlspecialchars($service['title']); ?></h1>

            <div class="service-meta">
                <div class="rating-info">
                    <span class="rating">
                        <?php
                        $rating = round($service['average_rating'] * 2) / 2; // Round to nearest 0.5
                        $fullStars = floor($rating);
                        $halfStar = $rating - $fullStars >= 0.5;

                        // Display full stars
                        for ($i = 0; $i < $fullStars; $i++) {
                            echo '<i class="fas fa-star"></i>';
                        }

                        // Display half star if needed
                        if ($halfStar) {
                            echo '<i class="fas fa-star-half-alt"></i>';
                        }

                        // Display empty stars
                        $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
                        for ($i = 0; $i < $emptyStars; $i++) {
                            echo '<i class="far fa-star"></i>';
                        }

                        echo ' ' . ($service['average_rating'] ? number_format($service['average_rating'], 1) : 'Not rated');
                        ?>
                    </span>
                    <span class="orders">(<?php echo $service['total_orders']; ?> orders)</span>
                </div>

                <div class="price-info">
                    <span class="price">$<?php echo number_format($service['price'], 2); ?></span>
                    <?php if ($service['deliverTime']): ?>
                        <span class="delivery-time"><?php echo $service['deliverTime']; ?> days delivery</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="seller-info">
                <a href="seller-profile.php?id=<?php echo $service['seller_id']; ?>" class="seller-link">
                    <img src="<?php echo htmlspecialchars($service['seller_image'] ?? 'images/default_user.jpg'); ?>" alt="<?php echo htmlspecialchars($service['seller_name']); ?>">
                    <div class="seller-text">
                        <span class="seller-name"><?php echo htmlspecialchars($service['seller_name']); ?></span>
                        <span class="seller-username">@<?php echo htmlspecialchars($service['seller_username']); ?></span>
                    </div>
                </a>
            </div>

            <div class="service-description">
                <h2>Description</h2>
                <div class="description-text">
                    <?php echo nl2br(htmlspecialchars($service['description'])); ?>
                </div>
            </div>

            <?php if (!empty($tags)): ?>
                <div class="service-tags">
                    <?php foreach ($tags as $tag): ?>
                        <span class="tag"><?php echo htmlspecialchars($tag); ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="service-actions">
                <?php if ($isOwner): ?>
                    <a href="edit-service.php?id=<?php echo $service['id']; ?>" class="btn edit-btn">Edit Service</a>
                <?php else: ?>
                    <?php if ($userId): ?>
                        <form action="place-order.php" method="post" class="order-form">
                            <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                            <button type="submit" class="btn order-btn">Order Now</button>
                        </form>
                        <a href="messages.php?contact_id=<?php echo $service['seller_id']; ?>" class="btn message-btn">Message Seller</a>
                    <?php else: ?>
                        <a href="#" onclick="openAuthPopup('login')" class="btn login-to-order-btn">Login to Order</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($relatedServices)): ?>
        <div class="related-services">
            <h2>Similar Services</h2>
            <div class="related-service-cards">
                <?php foreach ($relatedServices as $relatedService): ?>
                    <a href="service.php?id=<?php echo $relatedService['id']; ?>" class="related-service-card">
                        <div class="related-service-image">
                            <img src="<?php echo htmlspecialchars($relatedService['image'] ?? 'images/default_service.jpg'); ?>" alt="Related Service">
                        </div>
                        <div class="related-service-details">
                            <h3 class="related-title"><?php echo htmlspecialchars($relatedService['title']); ?></h3>
                            <span class="related-price">$<?php echo number_format($relatedService['price'], 2); ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php
// Render footer and auth popup
echo renderFooter(date("Y"));
echo renderAuthPopup();
?>

<script>
    // Image gallery functionality
    const thumbnails = document.querySelectorAll('.thumbnail');
    const currentImage = document.getElementById('current-image');

    thumbnails.forEach(thumbnail => {
        thumbnail.addEventListener('click', function() {
            // Update main image
            const imgSrc = this.querySelector('img').src;
            currentImage.src = imgSrc;

            // Update active state
            thumbnails.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
        });
    });

    // Profile dropdown functionality
    const profileDropdown = document.querySelector('.profile-dropdown');
    if (profileDropdown) {
        profileDropdown.addEventListener('click', function(event) {
            this.querySelector('.dropdown-menu').classList.toggle('active');
            event.stopPropagation();
        });
    }
    document.addEventListener('click', function() {
        const activeDropdown = document.querySelector('.dropdown-menu.active');
        if (activeDropdown) {
            activeDropdown.classList.remove('active');
        }
    });
</script>

</body>

</html>