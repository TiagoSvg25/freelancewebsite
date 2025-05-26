<?php
// This is the drawViewService function from your original code.
// I'm including it for context, but no changes were requested or made here
// besides noting the user's own //FIX comments.
function drawViewService($serviceInfo, $imagesService)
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
                $imagesService[$index] = '../' . $image_data; // This would make $imagesService[$index] a string, not an array.
                // If image_data was string, it should be $imagesService[$index] = ['image' => '../' . $image_data]; to be consistent
                // However, given the default image logic, imagesService expects an array of arrays.
            }
        }
    }
    ?>

    <main class="service-page-container">
        <div class="service-breadcrumb">
            <a href="index.php">Home</a> >
            <?php if (!empty($serviceInfo['category_name'])): ?>
                <a href="../pages/filter.php?category=<?php echo $serviceInfo['category']; ?>"><?php echo htmlspecialchars($serviceInfo['category_name']); ?></a> >
            <?php endif; ?>
            <span class="breadcrumb-current"><?php echo htmlspecialchars($serviceInfo['title']); ?></span>
        </div>

        <div class="service-content">
            <div class="service-gallery">
                <div class="main-image">
                    <?php // FIX: Access the 'image' key (from original code)
                    $main_image_path = is_array($imagesService[0]) && isset($imagesService[0]['image']) ? $imagesService[0]['image'] : '../images/default_service.jpg'; // Fallback
                    ?>
                    <img id="current-image" src="<?php echo htmlspecialchars($main_image_path); ?>" alt="<?php echo htmlspecialchars($serviceInfo['title']); ?>">
                </div>

                <?php if (count($imagesService) > 1): ?>
                    <div class="thumbnail-container">
                        <?php foreach ($imagesService as $index => $image_data): ?>
                            <?php // FIX: Access the 'image' key (from original code)
                            $thumb_image_path = is_array($image_data) && isset($image_data['image']) ? $image_data['image'] : '../images/default_service.jpg'; // Fallback
                            ?>
                            <div class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" data-index="<?php echo $index; ?>">
                                <img src="<?php echo htmlspecialchars($thumb_image_path); ?>" alt="Thumbnail <?php echo $index + 1; ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php } ?>
        <?php // IMPORTANT NOTE: The original drawViewService function closes here (<?php } 
        ?>

        </div>
    </main>


    <?php function drawOrderDetails($orderInfo, $tagsService, $user_id, $serviceInfo) // $user_id is current logged-in user
    { ?>
        <?php
        // Ensure seller_image path is correct
        if (!empty($serviceInfo['seller_image']) && substr($serviceInfo['seller_image'], 0, 3) !== '../') {
            $serviceInfo['seller_image'] = '../' . $serviceInfo['seller_image'];
        }
        // Assume $orderInfo contains 'id', 'orderStatus', 'buyer', 'rating', 'review'
        // Assume $serviceInfo contains 'seller_id', 'title', 'price', etc.
        // Assume $user_id is the ID of the currently logged-in user.
        ?>
        <div class="service-details">
            <h1 class="service-title"><?php echo htmlspecialchars($serviceInfo['title']); ?></h1>
            <div class="service-meta">
                <div class="rating-info">
                    <span class="rating">
                        <?php
                        $rating_val = round($serviceInfo['average_rating'] * 2) / 2;
                        $fullStars = floor($rating_val);
                        $halfStar = $rating_val - $fullStars >= 0.5;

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
                        echo ' <span class="rating-value">' . ($serviceInfo['average_rating'] ? number_format($serviceInfo['average_rating'], 1) : 'Not rated') . '</span>';
                        ?>
                    </span>
                    <span class="orders">(<?php echo $serviceInfo['total_orders']; ?> orders)</span>
                </div>

                <div class="price-info">
                    <span class="price">$<?php echo number_format($serviceInfo['price'], 2); ?></span>
                    <?php if ($serviceInfo['deliverTime']): ?>
                        <span class="delivery-time"><?php echo htmlspecialchars($serviceInfo['deliverTime']); ?> days delivery</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="seller-info">
                <a href="/pages/profile.php?id=<?php echo $serviceInfo['seller_id']; ?>" class="seller-link">
                    <img src="<?php echo htmlspecialchars($serviceInfo['seller_image'] ?? '../images/default_user.png'); ?>" alt="<?php echo htmlspecialchars($serviceInfo['seller_name']); ?>">
                    <div class="seller-text">
                        <span class="seller-name"><?php echo htmlspecialchars($serviceInfo['seller_name']); ?></span>
                        <span class="seller-username">@<?php echo htmlspecialchars($serviceInfo['seller_username']); ?></span>
                    </div>
                </a>
            </div>

            <div class="service-actions">
                <?php if ($orderInfo && isset($orderInfo['orderStatus'])): ?>
                    <?php if ($orderInfo['orderStatus'] === 'DELIVERED'): ?>
                        <?php if (isset($orderInfo['buyer']) && $user_id == $orderInfo['buyer']): // Current user is the buyer 
                        ?>
                            <?php if (empty($orderInfo['rating'])): // Buyer has not yet rated this order 
                            ?>
                                <span class="order-status delivered">Order delivered. Awaiting your review.</span>
                                <form action="/controller/orderDetailsController.php" method="post" class="review-form">
                                    <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($orderInfo['id']); ?>">
                                    <label for="rating-select">Rating:</label>
                                    <select name="rating" id="rating-select" required>
                                        <option value="">Select Rating</option>
                                        <?php for ($i = 5; $i >= 1; $i--): ?>
                                            <option value="<?php echo $i; ?>"><?php echo $i; ?>★</option>
                                        <?php endfor; ?>
                                    </select>
                                    <br>
                                    <label for="review-text">Review (optional):</label>
                                    <textarea name="review" id="review-text" rows="3" maxlength="500" placeholder="Share your experience..."></textarea>
                                    <br>
                                    <button type="submit" class="review-button">Submit Review</button>
                                </form>
                            <?php else: // Buyer has already rated this order 
                            ?>
                                <span class="order-status reviewed">Order delivered. You have reviewed this order.</span>
                                <div class="existing-review">
                                    <h4>Your Review:</h4>
                                    <p>Rating: <?php echo htmlspecialchars($orderInfo['rating']); ?>★</p>
                                    <?php if (!empty($orderInfo['review'])): ?>
                                        <p><?php echo nl2br(htmlspecialchars($orderInfo['review'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        <?php else: // Current user is not the buyer (e.g., seller or admin viewing) 
                        ?>
                            <span class="order-status <?php echo !empty($orderInfo['rating']) ? 'reviewed' : 'delivered'; ?>">
                                Order delivered.
                                <?php if (!empty($orderInfo['rating'])): ?>
                                    This order has been reviewed by the buyer.
                                <?php else: ?>
                                    Awaiting review by the buyer.
                                <?php endif; ?>
                            </span>
                            <?php if (!empty($orderInfo['rating'])): // Display the review if it exists 
                            ?>
                                <div class="existing-review">
                                    <h4>Buyer's Review:</h4>
                                    <p>Rating: <?php echo htmlspecialchars($orderInfo['rating']); ?>★</p>
                                    <?php if (!empty($orderInfo['review'])): ?>
                                        <p><?php echo nl2br(htmlspecialchars($orderInfo['review'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php elseif ($orderInfo['orderStatus'] === 'REVIEWED'): // Or whatever status indicates a completed review 
                    ?>
                        <span class="order-status reviewed">Order reviewed.</span>
                        <?php if (!empty($orderInfo['rating'])): // Display the review details 
                        ?>
                            <div class="existing-review">
                                <h4>Buyer's Review:</h4>
                                <p>Rating: <?php echo htmlspecialchars($orderInfo['rating']); ?>★</p>
                                <?php if (!empty($orderInfo['review'])): ?>
                                    <p><?php echo nl2br(htmlspecialchars($orderInfo['review'])); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: // Order status is not DELIVERED or REVIEWED 
                    ?>
                        <span class="order-status">Current order status: <?php echo htmlspecialchars($orderInfo['orderStatus']); ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="order-status">Order information is not available.</span>
                <?php endif; ?>

                <?php // Refined Message Button Logic
                $message_recipient_id = null;
                $message_recipient_role = '';

                if ($orderInfo && isset($orderInfo['buyer'], $serviceInfo['seller_id'])) {
                    if ($user_id == $orderInfo['buyer']) { // If current user is the buyer
                        $message_recipient_id = $serviceInfo['seller_id'];
                        $message_recipient_role = 'Seller';
                    } elseif ($user_id == $serviceInfo['seller_id']) { // If current user is the seller
                        $message_recipient_id = $orderInfo['buyer'];
                        $message_recipient_role = 'Buyer';
                    }
                }

                if ($message_recipient_id): ?>
                    <a href="../pages/messages.php?contact_id=<?php echo $message_recipient_id; ?>" class="btn message-btn">
                        Message <?php echo htmlspecialchars($message_recipient_role); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div> <?php // service-details 
                ?>
        <?php // The closing </main> tag was here in your original code.
        // Depending on your overall page structure, it might belong here or higher up.
        // For consistency with what was provided, I'm keeping it.
        ?>
        </main>
        <script src="/js/orderCount.js"></script>
        <script>
            // Ensure orderInfo.id is available and correctly passed
            <?php if ($orderInfo && isset($orderInfo['id'])): ?>
                setupDeliveryCounter(<?= json_encode($orderInfo['id']) ?>);
            <?php endif; ?>
        </script>
    <?php } ?>