<?php
// profile.php
session_start();
require_once "database/db.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$userId = $_SESSION['user_id'];
$userStatus = $_SESSION['userStatus'] ?? 'client';

// Handle user status toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status_submit'])) { // Changed to look for a submit button
    $newStatus = ($_POST['toggle_status'] === 'seller') ? 'seller' : 'client';


    // Update user status in database
    $statusStmt = $pdo->prepare("UPDATE User SET userStatus = :status WHERE id = :id");
    $statusStmt->execute([
        'status' => $newStatus,
        'id' => $userId
    ]);

    // Update session
    $_SESSION['userStatus'] = $newStatus;
    $userStatus = $newStatus;

    // Redirect to refresh the page with updated status
    header("Location: profile.php?status_updated=true");
    exit;
}

// Fetch user data
$stmt = $pdo->prepare("SELECT * FROM User WHERE id = :id");
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle profile update if form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'] ?? $user['name'];
    $username = $_POST['username'] ?? $user['username'];
    $email = $_POST['email'] ?? $user['email'];
    $country = $_POST['country'] ?? $user['country'];
    $phoneNumber = $_POST['phoneNumber'] ?? $user['phoneNumber'];

    // Update user info
    $updateStmt = $pdo->prepare("UPDATE User SET name = :name, username = :username, email = :email, country = :country, phoneNumber = :phoneNumber WHERE id = :id");
    $updateStmt->execute([
        'name' => $name,
        'username' => $username,
        'email' => $email,
        'country' => $country,
        'phoneNumber' => $phoneNumber,
        'id' => $userId
    ]);

    // Handle profile image upload
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/profile/';

        // Create directory if it doesn't exist
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = $userId . '_' . time() . '_' . basename($_FILES['profile_image']['name']);
        $targetFile = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $targetFile)) {
            // Optionally, delete old profile image if it exists and is not the default
            if (!empty($user['profileImage']) && $user['profileImage'] !== 'images/default_user.jpg' && file_exists($user['profileImage'])) {
                unlink($user['profileImage']);
            }

            $imageStmt = $pdo->prepare("UPDATE User SET profileImage = :image WHERE id = :id");
            $imageStmt->execute([
                'image' => $targetFile,
                'id' => $userId
            ]);
            $_SESSION['profileImage'] = $targetFile; // Update session immediately
            $user['profileImage'] = $targetFile; // Update $user array for current page display
        }
    }

    // Redirect to refresh the page with updated info
    header("Location: profile.php?updated=true");
    exit;
}

