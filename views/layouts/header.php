<?php
// Include Bootstrap for Security, Session, and Autoloading
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

// Calculate Cart Item Count
$cartItemCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartItemCount += $item['qty'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <base href="<?php echo APP_URL; ?>/">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Botica Modern Online Pharmacy - Your Trusted Health Store</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/checkout.css?v=<?php echo time(); ?>">

    <!-- Google Fonts: Inter with Full Weights (100-900) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100;200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .hidden-category {
            display: none;
        }
        /* Custom Scrollbar for Categories Dropdown */
        .dropdown-list::-webkit-scrollbar {
            width: 6px;
        }
        .dropdown-list::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        .dropdown-list::-webkit-scrollbar-thumb {
            background: #ccc;
            border-radius: 3px;
        }
        .dropdown-list::-webkit-scrollbar-thumb:hover {
            background: #999;
        }
    </style>
</head>
<body>
    <header>
        <!-- Top Header as per Reference Image -->
        <div class="top-header">
            <div class="container flex-between">
                <div class="top-header-info">
                    <span>Email: <span class="red-text">sales@uspspharmacy.com</span></span>
                    <span class="separator">|</span>
                    <span>Coupon: <span class="red-text">USPS25</span></span>
                    <span class="separator">|</span>
                    <span>Time: <span class="red-text">24 Hours</span></span>
                </div>
                <div class="top-header-links">
                    <a href="/contact-us">Contact Us</a>
                    <a href="/my-account">My account</a>
                </div>
            </div>
        </div>

        <!-- Middle Header: Categories & Search -->
        <div class="middle-header">
            <div class="container flex-row">
                <!-- All Categories Button -->
                <div class="categories-dropdown">
                    <button class="categories-btn">
                        <i class="fa-solid fa-bars"></i> All Categories
                    </button>
                    <div class="dropdown-menu">
                        <ul class="dropdown-list">
                            <?php
                            try {
                                $stmt_nav_cats = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
                                $cat_counter = 0;
                                while($ncat = $stmt_nav_cats->fetch()) {
                                    $cat_counter++;
                                    $class = ($cat_counter > 10) ? 'class="hidden-category"' : '';
                                    echo "<li $class><a href='product-category/".htmlspecialchars($ncat['slug'])."'>";
                                    echo htmlspecialchars($ncat['name'])."</a></li>";
                                }
                            } catch(Exception $e) {}
                            ?>
                        </ul>
                        <div class="dropdown-footer">
                            <a href="javascript:void(0);" id="load-more-cats"><i class="fa-solid fa-plus"></i> More Category</a>
                        </div>
                    </div>
                </div>

                <!-- Search Bar Group -->
                <form action="shop.php" method="GET" class="search-bar-group">
                    <input type="text" name="search" placeholder="Search Product..." class="search-input">
                    <div class="category-select-wrapper">
                        <select class="category-select" name="cat">
                            <option value="">Select Category</option>
                            <?php
                            try {
                                $stmt_search_cats = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
                                while($scat = $stmt_search_cats->fetch()) {
                                    echo "<option value='".htmlspecialchars($scat['id'])."'>".htmlspecialchars($scat['name'])."</option>";
                                }
                            } catch(Exception $e) {}
                            ?>
                        </select>
                    </div>
                    <button type="submit" class="search-btn">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Main Navigation -->
        <nav class="main-nav">
            <div class="container flex-row">
                <!-- Logo -->
                <div class="logo">
                    <a href="/">
                        <img src="assets/images/logo.jpeg" alt="Botica Modern Online Pharmacy" class="site-logo">
                    </a>
                </div>


    <!-- Nav Links (Sidebar Drawer) -->
    <div class="nav-overlay" id="nav-overlay"></div>
    <div class="nav-links-wrapper" id="nav-links-wrapper">
        <div class="sidebar-content">
            <div class="drawer-header mobile-only">
                <img src="assets/images/logo.jpeg" alt="Botica Modern Online Pharmacy" class="drawer-logo">
                <div class="drawer-actions">
                    <div class="cart-wrapper" onclick="window.location.href='cart.php'">
                        <i class="fa-solid fa-cart-shopping"></i>
                        <?php if ($cartItemCount > 0): ?>
                            <span class="cart-badge"><?php echo $cartItemCount; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <ul class="nav-links" id="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="about-us.php">About Us</a></li>
                <li><a href="shop.php">Shop</a></li>
                <li><a href="faqs.php">Faqs</a></li>
                <li><a href="blog.php">Blog</a></li>
                <li><a href="shipping-policy.php">Shipping Policy</a></li>
                <li><a href="product-category.php">Product Category</a></li>
                <li><a href="proof-of-delivery.php">Proof Of Delivery</a></li>
            </ul>
        </div>
        <div class="menu-close mobile-only" id="menu-close">
            <i class="fa-solid fa-xmark"></i>
        </div>
    </div>




                <!-- Actions -->
                <div class="nav-actions">
                    <div class="cart-wrapper" onclick="window.location.href='cart.php'">
                        <i class="fa-solid fa-cart-shopping"></i>
                        <?php if ($cartItemCount > 0): ?>
                            <span class="cart-badge"><?php echo $cartItemCount; ?></span>
                        <?php endif; ?>
                    </div>
                    <a href="shop.php" class="shop-now-btn">
                        Shop Now
                    </a>
                </div>

                <!-- Mobile Toggle -->
                <div class="mobile-toggle" id="mobile-toggle">
                    <i class="fa-solid fa-bars"></i>
                </div>
            </div>
        </nav>
    </header>
    
    <?php if(isset($breadcrumbs) && !empty($breadcrumbs)): ?>
    <div class="breadcrumbs-bar">
        <div class="container">
            <div class="breadcrumbs">
                <?php foreach($breadcrumbs as $index => $crumb): ?>
                    <?php if(isset($crumb['current']) && $crumb['current']): ?>
                        <span class="current"><?php echo htmlspecialchars($crumb['text']); ?></span>
                    <?php else: ?>
                        <a href="<?php echo htmlspecialchars($crumb['url']); ?>"><?php echo htmlspecialchars($crumb['text']); ?></a>
                        <span class="separator"><i class="fa-solid fa-chevron-right"></i></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>


    <script>
        const mobileToggle = document.getElementById('mobile-toggle');
        const menuClose = document.getElementById('menu-close');
        const navLinksWrapper = document.getElementById('nav-links-wrapper');
        const navOverlay = document.getElementById('nav-overlay');

        const toggleMenu = () => {
            navLinksWrapper.classList.toggle('active');
            navOverlay.classList.toggle('active');
            document.body.classList.toggle('no-scroll');
        };

        mobileToggle.addEventListener('click', toggleMenu);
        menuClose.addEventListener('click', toggleMenu);
        navOverlay.addEventListener('click', toggleMenu);

        // Categories Dropdown Click Toggle Logic
        const catBtn = document.querySelector('.categories-btn');
        const catDropdown = document.querySelector('.categories-dropdown');
        
        if (catBtn && catDropdown) {
            catBtn.addEventListener('click', function(e) {
                e.preventDefault(); // Prevent any default action
                e.stopPropagation(); // Stop click from bubbling to document
                catDropdown.classList.toggle('active');
            });

            // Close dropdown if clicking outside
            document.addEventListener('click', function(e) {
                if (!catDropdown.contains(e.target)) {
                    catDropdown.classList.remove('active');
                }
            });
        }

        // Load More Categories Scrollable
        const loadMoreBtn = document.getElementById('load-more-cats');
        const hiddenCats = document.querySelectorAll('.hidden-category');
        const dropdownList = document.querySelector('.dropdown-list');

        if (loadMoreBtn && dropdownList) {
            loadMoreBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation(); // Keep dropdown open
                
                hiddenCats.forEach(cat => {
                    cat.style.display = 'block';
                });
                
                dropdownList.style.maxHeight = '350px'; 
                dropdownList.style.overflowY = 'auto'; 
                
                // Smoothly scroll down a bit to reveal more categories
                setTimeout(() => {
                    dropdownList.scrollTo({
                        top: dropdownList.scrollTop + 250,
                        behavior: 'smooth'
                    });
                }, 100);
            });
        }
    </script>
</body>
</html>
