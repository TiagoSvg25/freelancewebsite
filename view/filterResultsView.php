<?php function drawTitle($categoryName){ ?>
    <html>
        <head>
            <title>FilterPage</title>
        </head>
        <body>
            <main>
            <header>
                <h1><?php echo htmlspecialchars($categoryName)?></h1>
            </header>
<?php } ?>

<?php function drawFilterOptions() { ?>
    <div>
        <label for='sort'>Sort By</label>
        <
    </div>
    <select name="Sort">
        <option value="sortBy">Sort By</option>
        <option value="price">By Price</option>
        <option value="rating">By Rating</option>
        <option value="order">By Orders</option>
        <option value="ascendente"> Ascendent</option>
    </select>
<?php } ?>


<?php 
function drawFilteredServices($status,$serviceList,$database) { ?>
<div class="profile-content">
    <?php if ($status === 'seller'): ?>
        <section class="services-section">
            <?php if (empty($serviceList)): ?>
                <p class="no-data">This Category does't have any services</p>
            <?php else: ?>
                <div class="service-cards">
                    <?php foreach ($serviceList as $service): ?>
                        <div class="service-card">
                            <a href="../pages/service.php?id=<?php echo $service['id']; ?>" class="service-card-link" aria-label="View <?php echo htmlspecialchars($service['title']); ?>"></a>
                            <?php
                            $imgStmt = $database->prepare('SELECT image FROM ServiceImages WHERE service=:svc LIMIT 1');
                            $imgStmt->execute(['svc' => $service['id']]);
                            $img = $imgStmt->fetchColumn() ?: '../images/default_service.jpg';
                            if (!$img) {
                                $img = '../images/default_service.jpg';
                            } else {
                                if (substr($img, 0, 3) !== '../') {
                                    $img = '../' . $img;
                                }
                            }     
                            ?>

                            <div class="service-image">
                                <img src="<?php echo htmlspecialchars($img); ?>" alt="Service Image">
                            </div>
                            
                            <div class="service-details">
                                <h3><?php echo htmlspecialchars($service['title']); ?></h3>
                                <p class="service-description"><?php echo htmlspecialchars($service['description']); ?></p>
                                
                                <div class="service-meta">
                                    <p class="price">$<?php echo htmlspecialchars(number_format($service['price'], 2)); ?></p>
                                    <p class="rating">
                                        <?php echo $service['average_rating'] ? number_format($service['average_rating'], 1) . ' ★' : 'Not rated'; ?>
                                        (<?php echo $service['order_count']; ?> orders)
                                    </p>
                                </div>
                                
                                <div class="service-actions">
                                    <a href="edit-service.php?id=<?php echo $service['id']; ?>" class="btn edit-service-btn">Edit</a>
                                    <a href="service.php?id=<?php echo $service['id']; ?>" class="btn view-btn">View</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
<?php 
} 
?>