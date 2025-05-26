<?php 
    declare(strict_types=1);
    require_once(__DIR__ . '/../model/authenticationClass.php');
?>

<?php function drawNavCategories($categories,$logged) { ?>

    <nav>
        <h2>Popular Categories</h2>
        <ul id="category">
            <?php foreach ($categories as $category): ?>
              <li>
                <a href="..."
                onclick="handleClick('login', <?php echo $logged ? 'true' : 'false'; ?>, '../pages/filter.php?category=<?php echo $category['id']; ?>', event)"
                class="link-categories">
                  <?php echo htmlspecialchars($category['name']); ?>
                </a>
              </li>  
            <?php endforeach ?>
        </ul>
    </nav>
<?php } ?>


<?php function drawSellers($topsellers,$logged){ ?>
<main>
  <section id="sellers">
    <header>
      <h2>Top Sellers</h2>
    </header>
    <div class="scrollable">
      <?php if (empty($topsellers) || !is_array($topsellers)): ?>
        <p>No Sellers</p>
      <?php else: ?>
        <?php foreach ($topsellers as $seller): ?>
          <a href="..." class="seller" onclick="handleClick('login', <?php echo $logged ? 'true' : 'false'; ?>, '../pages/profile.php', event)">
            <img class="profile_pic" src="<?php echo htmlspecialchars($seller['profileImage'] ?: '/images/default_profile.jpg'); ?>" alt="user">
            <div class="information">
              <div class="sellerName">
                <p><?php echo htmlspecialchars($seller['username'] ?? 'Unknown'); ?></p>
              </div>
              <div class="sellerRating">
                <p>Rating: <?php echo isset($seller['rating']) ? number_format($seller['rating'], 1) : 'No rating'; ?></p>
              </div>
            </div>
          </a>
        <?php endforeach ?>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php } ?>


<?php 
function drawServices($popularServices,$database,$logged) { ?>
<div class="profile-content">
    <section class="services-section">
        <?php if (empty($popularServices)): ?>
            <p class="no-data">No Services</p>
        <?php else: ?>
            <div class="service-cards">
                <?php foreach ($popularServices as $popularService): ?>
                    <div class="service-card">
                        <a href="..." onclick="handleClick('login', <?php echo $logged ? 'true' : 'false'; ?>, '../pages/service.php?id=<?php echo $popularService['id']; ?>', event)" class="service-card-link" aria-label="View <?php echo htmlspecialchars($popularService['title']); ?>"></a>
                        <?php
                            $imgStmt = $database->prepare('SELECT image FROM ServiceImages WHERE service=:svc LIMIT 1');
                            $imgStmt->execute(['svc' => $popularService['id']]);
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
                                <h3><?php echo htmlspecialchars($popularService['title']); ?></h3>
                                <p class="service-description"><?php echo htmlspecialchars($popularService['description']); ?></p>
                                
                                <div class="service-meta">
                                    <p class="price">$<?php echo htmlspecialchars(number_format($popularService['price'], 2)); ?></p>
                                    <p class="rating">
                                        <?php echo $popularService['average_rating'] ? number_format($popularService['average_rating'], 1) . ' ★' : 'Not rated'; ?>
                                        (<?php echo $popularService['total_orders']; ?> orders)
                                    </p>
                                </div>
                                
                                <div class="service-actions">
                                    <a href="..."  onclick="handleClick('login', <?php echo $logged ? 'true' : 'false'; ?>, '../pages/service.php?id=<?php echo $popularService['id']; ?>', event)" class="btn view-btn">View</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>  
            <?php endif; ?>
    </section>
</div>
<script src="/js/filter.js"></script>
</main>
<?php 
} 
?>


<?php function drawPopup() { ?>
<div id="authPopup">
  <div class="popup-content">
    <div id="loginPopup">
      <div class="image-container">
        <img src="../images/freelances.jpg" alt="freelance">
      </div>

      <div id="loginForm" class="form-wrapper active">
        <h3>Login</h3>
        <form action="../controller/loginController.php" method="post">
          <input type="text" name="username" placeholder="Username" required>
          <span class="error-message" id="username-error"></span>
          
          <input type="password" name="password" placeholder="Password" required>
          <span class="error-message" id="password-error"></span>
          <button type="submit">Login</button>
        </form>
        <p>Don't have an account? <a href="#" onclick="showAuthForm('register')">Register here</a></p>
      </div>

      <div id="registerForm" class="form-wrapper">
        <h3>Register</h3>
        <form action="../controller/registerController.php" method="post">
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
      </div>
    </div>
</div>
</div>
<script src="/js/"></script>
<script src="/js/authPopup.js"></script>
<?php } ?>






