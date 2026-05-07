<?php
require_once __DIR__ . '/../config/database.php';

// Get Optional Category Filter (ID or Slug)
$cat_id = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$cat_slug = isset($_GET['category']) ? $_GET['category'] : '';
$cat_name = '';

if (!empty($cat_slug)) {
    try {
        $stmt_cat = $pdo->prepare("SELECT id, name FROM categories WHERE slug = ?");
        $stmt_cat->execute([$cat_slug]);
        $row_cat = $stmt_cat->fetch();
        if ($row_cat) {
            $cat_id = $row_cat['id'];
            $cat_name = $row_cat['name'];
        }
    } catch(PDOException $e) {}
} elseif ($cat_id > 0) {
    try {
        $stmt_cat = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
        $stmt_cat->execute([$cat_id]);
        $row_cat = $stmt_cat->fetch();
        if ($row_cat) {
            $cat_name = $row_cat['name'];
        }
    } catch(PDOException $e) {}
}

// Build Dynamic Breadcrumbs
$breadcrumbs = [
    ['text' => 'Home', 'url' => 'index.php']
];

if ($cat_id > 0 && !empty($cat_name)) {
    $breadcrumbs[] = ['text' => 'Shop', 'url' => 'shop.php'];
    $breadcrumbs[] = ['text' => $cat_name, 'current' => true];
} else {
    $breadcrumbs[] = ['text' => 'Shop', 'current' => true];
}

include_once __DIR__ . '/../views/layouts/header.php';

// Fetch Dynamic Products
try {
    $sql = "
        SELECT p.*, 
        (SELECT MIN(price) FROM product_variations WHERE product_id = p.id) as min_price 
        FROM products p 
        WHERE p.status = 1 
    ";
    
    if ($cat_id > 0) {
        $sql .= " AND p.category_id = :cat_id ";
    }
    
    $sql .= " ORDER BY p.created_at DESC ";
    
    $stmt = $pdo->prepare($sql);
    if ($cat_id > 0) {
        $stmt->bindParam(':cat_id', $cat_id, PDO::PARAM_INT);
    }
    $stmt->execute();
    $db_products = $stmt->fetchAll();
} catch(PDOException $e) {
    $db_products = [];
}
?>

<div class="shop-page">
    <div class="container">
        <div class="shop-container">
            <!-- Main Content Area -->
            <div class="shop-main">
                <div class="shop-header">
                    <div class="shop-results-info">
                        Showing 1–<?php echo count($db_products); ?> of <?php echo count($db_products); ?> results
                    </div>
                    
                    <div class="shop-controls">
                        <div class="view-switcher">
                            <button class="view-btn active" data-view="grid" title="Grid View">
                                <i class="fa-solid fa-table-cells"></i>
                            </button>
                            <button class="view-btn" data-view="list" title="List View">
                                <i class="fa-solid fa-list"></i>
                            </button>
                        </div>
                        
                        <select class="shop-sort-select">
                            <option value="default">Default sorting</option>
                            <option value="popularity">Sort by popularity</option>
                            <option value="rating">Sort by average rating</option>
                            <option value="latest">Sort by latest</option>
                            <option value="price">Sort by price: low to high</option>
                            <option value="price-desc">Sort by price: high to low</option>
                        </select>
                    </div>
                </div>

                <div class="shop-grid" id="shop-container">
                    <?php if(empty($db_products)): ?>
                        <p style="padding: 20px; font-weight: 600; color: var(--text-light);">No products found in this category.</p>
                    <?php else: ?>
                        <?php foreach ($db_products as $index => $p): ?>
                        <div class="product-item">
                            <!-- Featured Badge for first few items for demo -->
                            <?php if($index % 3 == 0): ?>
                                <div class="featured-badge">Featured</div>
                            <?php endif; ?>

                            <?php 
                                $img = $p['image_url'] ?? '';
                                if (strpos($img, '/public/') === 0) { $img = substr($img, 8); }
                            ?>
                            <a href="product/<?php echo htmlspecialchars($p['slug']); ?>/" class="item-link">
                                <div class="item-img-wrapper">
                                    <?php if(!empty($img)): ?>
                                        <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/300x300?text=No+Image" alt="No image">
                                    <?php endif; ?>
                                </div>
                            </a>
                            <div class="item-details">
                                <h3 class="item-name"><?php echo htmlspecialchars($p['name']); ?></h3>
                                <div class="item-rating">
                                    <i class="fa-solid fa-star"></i>
                                    <i class="fa-solid fa-star"></i>
                                    <i class="fa-solid fa-star"></i>
                                    <i class="fa-solid fa-star"></i>
                                    <i class="fa-solid fa-star"></i>
                                </div>
                                <div class="item-price">
                                    <?php if(!empty($p['min_price'])): ?>
                                        From $<?php echo number_format($p['min_price'], 2); ?>
                                    <?php else: ?>
                                        $0.00
                                    <?php endif; ?>
                                </div>
                                <button class="select-options-btn" onclick="window.location.href='product/<?php echo htmlspecialchars($p['slug']); ?>/'">Select options</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar Reused -->
            <?php include_once __DIR__ . '/../views/layouts/sidebar.php'; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const shopContainer = document.getElementById('shop-container');
    const viewBtns = document.querySelectorAll('.view-btn');
    
    viewBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const view = this.getAttribute('data-view');
            
            // Update buttons
            viewBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Update container
            if (view === 'list') {
                shopContainer.classList.remove('shop-grid');
                shopContainer.classList.add('shop-list');
            } else {
                shopContainer.classList.remove('shop-list');
                shopContainer.classList.add('shop-grid');
            }
        });
    });
});
</script>

<?php
include_once __DIR__ . '/../views/layouts/footer.php';
?>
