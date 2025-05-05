<?php 
    declare(strict_types=1);
    require_once(__DIR__ . '/../model/authenticationClass.php');
?>

<?php function drawNavCategories() { ?>
    <nav>
        <h2>Popular Categories</h2>
        <ul id="category">
            <li><img src="../icons/techicon.png" alt="icon_tech" width="35"><p>Technology & Development</p></li>
            <li><img src="../icons/creativity_icon.png" alt="icon_creative" width="35"><p>Criatividade e Design</p></li>
            <li><img src="../icons/musics.png" alt="icon_music" width="35"><p>Áudio e Música</p></li>
            <li><img src="../icons/adm_icon.png" alt="icon_adm" width="35"><p>Administração & Suporte</p></li>
            <li><img src="../icons/cameraicons.png" alt="icon_cameras" width="35"><p>Vídeo & Fotografia</p></li>
            <li><img src="../icons/financeicon.png" alt="icon_finance" width="35"><p>Negócios & Finanças</p></li>
            <li><img src="../icons/wellicon.png" alt="icon_well" width="35"><p>Saúde, Bem-estar & Estilo de Vida</p></li>
            <li><img src="../icons/artsicon.png" alt="icon_arts" width="35"><p>Artes & Cultura</p></li>
        </ul>
    </nav>
<?php } ?>


<?php function drawSellers() { ?>
<main>
<section id="sellers">
    <header><h2>Top Sellers</h2></header>
    <article><img src="../images/62.jpg" alt="user"><div><p class="name">John Walker</p><p class="job">placeholder</p></div></article>
    <article><img src="../images/user1.jpg" alt="user1"><div><p class="name">John Walker</p><p class="job">placeholder</p></div></article>
    <article><img src="../images/user2.png" alt="user2"><div><p class="name">John Walker</p><p class="job">placeholder</p></div></article>
</section>
<?php } ?>

<?php function drawServices() { ?>
<section id="services">
    <header><h2>Trending Services</h2></header>

    <?php for ($i = 0; $i < 3; $i++): ?>
    <article>
        <img src="../images/art.jpg" alt="service">
        <div id="information">
            <img src="../icons/profile.png">
            <p>name</p>
        </div>
        <p>Description</p>
        <div class="money">
            <p>Rating</p>
            <p>Price</p>
        </div>
    </article>
    <?php endfor; ?>
</section>
<?php } ?>


<?php function drawCommunity() { ?>
<section id="freelance">
    <img src="icons/image1.jpg" alt="Community">
    <aside class="cta-content">
        <h2>ty?</h2>
        <p>Check out all the available services—and if you've got skills to offer, why not become a freelancer?</p>
        <button onclick="openAuthPopup('register')">Join Now</button>
    </aside>
</section>
</main>
<script src="../javascript/authPopup.js"></script>
<?php } ?>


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
          <input type="password" name="password" placeholder="Password" required>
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
<?php } ?>






