<?php
// admin.php
session_start();
require_once "database/db.php";
require_once "header_functions.php"; // Include header functions

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['isAdmin']) || $_SESSION['isAdmin'] != 1) {
    // Redirect non-admin users
    header("Location: index.php");
    exit;
}

// Get current active tab
$activeTab = $_GET['tab'] ?? 'users';

// Fetch data based on active tab
switch ($activeTab) {
    case 'users':
        $stmt = $pdo->prepare("SELECT * FROM User ORDER BY id");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        break;

    case 'services':
        $stmt = $pdo->prepare("
            SELECT s.*, u.name as seller_name, u.username as seller_username, c.name as category_name
            FROM Service s
            LEFT JOIN User u ON s.seller = u.id
            LEFT JOIN Categories c ON s.category = c.id
            ORDER BY s.id DESC
        ");
        $stmt->execute();
        $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get a sample image for each service
        foreach ($services as &$service) {
            $imgStmt = $pdo->prepare("SELECT image FROM ServiceImages WHERE service = :id LIMIT 1");
            $imgStmt->execute(['id' => $service['id']]);
            $image = $imgStmt->fetchColumn();
            $service['image'] = $image ?: 'images/default_service.jpg';
        }
        break;

    case 'reviews':
        $stmt = $pdo->prepare("
            SELECT o.*, s.title as service_title, u.name as buyer_name, u.username as buyer_username,
                   s.id as service_id
            FROM ServiceOrder o
            JOIN Service s ON o.service = s.id
            JOIN User u ON o.buyer = u.id
            WHERE o.rating IS NOT NULL
            ORDER BY o.id DESC
        ");
        $stmt->execute();
        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
}

// Handle AJAX requests
if (isset($_POST['action'])) {
    header('Content-Type: application/json');

    switch ($_POST['action']) {
        case 'delete_user':
            if (isset($_POST['userId'])) {
                try {
                    $stmt = $pdo->prepare("DELETE FROM User WHERE id = :id");
                    $stmt->execute(['id' => $_POST['userId']]);
                    echo json_encode(['success' => true]);
                } catch (PDOException $e) {
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
            }
            exit;

        case 'promote_user':
            if (isset($_POST['userId'])) {
                try {
                    $stmt = $pdo->prepare("UPDATE User SET isAdmin = 1 WHERE id = :id");
                    $stmt->execute(['id' => $_POST['userId']]);
                    echo json_encode(['success' => true]);
                } catch (PDOException $e) {
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
            }
            exit;

        case 'delete_service':
            if (isset($_POST['serviceId'])) {
                try {
                    $stmt = $pdo->prepare("DELETE FROM Service WHERE id = :id");
                    $stmt->execute(['id' => $_POST['serviceId']]);
                    echo json_encode(['success' => true]);
                } catch (PDOException $e) {
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
            }
            exit;

        case 'delete_review':
            if (isset($_POST['reviewId'])) {
                try {
                    $stmt = $pdo->prepare("UPDATE ServiceOrder SET review = NULL WHERE id = :id");
                    $stmt->execute(['id' => $_POST['reviewId']]);
                    echo json_encode(['success' => true]);
                } catch (PDOException $e) {
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
            }
            exit;
    }
}

// Render the page header with additional CSS
echo renderPageHeader(
    'Admin Dashboard | Freelance',
    ['css/admin.css', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css']
);

// Render top bar
echo renderTopBar();
?>

<main class="admin-container">
    <div class="admin-sidebar">
        <h2>Admin Panel</h2>
        <nav class="admin-nav">
            <a href="?tab=users" class="<?php echo $activeTab === 'users' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> Users
            </a>
            <a href="?tab=services" class="<?php echo $activeTab === 'services' ? 'active' : ''; ?>">
                <i class="fas fa-briefcase"></i> Services
            </a>
            <a href="?tab=reviews" class="<?php echo $activeTab === 'reviews' ? 'active' : ''; ?>">
                <i class="fas fa-star"></i> Reviews
            </a>
        </nav>
    </div>

    <div class="admin-content">
        <?php switch ($activeTab):
            case 'users': ?>
                <div class="admin-header">
                    <h1>User Management</h1>
                    <p>Total Users: <?php echo count($users); ?></p>
                </div>

                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Profile</th>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Admin</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr data-user-id="<?php echo $user['id']; ?>">
                                    <td><?php echo $user['id']; ?></td>
                                    <td class="profile-cell">
                                        <img src="<?php echo $user['profileImage'] ?? 'images/default_user.jpg'; ?>" alt="Profile">
                                    </td>
                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['userStatus']); ?></td>
                                    <td>
                                        <?php if ($user['isAdmin']): ?>
                                            <span class="admin-badge">Admin</span>
                                        <?php else: ?>
                                            <span class="user-badge">User</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="actions-cell">
                                        <?php if (!$user['isAdmin']): ?>
                                            <button class="promote-btn" data-user-id="<?php echo $user['id']; ?>">
                                                <i class="fas fa-user-shield"></i> Promote
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <button class="delete-btn" data-user-id="<?php echo $user['id']; ?>">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php break; ?>

            <?php
            case 'services': ?>
                <div class="admin-header">
                    <h1>Service Management</h1>
                    <p>Total Services: <?php echo count($services); ?></p>
                </div>

                <div class="services-list">
                    <?php foreach ($services as $service): ?>
                        <div class="service-list-item" data-service-id="<?php echo $service['id']; ?>">
                            <div class="service-list-image">
                                <img src="<?php echo htmlspecialchars($service['image']); ?>" alt="Service Image">
                            </div>
                            <div class="service-list-info">
                                <h3><?php echo htmlspecialchars($service['title']); ?></h3>
                                <p class="service-seller">By <?php echo htmlspecialchars($service['seller_name']); ?></p>
                                <p class="service-category">
                                    <?php echo htmlspecialchars($service['category_name'] ?? 'Uncategorized'); ?>
                                </p>
                                <p class="service-price"><?php echo number_format($service['price'], 2); ?>€</p>
                            </div>
                            <div class="service-list-actions">
                                <a href="service.php?id=<?php echo $service['id']; ?>" class="view-btn">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <button class="delete-service-btn" data-service-id="<?php echo $service['id']; ?>">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php break; ?>

            <?php
            case 'reviews': ?>
                <div class="admin-header">
                    <h1>Review Management</h1>
                    <p>Total Reviews: <?php echo count($reviews); ?></p>
                </div>

                <div class="reviews-container">
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-card" data-review-id="<?php echo $review['id']; ?>">
                            <div class="review-header">
                                <div class="review-service-info">
                                    <h3>
                                        <a href="service.php?id=<?php echo $review['service_id']; ?>">
                                            <?php echo htmlspecialchars($review['service_title']); ?>
                                        </a>
                                    </h3>
                                    <p class="review-buyer">
                                        Review by <?php echo htmlspecialchars($review['buyer_name']); ?>
                                        (@<?php echo htmlspecialchars($review['buyer_username']); ?>)
                                    </p>
                                </div>
                                <div class="review-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php if ($i <= $review['rating']): ?>
                                            <i class="fas fa-star"></i>
                                        <?php else: ?>
                                            <i class="far fa-star"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                    <span class="rating-value"><?php echo $review['rating']; ?>/5</span>
                                </div>
                            </div>

                            <div class="review-content">
                                <?php if ($review['review']): ?>
                                    <p><?php echo nl2br(htmlspecialchars($review['review'])); ?></p>
                                <?php else: ?>
                                    <p class="no-review">No written review provided.</p>
                                <?php endif; ?>
                            </div>

                            <div class="review-actions">
                                <?php if ($review['review']): ?>
                                    <button class="delete-review-btn" data-review-id="<?php echo $review['id']; ?>">
                                        <i class="fas fa-trash"></i> Delete Review Text
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php break; ?>
        <?php endswitch; ?>
    </div>
</main>

<div id="confirmModal" class="modal">
    <div class="modal-content">
        <h2>Confirm Action</h2>
        <p id="confirmMessage"></p>
        <div class="modal-actions">
            <button id="confirmButton" class="confirm-btn">Confirm</button>
            <button id="cancelButton" class="cancel-btn">Cancel</button>
        </div>
    </div>
</div>

<script>
    // User Management
    document.querySelectorAll('.delete-btn').forEach(button => {
        button.addEventListener('click', function() {
            const userId = this.getAttribute('data-user-id');
            showConfirmModal(
                'Are you sure you want to delete this user? This action cannot be undone.',
                () => deleteUser(userId)
            );
        });
    });

    document.querySelectorAll('.promote-btn').forEach(button => {
        button.addEventListener('click', function() {
            const userId = this.getAttribute('data-user-id');
            showConfirmModal(
                'Are you sure you want to promote this user to Admin? They will have full access to the admin panel.',
                () => promoteUser(userId)
            );
        });
    });

    // Service Management
    document.querySelectorAll('.delete-service-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault(); // Prevent any default action
            e.stopPropagation(); // Stop the event from bubbling up
            const serviceId = this.getAttribute('data-service-id');
            showConfirmModal(
                'Are you sure you want to delete this service? This action cannot be undone.',
                () => deleteService(serviceId)
            );
        });
    });

    // Review Management
    document.querySelectorAll('.delete-review-btn').forEach(button => {
        button.addEventListener('click', function() {
            const reviewId = this.getAttribute('data-review-id');
            showConfirmModal(
                'Are you sure you want to delete this review text? The rating will remain.',
                () => deleteReview(reviewId)
            );
        });
    });

    // Confirmation Modal
    const modal = document.getElementById('confirmModal');
    const confirmMessage = document.getElementById('confirmMessage');
    const confirmButton = document.getElementById('confirmButton');
    const cancelButton = document.getElementById('cancelButton');

    function showConfirmModal(message, confirmCallback) {
        confirmMessage.textContent = message;
        modal.style.display = 'flex';

        confirmButton.onclick = () => {
            confirmCallback();
            modal.style.display = 'none';
        };

        cancelButton.onclick = () => {
            modal.style.display = 'none';
        };
    }

    // API Actions
    function deleteUser(userId) {
        fetch('admin.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=delete_user&userId=${userId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.querySelector(`tr[data-user-id="${userId}"]`).remove();
                } else {
                    alert('Error: ' + data.message);
                }
            });
    }

    function promoteUser(userId) {
        fetch('admin.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=promote_user&userId=${userId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const row = document.querySelector(`tr[data-user-id="${userId}"]`);
                    row.querySelector('td:nth-child(7)').innerHTML = '<span class="admin-badge">Admin</span>';
                    row.querySelector('.promote-btn').remove();
                } else {
                    alert('Error: ' + data.message);
                }
            });
    }

    function deleteService(serviceId) {
        fetch('admin.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=delete_service&serviceId=${serviceId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.querySelector(`.service-list-item[data-service-id="${serviceId}"]`).remove();
                } else {
                    alert('Error: ' + data.message);
                }
            });
    }

    function deleteReview(reviewId) {
        fetch('admin.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=delete_review&reviewId=${reviewId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const reviewCard = document.querySelector(`.review-card[data-review-id="${reviewId}"]`);
                    reviewCard.querySelector('.review-content').innerHTML = '<p class="no-review">No written review provided.</p>';
                    reviewCard.querySelector('.delete-review-btn').remove();
                } else {
                    alert('Error: ' + data.message);
                }
            });
    }
</script>

<?php echo renderFooter(); ?>