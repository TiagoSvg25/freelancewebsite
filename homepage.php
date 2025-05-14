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
        $stmt = $pdo->query('SELECT id, name FROM Categories');
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<li><a href="services.php?category=' . $row['id'] . '">' . htmlspecialchars($row['name']) . '</a></li>';
        }
        ?>
    </ul>
</nav>

<main>
    <section id="sellers">
        <h2>Top Sellers</h2>
        <div class="carousel-container">
            <button class="carousel-nav prev-btn" aria-label="Previous sellers"><i class="fas fa-chevron-left"></i></button>
            <div class="carousel-wrapper">
                <div class="sellers-carousel">
                    <?php
                    $stmt = $pdo->query('SELECT id, name, username, profileImage FROM User WHERE userStatus="seller" LIMIT 8');
                    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $img = $r['profileImage'] ?: 'images/default_user.jpg';
                        echo '<article class="carousel-item">';
                        echo   '<a href="seller-profile.php?id=' . $r['id'] . '">';
                        echo     '<img src="' . htmlspecialchars($img) . '" alt="User">';
                        echo     '<p class="name">' . htmlspecialchars($r['name']) . '</p>';
                        echo     '<p class="job">' . htmlspecialchars($r['username']) . '</p>';
                        echo   '</a>';
                        echo '</article>';
                    }
                    ?>
                </div>
            </div>
            <button class="carousel-nav next-btn" aria-label="Next sellers"><i class="fas fa-chevron-right"></i></button>
        </div>
    </section>

    <section id="services">
        <h2>Trending Services</h2>
        <div class="carousel-container">
            <button class="carousel-nav prev-btn" aria-label="Previous services"><i class="fas fa-chevron-left"></i></button>
            <div class="carousel-wrapper">
                <div class="services-carousel">
                    <?php
                    $stmt = $pdo->query("
                SELECT s.id, s.title, s.description, s.price, u.name AS seller, AVG(o.rating) AS avg_rating
                FROM Service s
                JOIN User u ON s.seller=u.id
                LEFT JOIN ServiceOrder o ON s.id=o.service
                GROUP BY s.id
                ORDER BY avg_rating DESC
                LIMIT 8
                ");
                    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $imgStmt = $pdo->prepare('SELECT image FROM ServiceImages WHERE service=:svc LIMIT 1');
                        $imgStmt->execute(['svc' => $r['id']]);
                        $img = $imgStmt->fetchColumn() ?: 'images/default_service.jpg';
                        echo '<article class="carousel-item">';
                        echo   '<a href="service.php?id=' . $r['id'] . '" class="service-card">';
                        echo     '<div class="service-image"><img src="' . htmlspecialchars($img) . '" alt="Service"></div>';
                        echo     '<div class="service-content">';
                        echo       '<h3>' . htmlspecialchars(substr($r['title'], 0, 40)) . (strlen($r['title']) > 40 ? '...' : '') . '</h3>';
                        echo       '<p class="service-meta">';
                        echo         '<span class="price">$' . htmlspecialchars(number_format($r['price'], 2)) . '</span>';
                        echo         '<span class="rating">' . ($r['avg_rating'] ? number_format($r['avg_rating'], 1) . ' ★' : 'New') . '</span>';
                        echo       '</p>';
                        echo       '<p class="service-seller">By ' . htmlspecialchars($r['seller']) . '</p>';
                        echo     '</div>';
                        echo   '</a>';
                        echo '</article>';
                    }
                    ?>
                </div>
            </div>
            <button class="carousel-nav next-btn" aria-label="Next services"><i class="fas fa-chevron-right"></i></button>
        </div>
        <div class="view-all-container">
            <a href="services.php" class="view-all-btn">View All Services</a>
        </div>
    </section>

    <section id="freelance">
        <div class="cta-background">
            <img src="icons/image1.jpg" alt="Community">
        </div>
        <div class="cta-content">
            <h2>Ready to join the community?</h2>
            <p>Check out all the available services—and if you've got skills to offer, why not become a freelancer?</p>
            <div class="cta-buttons">
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <button onclick="openAuthPopup('register')" class="cta-primary">Join Now</button>
                    <button onclick="openAuthPopup('login')" class="cta-secondary">Login</button>
                <?php else: ?>
                    <a href="services.php" class="cta-primary">Browse Services</a>
                    <?php if ($_SESSION['userStatus'] !== 'seller'): ?>
                        <a href="profile.php" class="cta-secondary">Become a Seller</a>
                    <?php else: ?>
                        <a href="newservice.php" class="cta-secondary">Create a Service</a>main > section {
                        margin: 4em auto;
                        max-width: 1200px;
                        padding: 0 2em;
                        }
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<?php echo renderFooter(); ?>
<?php echo renderAuthPopup(); ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize all carousels on the page
        initCarousel('sellers-carousel');
        initCarousel('services-carousel');

        function initCarousel(carouselClass) {
            const carousel = document.querySelector('.' + carouselClass);
            if (!carousel) return;

            const wrapper = carousel.parentElement;
            const prevBtn = wrapper.parentElement.querySelector('.prev-btn');
            const nextBtn = wrapper.parentElement.querySelector('.next-btn');
            const items = carousel.querySelectorAll('.carousel-item');

            if (items.length === 0) return;

            const itemWidth = items[0].offsetWidth + 20; // Include gap
            const visibleItems = Math.floor(wrapper.offsetWidth / itemWidth);
            let currentPosition = 0;
            let maxPosition = items.length - visibleItems;

            // Initially disable prev button
            prevBtn.disabled = true;
            prevBtn.classList.add('disabled');

            // Hide navigation if all items fit
            if (items.length <= visibleItems) {
                prevBtn.style.display = 'none';
                nextBtn.style.display = 'none';
            }

            prevBtn.addEventListener('click', function() {
                if (currentPosition > 0) {
                    currentPosition--;
                    updateCarouselPosition();
                }
            });

            nextBtn.addEventListener('click', function() {
                if (currentPosition < maxPosition) {
                    currentPosition++;
                    updateCarouselPosition();
                }
            });

            function updateCarouselPosition() {
                carousel.style.transform = `translateX(-${currentPosition * itemWidth}px)`;

                // Update button states
                prevBtn.disabled = currentPosition === 0;
                prevBtn.classList.toggle('disabled', currentPosition === 0);

                nextBtn.disabled = currentPosition >= maxPosition;
                nextBtn.classList.toggle('disabled', currentPosition >= maxPosition);
            }

            // Recalculate on window resize
            window.addEventListener('resize', function() {
                const newVisibleItems = Math.floor(wrapper.offsetWidth / itemWidth);
                maxPosition = Math.max(0, items.length - newVisibleItems);

                // Adjust position if needed
                if (currentPosition > maxPosition) {
                    currentPosition = maxPosition;
                    updateCarouselPosition();
                }

                // Hide navigation if all items fit
                if (items.length <= newVisibleItems) {
                    prevBtn.style.display = 'none';
                    nextBtn.style.display = 'none';
                } else {
                    prevBtn.style.display = 'flex';
                    nextBtn.style.display = 'flex';
                }
            });
        }
    }); <
    script >
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize all carousels on the page
            initCarousel('sellers-carousel');
            initCarousel('services-carousel');

            function initCarousel(carouselClass) {
                const carousel = document.querySelector('.' + carouselClass);
                if (!carousel) return;

                const wrapper = carousel.parentElement;
                const prevBtn = wrapper.parentElement.querySelector('.prev-btn');
                const nextBtn = wrapper.parentElement.querySelector('.next-btn');
                const items = carousel.querySelectorAll('.carousel-item');

                if (items.length === 0) return;

                const itemWidth = items[0].offsetWidth + 20; // Include gap
                const visibleItems = Math.floor(wrapper.offsetWidth / itemWidth);
                let currentPosition = 0;
                let maxPosition = items.length - visibleItems;

                // Initially disable prev button
                prevBtn.disabled = true;
                prevBtn.classList.add('disabled');

                // Hide navigation if all items fit
                if (items.length <= visibleItems) {
                    prevBtn.style.display = 'none';
                    nextBtn.style.display = 'none';
                }

                prevBtn.addEventListener('click', function() {
                    if (currentPosition > 0) {
                        currentPosition--;
                        updateCarouselPosition();
                    }
                });

                nextBtn.addEventListener('click', function() {
                    if (currentPosition < maxPosition) {
                        currentPosition++;
                        updateCarouselPosition();
                    }
                });

                function updateCarouselPosition() {
                    carousel.style.transform = `translateX(-${currentPosition * itemWidth}px)`;

                    // Update button states
                    prevBtn.disabled = currentPosition === 0;
                    prevBtn.classList.toggle('disabled', currentPosition === 0);

                    nextBtn.disabled = currentPosition >= maxPosition;
                    nextBtn.classList.toggle('disabled', currentPosition >= maxPosition);
                }

                // Recalculate on window resize
                window.addEventListener('resize', function() {
                    const newVisibleItems = Math.floor(wrapper.offsetWidth / itemWidth);
                    maxPosition = Math.max(0, items.length - newVisibleItems);

                    // Adjust position if needed
                    if (currentPosition > maxPosition) {
                        currentPosition = maxPosition;
                        updateCarouselPosition();
                    }

                    // Hide navigation if all items fit
                    if (items.length <= newVisibleItems) {
                        prevBtn.style.display = 'none';
                        nextBtn.style.display = 'none';
                    } else {
                        prevBtn.style.display = 'flex';
                        nextBtn.style.display = 'flex';
                    }
                });
            }
        });

    document.addEventListener('DOMContentLoaded', function() {
        // Initialize all carousels on the page
        initCarousel('sellers-carousel');
        initCarousel('services-carousel');

        function initCarousel(carouselClass) {
            const carousel = document.querySelector('.' + carouselClass);
            if (!carousel) return;

            const wrapper = carousel.parentElement;
            const prevBtn = wrapper.parentElement.querySelector('.prev-btn');
            const nextBtn = wrapper.parentElement.querySelector('.next-btn');
            const items = carousel.querySelectorAll('.carousel-item');

            if (items.length === 0) return;

            const itemWidth = items[0].offsetWidth + 20; // Include gap
            const visibleItems = Math.floor(wrapper.offsetWidth / itemWidth);
            let currentPosition = 0;
            let maxPosition = items.length - visibleItems;

            // Initially disable prev button
            prevBtn.disabled = true;
            prevBtn.classList.add('disabled');

            // Hide navigation if all items fit
            if (items.length <= visibleItems) {
                prevBtn.style.display = 'none';
                nextBtn.style.display = 'none';
            }

            prevBtn.addEventListener('click', function() {
                if (currentPosition > 0) {
                    currentPosition--;
                    updateCarouselPosition();
                }
            });

            nextBtn.addEventListener('click', function() {
                if (currentPosition < maxPosition) {
                    currentPosition++;
                    updateCarouselPosition();
                }
            });

            function updateCarouselPosition() {
                carousel.style.transform = `translateX(-${currentPosition * itemWidth}px)`;

                // Update button states
                prevBtn.disabled = currentPosition === 0;
                prevBtn.classList.toggle('disabled', currentPosition === 0);

                nextBtn.disabled = currentPosition >= maxPosition;
                nextBtn.classList.toggle('disabled', currentPosition >= maxPosition);
            }

            // Recalculate on window resize
            window.addEventListener('resize', function() {
                const newVisibleItems = Math.floor(wrapper.offsetWidth / itemWidth);
                maxPosition = Math.max(0, items.length - newVisibleItems);

                // Adjust position if needed
                if (currentPosition > maxPosition) {
                    currentPosition = maxPosition;
                    updateCarouselPosition();
                }

                // Hide navigation if all items fit
                if (items.length <= newVisibleItems) {
                    prevBtn.style.display = 'none';
                    nextBtn.style.display = 'none';
                } else {
                    prevBtn.style.display = 'flex';
                    nextBtn.style.display = 'flex';
                }
            });
        }
    });
</script
</script>


</body>

</html>