<?php
session_start();
require_once "database/db.php";

// If your uploads exceed 8MB, increase these in php.ini:
// upload_max_filesize = 20M
// post_max_size       = 20M

// Ensure user is logged in and is a seller
if (!isset($_SESSION['user_id']) || ($_SESSION['userStatus'] ?? '') !== 'seller') {
    header("Location: index.php");
    exit;
}

$userId       = $_SESSION['user_id'];
$username     = $_SESSION['username']    ?? '';
$profileImage = $_SESSION['profileImage'] ?? 'images/default_user.jpg';

// Fetch categories and tags
$categories = $pdo->query("SELECT * FROM Categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$tags       = $pdo->query("
    SELECT t.*, c.name AS category_name
    FROM Tags t
    LEFT JOIN Categories c ON t.category = c.id
    ORDER BY c.name, t.name
")->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

// Handle form submission only if PHP accepted the POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Detect if entire POST was dropped due to size
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        $errors[] = "Upload failed: total size exceeds server limit.";
    } else {
        // Gather inputs safely
        $title        = trim($_POST['title']       ?? '');
        $description  = trim($_POST['description'] ?? '');
        $price        = $_POST['price']    !== null ? floatval($_POST['price']) : null;
        $categoryId   = $_POST['category'] !== null ? intval($_POST['category']) : null;
        $deliverTime  = $_POST['deliverTime'] !== null ? intval($_POST['deliverTime']) : null;
        $selectedTags = $_POST['tags'] ?? [];

        // Validate required fields
        if ($title === '') {
            $errors[] = "Title is required.";
        }
        if ($description === '') {
            $errors[] = "Description is required.";
        }
        if ($price === null || $price < 0) {
            $errors[] = "Price must be a non-negative number.";
        }
        if ($deliverTime === null || $deliverTime < 1) {
            $errors[] = "Delivery Time must be at least 1 day.";
        }

        // Validate category
        $validCatIds = array_column($categories, 'id');
        if (!in_array($categoryId, $validCatIds, true)) {
            $errors[] = "Please select a valid category.";
        }

        // If no validation errors, insert into DB
        if (empty($errors)) {
            $stmt = $pdo->prepare("
                INSERT INTO Service (seller, title, description, price, category, deliverTime)
                VALUES (:seller, :title, :description, :price, :category, :deliverTime)
            ");
            $stmt->execute([
                'seller'      => $userId,
                'title'       => $title,
                'description' => $description,
                'price'       => $price,
                'category'    => $categoryId,
                'deliverTime' => $deliverTime,
            ]);
            $serviceId = $pdo->lastInsertId();

            // Insert tags
            if (!empty($selectedTags)) {
                $tagStmt = $pdo->prepare("INSERT INTO ServiceTags (service, tag) VALUES (:service, :tag)");
                foreach ($selectedTags as $tagId) {
                    $tagStmt->execute(['service' => $serviceId, 'tag' => intval($tagId)]);
                }
            }

            // Handle image uploads
            if (!empty($_FILES['images']['name'][0])) {
                $uploadDir = __DIR__ . '/uploads/services/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $imgStmt = $pdo->prepare("INSERT INTO ServiceImages (service, image) VALUES (:service, :image)");

                foreach ($_FILES['images']['tmp_name'] as $i => $tmpName) {
                    if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                        continue;
                    }
                    $origName = basename($_FILES['images']['name'][$i]);
                    $ext      = pathinfo($origName, PATHINFO_EXTENSION);
                    $newName  = uniqid('img_', true) . '.' . $ext;
                    $target   = $uploadDir . $newName;

                    if (move_uploaded_file($tmpName, $target)) {
                        $relative = 'uploads/services/' . $newName;
                        $imgStmt->execute(['service' => $serviceId, 'image' => $relative]);
                    }
                }
            }

            header("Location: profile.php?service_created=true");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Create New Service | Freelance</title>
    <link rel="icon" href="images/Captura de ecrã 2025-04-16 174318.png">
    <link rel="stylesheet" href="css/style.css"><!-- your existing -->
    <link rel="stylesheet" href="css/newservice.css"><!-- scoped form CSS -->
</head>

<body>
    <!-- Top Bar -->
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
                        <img src="<?php echo htmlspecialchars($profileImage); ?>" alt="Avatar">
                        <span><?php echo htmlspecialchars($username); ?></span>
                    </div>
                    <ul class="dropdown-menu">
                        <li><a href="profile.php">Profile</a></li>
                        <li><a href="logout.php" class="logout">Logout</a></li>
                    </ul>
                </li>
            </ul>
        </nav>
    </header>

    <div class="new-service-container">
        <h2>Create a New Service</h2>

        <!-- Display errors -->
        <?php if (!empty($errors)): ?>
            <div class="alert error">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form id="serviceForm" method="post" enctype="multipart/form-data">
            <!-- Must come before file input to enforce on the client -->
            <input type="hidden" name="MAX_FILE_SIZE" value="20971520">

            <!-- Service Title -->
            <label for="title">Service Title</label>
            <input
                type="text" id="title" name="title"
                value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                required>

            <!-- Description -->
            <label for="description">Description</label>
            <textarea
                id="description" name="description" rows="5"
                required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>

            <!-- Price -->
            <label for="price">Price (€)</label>
            <input
                type="number" id="price" name="price" step="0.01"
                value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>"
                required>

            <!-- Delivery Time -->
            <label for="deliverTime">Delivery Time (days)</label>
            <input
                type="number" id="deliverTime" name="deliverTime" min="1"
                value="<?php echo htmlspecialchars($_POST['deliverTime'] ?? ''); ?>"
                required>

            <!-- Category -->
            <label for="category">Category</label>
            <select id="category" name="category" required>
                <option value="" disabled <?php echo empty($_POST['category']) ? 'selected' : ''; ?>>
                    Select a category
                </option>
                <?php foreach ($categories as $c): ?>
                    <option
                        value="<?php echo $c['id']; ?>"
                        <?php echo (isset($_POST['category']) && $_POST['category'] == $c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                <?php endforeach; ?>
            </select>

            <!-- Tags -->
            <label>Tags (optional)</label>
            <div class="tag-checkboxes">
                <?php foreach ($tags as $t): ?>
                    <div>
                        <input
                            type="checkbox"
                            id="tag-<?php echo $t['id']; ?>"
                            name="tags[]"
                            value="<?php echo $t['id']; ?>"
                            <?php echo in_array($t['id'], $_POST['tags'] ?? [], true) ? 'checked' : ''; ?>>
                        <label for="tag-<?php echo $t['id']; ?>">
                            <?php echo htmlspecialchars($t['name']); ?>
                            (<?php echo htmlspecialchars($t['category_name']); ?>)
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Image Drop Area -->
            <label>Upload Images</label>
            <div class="drop-area" id="drop-area">
                <p id="drop-text">Drag &amp; drop images here or click to upload</p>
                <input
                    type="file" id="images" name="images[]"
                    multiple accept="image/*">
                <div id="preview"></div>
            </div>

            <!-- Submit -->
            <div class="form-actions">
                <button type="submit">Create Service</button>
            </div>
        </form>
    </div>

    <script>
        let filesArray = [];
        const dropArea = document.getElementById('drop-area');
        const input = document.getElementById('images');
        const preview = document.getElementById('preview');
        const dropText = document.getElementById('drop-text');

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(ev => {
            dropArea.addEventListener(ev, e => {
                e.preventDefault();
                e.stopPropagation();
                dropArea.classList[(ev === 'dragenter' || ev === 'dragover') ? 'add' : 'remove']('hover');
            });
        });

        dropArea.addEventListener('drop', e => handleFiles(e.dataTransfer.files));

        // Only open selector if clicking outside of a remove-btn
        dropArea.addEventListener('click', e => {
            if (!e.target.classList.contains('remove-btn')) {
                input.click();
            }
        });
        input.addEventListener('change', () => handleFiles(input.files));

        function handleFiles(files) {
            for (const f of files) {
                if (!filesArray.some(x => x.name === f.name && x.size === f.size)) {
                    filesArray.push(f);
                }
            }
            updatePreview();
            updateInputFiles();
        }

        function updatePreview() {
            preview.innerHTML = '';
            dropText.style.display = filesArray.length ? 'none' : 'block';
            filesArray.forEach((file, idx) => {
                const reader = new FileReader();
                reader.onload = e => {
                    const thumb = document.createElement('div');
                    thumb.className = 'thumb';
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'remove-btn';
                    btn.innerHTML = '&times;';
                    btn.onclick = () => {
                        filesArray.splice(idx, 1);
                        updatePreview();
                        updateInputFiles();
                    };
                    thumb.append(img, btn);
                    preview.appendChild(thumb);
                };
                reader.readAsDataURL(file);
            });
        }

        function updateInputFiles() {
            const dt = new DataTransfer();
            filesArray.forEach(f => dt.items.add(f));
            input.files = dt.files;
        }
    </script>
</body>

</html>