<?php function drawViewService($serviceInfo, $imagesService)
{ ?>
    <?php
    // Process images to ensure the path is correct
    foreach ($imagesService as $index => $image_data) {
        // Check if it's an array and the 'image' key exists
        if (is_array($image_data) && isset($image_data['image'])) {
            // Access the 'image' key which holds the path (string)
            if (substr($image_data['image'], 0, 3) !== '../') {
                // Update the 'image' key within the original array
                $imagesService[$index]['image'] = '../' . $image_data['image'];
            }
        }
        // Optional: Handle if it was somehow just a string (though unlikely given the error)
        else if (is_string($image_data)) {
            if (substr($image_data, 0, 3) !== '../') {
                $imagesService[$index] = '../' . $image_data;
            }
        }
    }
    ?>

    <main class="service-page-container">
        <div class="service-breadcrumb">
            <a href="index.php">Home</a> &gt;
            <?php if (!empty($serviceInfo['category_name'])): ?>
                <a href="../pages/filter.php?category=<?php echo $serviceInfo['category']; ?>"><?php echo htmlspecialchars($serviceInfo['category_name']); ?></a> &gt;
            <?php endif; ?>
            <span class="breadcrumb-current"><?php echo htmlspecialchars($serviceInfo['title']); ?></span>
        </div>

        <div class="service-content">
            <div class="service-gallery">
                <div class="main-image">
                    <?php // FIX: Access the 'image' key
                    $main_image_path = is_array($imagesService[0]) ? ($imagesService[0]['image'] ?? '') : ($imagesService[0] ?? '');
                    ?>
                    <img id="current-image" src="<?php echo htmlspecialchars($main_image_path); ?>" alt="<?php echo htmlspecialchars($serviceInfo['title']); ?>">
                </div>

                <?php if (count($imagesService) > 1): ?>
                    <div class="thumbnail-container">
                        <?php foreach ($imagesService as $index => $image_data): ?>
                            <?php // FIX: Access the 'image' key
                            $thumb_image_path = is_array($image_data) ? ($image_data['image'] ?? '') : ($image_data ?? '');
                            ?>
                            <div class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" data-index="<?php echo $index; ?>">
                                <img src="<?php echo htmlspecialchars($thumb_image_path); ?>" alt="Thumbnail <?php echo $index + 1; ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php } ?>



        <?php function drawOrderDetails($orderInfo, $tagsService, $user_id, $serviceInfo)
        { ?>
            <?php
            if (!empty($serviceInfo['seller_image']) && substr($serviceInfo['seller_image'], 0, 3) !== '../') {
                $serviceInfo['seller_image'] = '../' . $serviceInfo['seller_image'];
            }
            ?>
            <div class="service-details">
                <h1 class="service-title"><?php echo htmlspecialchars($serviceInfo['title']); ?></h1>
                <div class="service-meta">
                    <div class="rating-info">
                        <span class="rating">
                            <?php
                            $rating = round($serviceInfo['average_rating'] * 2) / 2;
                            $fullStars = floor($rating);
                            $halfStar = $rating - $fullStars >= 0.5;

                            for ($i = 0; $i < $fullStars; $i++) {
                                echo '<i class="fas fa-star"></i>';
                            }

                            if ($halfStar) {
                                echo '<i class="fas fa-star-half-alt"></i>';
                            }

                            $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
                            for ($i = 0; $i < $emptyStars; $i++) {
                                echo '<i class="far fa-star"></i>';
                            }

                            echo ' ' . ($serviceInfo['average_rating'] ? number_format($serviceInfo['average_rating'], 1) : 'Not rated');
                            ?>
                        </span>
                        <span class="orders">(<?php echo $serviceInfo['total_orders']; ?> orders)</span>
                    </div>

                    <div class="price-info">
                        <span class="price">$<?php echo number_format($serviceInfo['price'], 2); ?></span>
                        <?php if ($serviceInfo['deliverTime']): ?>
                            <span class="delivery-time"><?php echo $orderInfo['deliverTime']; ?> days delivery</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="seller-info">
                    <a href="/pages/profile.php?id=<?php echo $serviceInfo['seller_id']; ?>" class="seller-link">
                        <img src="<?php echo htmlspecialchars($serviceInfo['seller_image'] ?? '/images/default_user.png'); ?>" alt="<?php echo htmlspecialchars($serviceInfo['seller_name']); ?>">
                        <div class="seller-text">
                            <span class="seller-name"><?php echo htmlspecialchars($serviceInfo['seller_name']); ?></span>
                            <span class="seller-username">@<?php echo htmlspecialchars($serviceInfo['seller_username']); ?></span>
                        </div>
                    </a>
                </div>

            <div class="service-actions">
                <?php if($orderInfo['orderStatus']==='DELIVERED'):?>
                    <span class="order-status delivered">Order delivered. Awaiting review.</span>
                    <form action="/controller/orderDetailsController.php" method="post" class="review-form">
                        <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($orderInfo['id']); ?>">
                        <label for="rating">Rating:</label>
                        <select name="rating" id="rating" required>
                        <option value="">Select</option>
                        <?php for ($i = 5; $i >= 1; $i-0.5): ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?>★</option>

                        <?php endfor; ?>
                        </select>
                        <br>
                        <label for="review">Review:</label>
                        <textarea name="review" id="review" rows="3" maxlength="500"></textarea>
                        <br>
                        <button type="submit" class="review-button">Submit Review</button>
                    </form>
                <?php else: ?>
                <form action="/controller/order_deleteController.php" method="post" class="order-form">
                    <input type="hidden" name="order_id" value="<?php echo $orderInfo['id']; ?>">
                    <button type="submit" class="btn order-btn"  name="action" value="cancel" onclick="confirmCancel()">Cancel Order</button>
                </form>
                <?php endif; ?>

                <div class="service-actions">
                    <?php if ($orderInfo['orderStatus'] === 'DELIVERED'): ?>
                        <span class="order-status delivered">Order delivered. Awaiting review.</span>
                        <form action="/controller/orderDetailsController.php" method="post" class="review-form">
                            <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($orderInfo['id']); ?>">
                            <label for="rating">Rating:</label>
                            <select name="rating" id="rating" required>
                                <option value="">Select</option>
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?>★</option>
                                <?php endfor; ?>
                            </select>
                            <br>
                            <label for="review">Review:</label>
                            <textarea name="review" id="review" rows="3" maxlength="500"></textarea>
                            <br>
                            <button type="submit" class="review-button">Submit Review</button>
                        </form>
                    <?php else: ?>
                        <form action="/controller/order_deleteController.php" method="post" class="order-form">
                            <input type="hidden" name="order_id" value="<?php echo $orderInfo['id']; ?>">
                            <button type="submit" class="btn order-btn" name="action" value="cancel" onclick="confirmCancel()">Cancel Order</button>
                        </form>
                    <?php endif; ?>
                    <a href="pages/messages.php?contact_id=<?php echo $serviceInfo['seller_id']; ?>" class="btn message-btn">
                        Message <?php echo ($user_id == 'seller') ? 'seller' : 'buyer'; ?>
                    </a>
                </div>
            </div>
        </div>
    </main>
    <script src="/js/orderCount.js"></script>
    <script>
        setupDeliveryCounter(<?= $orderInfo['id'] ?>);
    </script>
<?php } ?>