// Fetch user's services if they are a seller
$services = [];
if ($userStatus === 'seller') {
    $servicesStmt = $pdo->prepare("
        SELECT s.*, AVG(o.rating) as average_rating, COUNT(o.id) as order_count
        FROM Service s
        LEFT JOIN ServiceOrder o ON s.id = o.service
        WHERE s.seller = :seller_id
        GROUP BY s.id
    ");
    $servicesStmt->execute(['seller_id' => $userId]);
    $services = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch user's orders as a client
$ordersStmt = $pdo->prepare("
    SELECT o.*, s.title as service_title, u.name as seller_name 
    FROM ServiceOrder o
    JOIN Service s ON o.service = s.id
    JOIN User u ON s.seller = u.id
    WHERE o.buyer = :buyer_id
    ORDER BY o.id DESC
");
$ordersStmt->execute(['buyer_id' => $userId]);
$orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

// If user is a seller, also fetch orders for their services
$sellerOrders = [];
if ($userStatus === 'seller') {
    $sellerOrdersStmt = $pdo->prepare("
        SELECT o.*, s.title as service_title, u.name as buyer_name
        FROM ServiceOrder o
        JOIN Service s ON o.service = s.id
        JOIN User u ON o.buyer = u.id
        WHERE s.seller = :seller_id
        ORDER BY o.id DESC
    ");
    $sellerOrdersStmt->execute(['seller_id' => $userId]);
    $sellerOrders = $sellerOrdersStmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile | Freelance</title>
    <link rel="icon" href="images/Captura de ecrã 2025-04-16 174318.png">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/profile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body>

    <header id="TopBar">
        <h1>FreeLance</h1>
        <form action="search.php" method="get" role="search">
            <input class="searchbar" type="search" name="search" placeholder="Search…">
        </form>
        <nav class="user-nav">
            <ul id="user-controls">
                <li><a href="messages.php">Messages</a></li>
                <li class="profile-dropdown">
                    <div class="profile-icon">
                        <img src="<?php echo htmlspecialchars($user['profileImage'] ?? 'images/default_user.jpg'); ?>" alt="Avatar">
                        <span><?php echo htmlspecialchars($user['username']); ?></span>
                    </div>
                    <ul class="dropdown-menu">
                        <li><a href="profile.php">Profile</a></li>
                        <li><a href="logout.php" class="logout">Logout</a></li>
                    </ul>
                </li>
            </ul>
        </nav>
    </header>

    <main class="profile-container">
        <?php if (isset($_GET['updated']) && $_GET['updated'] === 'true'): ?>
            <div class="alert success">Profile updated successfully!</div>
        <?php endif; ?>

        <?php if (isset($_GET['status_updated']) && $_GET['status_updated'] === 'true'): ?>
            <div class="alert success">Account mode updated successfully!</div>
        <?php endif; ?>

        <div class="profile-header">
            <div class="profile-avatar">
                <img src="<?php echo htmlspecialchars($user['profileImage'] ?? 'images/default_user.jpg'); ?>" alt="Profile Picture" id="currentProfilePicDisplay">
            </div>
            <div class="profile-info">
                <h1><?php echo htmlspecialchars($user['name']); ?></h1>
                <p class="username">@<?php echo htmlspecialchars($user['username']); ?></p>

                <div class="user-status-container">
                    <form action="profile.php" method="post" id="statusToggleForm">
                        <div class="status-toggle">
                            <span class="status-label <?php echo $userStatus === 'client' ? 'active' : ''; ?>">Client</span>
                            <label class="switch">
                                <input type="hidden" name="toggle_status" id="toggle_status_value" value="<?php echo $userStatus; ?>">
                                <input type="checkbox" id="statusToggleCheckbox" <?php echo $userStatus === 'seller' ? 'checked' : ''; ?>>
                                <span class="slider round"></span>
                            </label>
                            <span class="status-label <?php echo $userStatus === 'seller' ? 'active' : ''; ?>">Seller</span>
                        </div>
                        <button type="submit" name="toggle_status_submit" id="toggleSubmitBtn" style="display:none;">Update Status</button>
                    </form>
                </div>

                <p class="user-country"><?php echo htmlspecialchars($user['country'] ?? 'No country specified'); ?></p>
                <button id="editProfileBtn" class="edit-btn main-edit-btn">Edit Profile</button>
            </div>
        </div>

        <section id="editProfileForm" class="edit-profile-form hidden">
            <h2>Edit Profile</h2>
            <form action="profile.php" method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="name">Name</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>">
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>">
                </div>
                <div class="form-group">
                    <label for="country">Country</label>
                    <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($user['country'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="phoneNumber">Phone Number</label>
                    <input type="text" id="phoneNumber" name="phoneNumber" value="<?php echo htmlspecialchars($user['phoneNumber'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="profile_image_input">Profile Image</label>
                    <div id="imageUploadBox" class="image-upload-box">
                        <img id="imagePreview" src="#" alt="Image Preview" class="image-preview hidden">
                        <div id="uploadPlaceholder" class="upload-placeholder">
                            <i class="fas fa-cloud-upload-alt upload-icon"></i>
                            <p>Drag & drop your image here, or click to select</p>
                            <span>(Recommended: Square)</span>
                        </div>
                        <input type="file" id="profile_image_input" name="profile_image" accept="image/jpeg, image/png, image/gif" class="hidden">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="update_profile" class="save-btn">Save Changes</button>
                    <button type="button" id="cancelEditBtn" class="cancel-btn">Cancel</button>
                </div>
            </form>
        </section>

        <div class="profile-content">
            <?php if ($userStatus === 'seller'): ?>
                <section class="services-section">
                    <div class="section-header">
                        <h2>My Services</h2>
                        <a href="newservice.php" class="btn">Add New Service</a>
                    </div>

                    <?php if (empty($services)): ?>
                        <p class="no-data">You haven't added any services yet.</p>
                    <?php else: ?>
                        <div class="service-cards">
                            <?php foreach ($services as $service): ?>
                                <div class="service-card">
                                    <?php
                                    $imgStmt = $pdo->prepare('SELECT image FROM ServiceImages WHERE service=:svc LIMIT 1');
                                    $imgStmt->execute(['svc' => $service['id']]);
                                    $img = $imgStmt->fetchColumn() ?: 'images/default_service.jpg';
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

                <section class="orders-section">
                    <h2>Unfinished Orders</h2>
                    <?php if (empty($sellerOrders)): ?>
                        <p class="no-data">You don't have any orders for your services yet.</p>
                    <?php else: ?>
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Service</th>
                                    <th>Buyer</th>
                                    <th>Status</th>
                                    <th>Rating</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sellerOrders as $order): ?>
                                    <tr>
                                        <td>#<?php echo $order['id']; ?></td>
                                        <td><?php echo htmlspecialchars($order['service_title']); ?></td>
                                        <td><?php echo htmlspecialchars($order['buyer_name']); ?></td>
                                        <td class="status-<?php echo strtolower(htmlspecialchars($order['orderStatus'])); ?>">
                                            <?php echo htmlspecialchars($order['orderStatus']); ?>
                                        </td>
                                        <td><?php echo $order['rating'] ? $order['rating'] . ' ★' : 'Not rated'; ?></td>
                                        <td>
                                            <a href="order.php?id=<?php echo $order['id']; ?>" class="btn view-btn">View</a>
                                            <?php if ($order['orderStatus'] === 'IN_PROGRESS'): ?>
                                                <a href="deliver-order.php?id=<?php echo $order['id']; ?>" class="btn deliver-btn">Deliver</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if ($userStatus === 'client'): ?>
                <section class="orders-section">
                    <h2>My Orders</h2>
                    <?php if (empty($orders)): ?>
                        <p class="no-data">You haven't placed any orders yet.</p>
                    <?php else: ?>
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Service</th>
                                    <th>Seller</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td>#<?php echo $order['id']; ?></td>
                                        <td><?php echo htmlspecialchars($order['service_title']); ?></td>
                                        <td><?php echo htmlspecialchars($order['seller_name']); ?></td>
                                        <td>$<?php echo number_format($order['amount'], 2); ?></td>
                                        <td class="status-<?php echo strtolower(htmlspecialchars($order['orderStatus'])); ?>">
                                            <?php echo htmlspecialchars($order['orderStatus']); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars(isset($order['order_date']) ? date("Y-m-d", strtotime($order['order_date'])) : 'N/A'); ?></td>
                                        <td>
                                            <a href="order.php?id=<?php echo $order['id']; ?>" class="btn view-btn">View</a>
                                            <?php if ($order['orderStatus'] === 'COMPLETED' && !$order['rating']): ?>
                                                <a href="rate-order.php?id=<?php echo $order['id']; ?>" class="btn rate-btn">Rate</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <h3>About us</h3>
        <p>Contact us at support@freelance.com</p>
        <p>Follow us on social media</p>
        <p>© <?php echo date("Y"); ?> Freelance Inc.</p>
    </footer>

    <script>
        // Toggle edit profile form
        const editProfileBtn = document.getElementById('editProfileBtn');
        const editProfileForm = document.getElementById('editProfileForm');
        const cancelEditBtn = document.getElementById('cancelEditBtn');

        if (editProfileBtn) {
            editProfileBtn.addEventListener('click', function() {
                editProfileForm.classList.remove('hidden');
            });
        }
        if (cancelEditBtn) {
            cancelEditBtn.addEventListener('click', function() {
                editProfileForm.classList.add('hidden');
                // Optionally reset image preview on cancel
                imagePreview.classList.add('hidden');
                uploadPlaceholder.classList.remove('hidden');
                imagePreview.src = '#';
                profileImageInput.value = ''; // Clear the file input
            });
        }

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

        // Status toggle functionality
        const statusToggleCheckbox = document.getElementById('statusToggleCheckbox');
        const toggleStatusValueInput = document.getElementById('toggle_status_value');
        const statusToggleForm = document.getElementById('statusToggleForm');
        const toggleSubmitBtn = document.getElementById('toggleSubmitBtn');


        if (statusToggleCheckbox) {
            statusToggleCheckbox.addEventListener('change', function() {
                toggleStatusValueInput.value = this.checked ? 'seller' : 'client';
                // statusToggleForm.submit(); // Or click a hidden submit button
                toggleSubmitBtn.click(); // Programmatically click the hidden submit button
            });
        }


        // --- Improved Image Upload Script ---
        const imageUploadBox = document.getElementById('imageUploadBox');
        const profileImageInput = document.getElementById('profile_image_input');
        const imagePreview = document.getElementById('imagePreview');
        const uploadPlaceholder = document.getElementById('uploadPlaceholder');
        const currentProfilePicDisplay = document.getElementById('currentProfilePicDisplay'); // For updating top avatar

        if (imageUploadBox) {
            // Trigger file input click when the box is clicked
            imageUploadBox.addEventListener('click', () => {
                profileImageInput.click();
            });

            // Prevent default drag behaviors
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                imageUploadBox.addEventListener(eventName, preventDefaults, false);
                document.body.addEventListener(eventName, preventDefaults, false); // Prevent browser opening file
            });

            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }

            // Highlight drop zone when item is dragged over
            ['dragenter', 'dragover'].forEach(eventName => {
                imageUploadBox.addEventListener(eventName, () => {
                    imageUploadBox.classList.add('drag-over');
                }, false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                imageUploadBox.addEventListener(eventName, () => {
                    imageUploadBox.classList.remove('drag-over');
                }, false);
            });

            // Handle dropped files
            imageUploadBox.addEventListener('drop', handleDrop, false);

            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;

                if (files.length) {
                    profileImageInput.files = files; // Assign to the input for form submission
                    handleFiles(files);
                }
            }

            // Handle file selection from click
            profileImageInput.addEventListener('change', function(event) {
                if (event.target.files.length) {
                    handleFiles(event.target.files);
                }
            });

            function handleFiles(files) {
                const file = files[0];
                if (file && file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        imagePreview.src = e.target.result;
                        imagePreview.classList.remove('hidden');
                        uploadPlaceholder.classList.add('hidden');

                        // Also update the main profile picture display in real-time if desired
                        if (currentProfilePicDisplay) {
                            // currentProfilePicDisplay.src = e.target.result; // Uncomment if you want this behavior
                        }
                    }
                    reader.readAsDataURL(file);
                } else {
                    // Handle non-image file or clear preview if needed
                    alert("Please select an image file (jpeg, png, gif).");
                    imagePreview.classList.add('hidden');
                    uploadPlaceholder.classList.remove('hidden');
                    imagePreview.src = '#';
                    profileImageInput.value = ''; // Clear the file input
                }
            }
        }
    </script>

</body>

</html>