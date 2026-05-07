<?php
// Include Bootstrap for Security and Autoloading
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config/database.php';

// Fetch active products from admin panel (database)
try {
    // Auto-fix old broken image paths in database
    $pdo->exec("UPDATE products SET image_url = REPLACE(image_url, '/public/assets/', 'assets/') WHERE image_url LIKE '/public/assets/%'");
    
    $prod_stmt = $pdo->query("
        SELECT p.*, 
        (SELECT MIN(price) FROM product_variations WHERE product_id = p.id) as min_price 
        FROM products p 
        WHERE p.status = 1 
        ORDER BY p.created_at DESC 
        LIMIT 20
    ");
    $frontend_products = $prod_stmt->fetchAll();

    // Fetch categories for the navigator
    $cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC LIMIT 6");
    $frontend_categories = $cat_stmt->fetchAll();
} catch(PDOException $e) {
    $frontend_products = [];
    $frontend_categories = [];
}

include_once __DIR__ . '/../views/layouts/header.php';

?>

<main>
    <!-- Main Hero Slider & Banners -->
    <!-- Premium Hero Slider Section -->
    <section class="premium-hero-slider">
        <div class="p-hero-wrapper" id="pHeroSlider">
            <!-- Slide 1 -->
            <div class="p-slide active">
                <div class="p-hero-image">
                    <img src="https://img.freepik.com/free-photo/female-pharmacist-using-digital-tablet-pharmacy_1170-1369.jpg" alt="Online Pharmacy" loading="lazy">
                </div>
                <div class="p-hero-overlay">
                    <div class="p-hero-content">
                        <span class="p-sale-tag">Sale up to <strong>30% off</strong></span>
                        <h1 class="p-hero-title">New Pharmacy<br>Opening</h1>
                        <p class="p-hero-desc">Your trusted neighborhood pharmacy is now online! Get authentic medicines, expert health consultation, and 24/7 doorstep delivery with complete safety and care.</p>
                        <div class="p-hero-btn-wrap">
                            <a href="shop.php" class="p-hero-btn">Buy Now</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide 2 -->
            <div class="p-slide">
                <div class="p-hero-image">
                    <img src="https://img.freepik.com/free-photo/pharmacy-concept-with-pharmacist_23-2148110656.jpg" alt="24/7 Medicine" loading="lazy">
                </div>
                <!-- Content Area with Slanted Polygon Background -->
                <div class="p-hero-overlay">
                    <div class="p-hero-content">
                        <span class="p-sale-tag">Special <strong>Offers</strong></span>
                        <h1 class="p-hero-title">GET MEDICINE<br>ONLINE 24X7</h1>
                        <p class="p-hero-desc">Your Health from Cart to Door. We provide the quickest delivery and a 100% genuine product guarantee on all medicinal orders across the country.</p>
                        <div class="p-hero-btn-wrap">
                            <a href="shop.php" class="p-hero-btn">Shop Now</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slider Navigation -->
            <button class="p-slider-nav p-prev" onclick="moveSlide(-1)"><i class="fa-solid fa-angle-left"></i></button>
            <button class="p-slider-nav p-next" onclick="moveSlide(1)"><i class="fa-solid fa-angle-right"></i></button>
        </div>

        <!-- Bottom Trust Bar -->
        <div class="p-hero-trust-bar">
            <div class="container p-trust-flex">
                <div class="p-trust-item">
                    <div class="p-trust-icon"><i class="fa-solid fa-truck-fast"></i></div>
                    <div class="p-trust-info">
                        <strong>Free Shipping</strong>
                        <span>All orders over $100</span>
                    </div>
                </div>
                <div class="p-trust-item">
                    <div class="p-trust-icon"><i class="fa-solid fa-dollar-sign"></i></div>
                    <div class="p-trust-info">
                        <strong>Money Guarantee</strong>
                        <span>30 days money back</span>
                    </div>
                </div>
                <div class="p-trust-item">
                    <div class="p-trust-icon"><i class="fa-solid fa-headset"></i></div>
                    <div class="p-trust-info">
                        <strong>24/7 Online Support</strong>
                        <span>24 hours per day</span>
                    </div>
                </div>
                <div class="p-trust-item">
                    <div class="p-trust-icon"><i class="fa-solid fa-gift"></i></div>
                    <div class="p-trust-info">
                        <strong>Promotion Gift</strong>
                        <span>24 hours on day</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
        // Hero Slider Logic
        let slideIndex = 0;
        const slides = document.querySelectorAll('.p-slide');
        
        function moveSlide(n) {
            slides[slideIndex].classList.remove('active');
            slideIndex = (slideIndex + n + slides.length) % slides.length;
            slides[slideIndex].classList.add('active');
        }

        // Auto slide every 5 seconds
        setInterval(() => {
            moveSlide(1);
        }, 5000);
    </script>




    <!-- Shop By Category Section -->
    <section class="shop-category-section">
        <div class="container">
            <h2 class="cats-title">SHOP BY CATEGORIES</h2>
            
            <div class="cats-slider-wrap">
                <button class="cats-nav c-prev" onclick="scrollCats(-1)"><i class="fa-solid fa-angle-left"></i></button>
                <div class="cats-slider-track" id="cSliderGroup">
                    <?php
                    try {
                        $cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY id DESC LIMIT 15");
                        while($row = $cat_stmt->fetch()) {
                            $cat_img = !empty($row['image_url']) ? $row['image_url'] : 'https://cdn-icons-png.flaticon.com/512/822/822143.png';
                            echo '<div class="c-card-item">
                                    <a href="shop.php?cat='.$row['id'].'">
                                        <div class="c-card-img">
                                            <img src="'.$cat_img.'" alt="'.htmlspecialchars($row['name']).'" loading="lazy">
                                        </div>
                                        <span class="c-card-name">'.htmlspecialchars($row['name']).'</span>
                                    </a>
                                  </div>';
                        }
                    } catch(Exception $e) {}
                    ?>
                </div>
                <button class="cats-nav c-next" onclick="scrollCats(1)"><i class="fa-solid fa-angle-right"></i></button>
            </div>
        </div>
    </section>
    
    <script>
    function scrollCats(dir) {
        const track = document.getElementById('cSliderGroup');
        const scrollAmt = 250;
        track.scrollBy({ left: dir * scrollAmt, behavior: 'smooth' });
    }
    </script>

    <!-- Latest Products Section -->
    <section class="best-selling-section">
        <div class="container">
            <div class="section-header">
                <div class="header-title">
                    <h2>Latest Products</h2>
                    <div class="title-bar"></div>
                </div>
                <div class="slider-controls">
                    <button class="ctrl-btn prev"><i class="fa-solid fa-angle-left"></i></button>
                    <button class="ctrl-btn next"><i class="fa-solid fa-angle-right"></i></button>
                </div>
            </div>

            <div class="slider-container">
                <div class="product-slider-track" id="bestSellingTrack">
                    <?php if(!empty($frontend_products)): ?>
                        <?php foreach($frontend_products as $fp): ?>
                            <?php 
                            $img = $fp['image_url'] ?? '';
                            $img_src = 'https://placehold.co/300x300?text=No+Image';
                            if (!empty($img)) {
                                if (strpos($img, 'http') === 0) { $img_src = $img; }
                                elseif (strpos($img, '/public/') === 0) { $img_src = substr($img, 8); }
                                else { $img_src = $img; }
                            }
                            ?>
                        <div class="product-item">
                            <a href="product/<?php echo htmlspecialchars($fp['slug']); ?>/" class="item-link">
                                <div class="item-img-wrapper">
                                    <img src="<?php echo htmlspecialchars($img_src); ?>" alt="<?php echo htmlspecialchars($fp['name']); ?>" loading="lazy">
                                </div>
                            </a>
                            <div class="item-details">
                                <h3 class="item-name"><?php echo htmlspecialchars($fp['name']); ?></h3>
                                <div class="item-rating">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <i class="fa-solid fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                                <div class="item-price">
                                    <?php if(!empty($fp['min_price'])): ?>
                                        From $<?php echo number_format($fp['min_price'], 2); ?>
                                    <?php else: ?>
                                        $0.00
                                    <?php endif; ?>
                                </div>
                                <button class="select-options-btn" onclick="window.location.href='product/<?php echo htmlspecialchars($fp['slug']); ?>/'">Select options</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Best Selling Products Section -->
    <section class="best-deals-section">
        <div class="container flex-row align-start">
            <!-- Sidebar -->
            <aside class="best-deals-sidebar">
                <h3 class="deals-title">Best Selling Products</h3>
                <ul class="deals-links">
                    <li><a href="product/ambien/">Buy Ambien Online</a></li>
                    <li><a href="product/hydrocodone/">Buy Hydrocodone Online</a></li>
                    <li><a href="product/oxycodone/">Buy Oxycodone Online</a></li>
                    <li><a href="product/xanax/">Buy Xanax Online</a></li>
                    <li><a href="product/tramadol/">Tramadol Overnight</a></li>
                </ul>
            </aside>

            <!-- Product Grid -->
            <div class="best-deals-main">
                <div class="product-grid-4">
                    <?php 
                    // Fetch the 4 most recent products for Best Deals
                    try {
                        $deal_stmt = $pdo->query("SELECT p.*, (SELECT MIN(price) FROM product_variations WHERE product_id = p.id) as min_price FROM products p WHERE status = 1 ORDER BY p.created_at DESC LIMIT 4");
                        $deal_products = $deal_stmt->fetchAll();
                    } catch(Exception $e) { $deal_products = []; }

                    if(!empty($deal_products)): 
                        foreach($deal_products as $dp): 
                            $img = $dp['image_url'] ?? '';
                            $img_src = 'https://placehold.co/300x300?text=No+Image';
                            if (!empty($img)) {
                                if (strpos($img, 'http') === 0) { $img_src = $img; }
                                elseif (strpos($img, '/public/') === 0) { $img_src = substr($img, 8); }
                                else { $img_src = $img; }
                            }
                    ?>
                        <div class="product-item">
                            <a href="product/<?php echo htmlspecialchars($dp['slug']); ?>/" class="item-link">
                                <div class="item-img-wrapper">
                                    <img src="<?php echo htmlspecialchars($img_src); ?>" alt="<?php echo htmlspecialchars($dp['name']); ?>" loading="lazy">
                                </div>
                            </a>
                            <div class="item-details">
                                <h3 class="item-name"><?php echo htmlspecialchars($dp['name']); ?></h3>
                                <div class="item-rating">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <i class="fa-solid fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                                <div class="item-price">
                                    <?php if(!empty($dp['min_price'])): ?>
                                        From $<?php echo number_format($dp['min_price'], 2); ?>
                                    <?php else: ?>
                                        $0.00
                                    <?php endif; ?>
                                </div>
                                <button class="select-options-btn" onclick="window.location.href='product/<?php echo htmlspecialchars($dp['slug']); ?>/'">Select options</button>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products Section (Matching Best Selling UI) -->
    <section class="best-deals-section featured-deals-section">
        <div class="container flex-row align-start">
            <!-- Sidebar (Matching Best Selling) -->
            <aside class="best-deals-sidebar">
                <h3 class="deals-title">Featured Categories</h3>
                <ul class="deals-links">
                    <li><a href="product/ambien/">Buy Ambien Online</a></li>
                    <li><a href="product/hydrocodone/">Buy Hydrocodone Online</a></li>
                    <li><a href="product/oxycodone/">Buy Oxycodone Online</a></li>
                    <li><a href="product/xanax/">Buy Xanax Online</a></li>
                    <li><a href="product/tramadol/">Tramadol Overnight</a></li>
                </ul>
            </aside>

            <!-- Product Grid -->
            <div class="best-deals-main">
                <div class="section-header" style="margin-bottom: 20px;">
                    <div class="header-title">
                        <h2>Featured Products</h2>
                        <div class="title-bar"></div>
                    </div>
                </div>
                <div class="product-grid-4">
                    <?php 
                    // Fetch 4 random products for Featured
                    try {
                        $feat_stmt = $pdo->query("SELECT p.*, (SELECT MIN(price) FROM product_variations WHERE product_id = p.id) as min_price FROM products p WHERE status = 1 ORDER BY RAND() LIMIT 4");
                        $feat_products = $feat_stmt->fetchAll();
                    } catch(Exception $e) { $feat_products = []; }

                    if(!empty($feat_products)): 
                        foreach($feat_products as $dp): 
                            $img = $dp['image_url'] ?? '';
                            $img_src = 'https://placehold.co/300x300?text=No+Image';
                            if (!empty($img)) {
                                if (strpos($img, 'http') === 0) { $img_src = $img; }
                                elseif (strpos($img, '/public/') === 0) { $img_src = substr($img, 8); }
                                else { $img_src = $img; }
                            }
                    ?>
                        <div class="product-item">
                            <a href="product/<?php echo htmlspecialchars($dp['slug']); ?>/" class="item-link">
                                <div class="item-img-wrapper">
                                    <img src="<?php echo htmlspecialchars($img_src); ?>" alt="<?php echo htmlspecialchars($dp['name']); ?>" loading="lazy">
                                </div>
                            </a>
                            <div class="item-details">
                                <h3 class="item-name"><?php echo htmlspecialchars($dp['name']); ?></h3>
                                <div class="item-rating">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <i class="fa-solid fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                                <div class="item-price">
                                    <?php if(!empty($dp['min_price'])): ?>
                                        From $<?php echo number_format($dp['min_price'], 2); ?>
                                    <?php else: ?>
                                        $0.00
                                    <?php endif; ?>
                                </div>
                                <button class="select-options-btn" onclick="window.location.href='product/<?php echo htmlspecialchars($dp['slug']); ?>/'">Select options</button>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Latest Blog Section -->
    <section class="home-blog-section">
        <div class="container">
            <div class="section-header">
                <div class="header-title">
                    <h2>Latest Blog</h2>
                    <div class="title-bar"></div>
                </div>
                <div class="slider-controls">
                    <button class="ctrl-btn prev"><i class="fa-solid fa-angle-left"></i></button>
                    <button class="ctrl-btn next"><i class="fa-solid fa-angle-right"></i></button>
                </div>
            </div>

            <?php 
            try {
                $blog_stmt = $pdo->query("SELECT * FROM blogs WHERE status = 1 ORDER BY created_at DESC LIMIT 6");
                $home_blogs = $blog_stmt->fetchAll();
            } catch (PDOException $e) {
                $home_blogs = [];
            }
            ?>

            <div class="blog-slider-container">
                <div class="blog-slider-track" id="homeBlogTrack">
                    <?php if(!empty($home_blogs)): ?>
                        <?php foreach($home_blogs as $blog): ?>
                        <div class="home-blog-card" onclick="window.location.href='blog-detail.php?slug=<?php echo $blog['slug']; ?>'" style="cursor:pointer;">
                            <div class="blog-card-img">
                                <img src="<?php echo !empty($blog['image_url']) ? $blog['image_url'] : 'https://picsum.photos/600/350?random=' . $blog['id']; ?>" alt="Blog">
                            </div>
                            <div class="blog-card-content">
                                <h3 class="blog-card-title"><a href="blog-detail.php?slug=<?php echo $blog['slug']; ?>"><?php echo htmlspecialchars($blog['title']); ?></a></h3>
                                <p class="blog-card-excerpt"><?php echo htmlspecialchars($blog['excerpt']); ?></p>
                                <a href="blog-detail.php?slug=<?php echo $blog['slug']; ?>" class="blog-read-more">READ MORE</a>
                            </div>
                            <div class="blog-card-footer">
                                <div class="blog-date">
                                    <i class="fa-regular fa-clock"></i> <?php echo date('M d, Y', strtotime($blog['created_at'])); ?>
                                </div>
                                <div class="blog-category">
                                    <i class="fa-regular fa-folder"></i> <?php echo htmlspecialchars($blog['category']); ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align:center; padding: 40px; color: #999; font-style: italic;">No blog posts published yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

<?php
include_once __DIR__ . '/../views/layouts/footer.php';
?>


</main>
