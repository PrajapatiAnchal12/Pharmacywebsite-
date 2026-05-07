<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config/database.php';
use App\Core\Security;
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

if (!empty($slug)) {
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, c.id as cat_id, c.name as category_name, b.name as brand_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN brands b ON p.brand_id = b.id 
            WHERE p.slug = ? AND p.status = 1
        ");
        $stmt->execute([$slug]);
        $product = $stmt->fetch();
        
        if ($product) {
            $breadcrumbs = [
                ['text' => 'Home', 'url' => 'index.php'],
                ['text' => $product['category_name'] ?? 'Shop', 'url' => 'shop.php?cat=' . ($product['cat_id'] ?? '')],
                ['text' => $product['name'], 'current' => true]
            ];
        }
    } catch(Exception $e) {}
}

include_once __DIR__ . '/../views/layouts/header.php';

if (empty($slug)) {
    echo "<p style='text-align:center; padding:50px;'>Product not found.</p>";
    include_once __DIR__ . '/../views/layouts/footer.php';
    exit;
}

// Fetch Product
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name, b.name as brand_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        LEFT JOIN brands b ON p.brand_id = b.id 
        WHERE p.slug = ? AND p.status = 1
    ");
    $stmt->execute([$slug]);
    $product = $stmt->fetch();
} catch(PDOException $e) { $product = null; }

if (!$product) {
    include_once __DIR__ . '/../views/layouts/header.php';
    echo "<p style='text-align:center; padding:50px;'>Product not found.</p>";
    include_once __DIR__ . '/../views/layouts/footer.php';
    exit;
}

// Fetch Variations
try {
    $var_stmt = $pdo->prepare("SELECT * FROM product_variations WHERE product_id = ? ORDER BY price ASC");
    $var_stmt->execute([$product['id']]);
    $variations = $var_stmt->fetchAll();
} catch(PDOException $e) { $variations = []; }

// Fetch Related Products (same category with random fallback)
try {
    $cat_id = $product['category_id'];
    $related_products = [];
    
    // First try same category (only if cat_id is valid)
    if (!empty($cat_id)) {
        $rel_stmt = $pdo->prepare("
            SELECT p.*, 
            (SELECT MIN(price) FROM product_variations WHERE product_id = p.id) as min_price 
            FROM products p 
            WHERE p.category_id = ? AND p.id != ? AND p.status = 1 
            LIMIT 10
        ");
        $rel_stmt->execute([$cat_id, $product['id']]);
        $related_products = $rel_stmt->fetchAll();
    }
    
    // If not enough products (less than 4), pick random ones as fallback
    if (count($related_products) < 4) {
        $exclude_ids = array_column($related_products, 'id');
        $exclude_ids[] = $product['id'];
        $placeholders = implode(',', array_fill(0, count($exclude_ids), '?'));
        
        $sql = "
            SELECT p.*, 
            (SELECT MIN(price) FROM product_variations WHERE product_id = p.id) as min_price 
            FROM products p 
            WHERE p.id NOT IN ($placeholders) AND p.status = 1 
            ORDER BY RAND() 
            LIMIT " . (10 - count($related_products));
        $fallback_stmt = $pdo->prepare($sql);
        $fallback_stmt->execute($exclude_ids);
        $fallback_items = $fallback_stmt->fetchAll();
        $related_products = array_merge($related_products, $fallback_items);
    }
} catch(PDOException $e) { $related_products = []; }

// Image path fix (Auto-detect format)
$img = $product['image_url'] ?? '';
if (strpos($img, '/public/') === 0) { $img = substr($img, 8); }

// Rating
$rating = isset($product['rating']) ? (float)$product['rating'] : 5;
$reviews_count = isset($product['total_reviews']) ? (int)$product['total_reviews'] : 0;
?>

<div class="product-detail-page">
    <div class="container">
        <div class="product-detail-flex">
            <!-- Main Content Area -->
            <div class="detail-main">
                <div class="product-overview" style="display: flex;">
                    <!-- Product Image Wrapper -->
                    <div class="product-main-img-wrapper">
                        <div class="product-main-img">
                            <?php if (!empty($img)): ?>
                                <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php else: ?>
                                <img src="https://via.placeholder.com/500x500?text=No+Image" alt="No image">
                            <?php endif; ?>
                            <div class="zoom-icon"><i class="fa-solid fa-magnifying-glass-plus"></i></div>
                        </div>
                    </div>

                    <!-- Product Short Info -->
                    <div class="product-info-text">
                        <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                        <div class="product-rating-meta">
                            <i class="fa-solid fa-star" style="color:var(--primary-color);"></i>
                            <i class="fa-solid fa-star" style="color:var(--primary-color);"></i>
                            <i class="fa-solid fa-star" style="color:var(--primary-color);"></i>
                            <i class="fa-solid fa-star" style="color:var(--primary-color);"></i>
                            <i class="fa-solid fa-star" style="color:var(--primary-color);"></i>
                            &nbsp; (<?php echo $reviews_count; ?> customer reviews) | <a href="#reviews" id="tab-reviews-link">Write a review</a>
                        </div>
                        


                        <!-- Variations Grid (MNC Style) -->
                        <?php if (!empty($variations)): ?>
                        <div class="price-variants-section">
                            <table class="variants-table">
                                <tbody>
                                    <?php foreach($variations as $v): ?>
                                    <tr>
                                        <td>
                                            <?php 
                                                $v_name = $v['variation_name'];
                                                echo htmlspecialchars(is_numeric($v_name) ? $v_name . ' Pills' : $v_name);
                                            ?>
                                        </td>
                                        <td>$<?php echo number_format($v['price'], 2); ?></td>
                                        <td>
                                            <form action="cart-actions.php?action=add" method="POST">
                                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                <input type="hidden" name="variation_id" value="<?php echo $v['id']; ?>">
                                                <input type="hidden" name="qty" value="1">
                                                <button type="submit" class="add-to-cart-btn">Add to cart</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <!-- Simple Product Add to Cart -->
                        <div class="qty-add-row" style="display:flex; gap:15px; margin-bottom:20px;">
                            <form action="cart-actions.php?action=add" method="POST" style="display:flex; gap:15px; width:100%;">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <input type="hidden" name="variation_id" value="0">
                                <div class="qty-selector" style="display:flex;">
                                    <button type="button" class="qty-btn" id="qty-minus">-</button>
                                    <input type="number" name="qty" value="1" min="1" style="width:50px; text-align:center; border:1px solid #ddd;" id="qty-input">
                                    <button type="button" class="qty-btn" id="qty-plus">+</button>
                                </div>
                                <button type="submit" class="add-to-cart-btn" style="flex:1;">Add to cart</button>
                            </form>
                        </div>
                        <?php endif; ?>

                        <!-- Meta Info List -->
                        <div class="product-meta-list">

                            <p><strong>Category:</strong> <a href="shop.php?cat=<?php echo $product['category_id'] ?? ''; ?>"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></a></p>
                            <?php if(!empty($product['brand_name'])): ?>
                                <p><strong>Brand:</strong> <a href="#"><?php echo htmlspecialchars($product['brand_name']); ?></a></p>
                            <?php endif; ?>
                            <?php if(!empty($product['tags_list'])): ?>
                                <p><strong>Tags:</strong> <?php echo htmlspecialchars($product['tags_list']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Tabs Section -->
                <div class="product-tabs" id="product-tabs">
                    <ul class="tab-nav">
                        <li class="tab-item active" data-tab="description">Description</li>
                        <li class="tab-item" data-tab="reviews">Reviews (<?php echo $reviews_count; ?>)</li>
                    </ul>
                    <div class="tab-content-wrapper">
                        <!-- Description Tab -->
                        <div class="tab-content active" id="tab-description">
                            <p><?php echo Security::autoLink(nl2br(htmlspecialchars($product['description'] ?? 'No description available for this product.'))); ?></p>
                        </div>
                        <!-- Reviews Tab -->
                        <div class="tab-content" id="tab-reviews">
                            <div class="reviews-section">
                                <h4 style="margin-bottom: 5px;">Reviews</h4>
                                <p style="color: #666; margin-bottom: 20px;">There are no reviews yet.</p>
                                
                                <div class="review-form-wrapper">
                                    <p style="font-weight: bold; margin-bottom: 5px;">Be the first to review &ldquo;<?php echo htmlspecialchars($product['name']); ?>&rdquo;</p>
                                    <p style="font-size: 13px; color: #666; margin-bottom: 15px;">Your email address will not be published. Required fields are marked *</p>
                                    
                                    <form class="review-form">
                                        <div class="rating-selector-wrapper" style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                                            <span style="font-size: 14px; font-weight: 500;">Your rating *</span>
                                            <div class="stars-input" style="color: #ccc; font-size: 14px;">
                                                <i class="fa-regular fa-star"></i>
                                                <i class="fa-regular fa-star"></i>
                                                <i class="fa-regular fa-star"></i>
                                                <i class="fa-regular fa-star"></i>
                                                <i class="fa-regular fa-star"></i>
                                            </div>
                                        </div>

                                        <div class="form-group" style="margin-bottom: 20px;">
                                            <label style="display: block; font-size: 14px; margin-bottom: 8px;">Your review *</label>
                                            <textarea rows="6" style="width: 100%; border: 1px solid #ddd; padding: 10px; outline: none; border-radius: 4px;"></textarea>
                                        </div>

                                        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                                            <div class="form-group">
                                                <label style="display: block; font-size: 14px; margin-bottom: 8px;">Name *</label>
                                                <input type="text" style="width: 100%; border: 1px solid #ddd; padding: 10px; outline: none; border-radius: 4px;">
                                            </div>
                                            <div class="form-group">
                                                <label style="display: block; font-size: 14px; margin-bottom: 8px;">Email *</label>
                                                <input type="email" style="width: 100%; border: 1px solid #ddd; padding: 10px; outline: none; border-radius: 4px;">
                                            </div>
                                        </div>

                                        <div class="form-group" style="margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                                            <input type="checkbox" id="save-info">
                                            <label for="save-info" style="font-size: 13px; color: #444;">Save my name, email, and website in this browser for the next time I comment.</label>
                                        </div>

                                        <button type="submit" class="submit-review-btn" style="background: #e31e24; color: #fff; border: none; padding: 10px 30px; border-radius: 4px; cursor: pointer; font-weight: bold;">Submit</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Related Products Section -->
                <?php if(!empty($related_products)): ?>
                <div class="related-products-section">
                    <h2 class="section-title">Related products</h2>
                    <div class="related-slider">
                        <button class="related-ctrl-btn prev"><i class="fa-solid fa-chevron-left"></i></button>
                        <div class="product-slider-track" id="relatedTrack">
                            <?php foreach($related_products as $rp): ?>
                                <?php 
                                    $rp_img = $rp['image_url'] ?? '';
                                    if (strpos($rp_img, '/public/') === 0) { $rp_img = substr($rp_img, 8); }
                                ?>
                                <div class="product-item">
                                    <div class="featured-badge">Featured</div>
                                    <a href="product/<?php echo htmlspecialchars($rp['slug']); ?>/" class="item-link">
                                        <div class="item-img-wrapper">
                                            <?php if(!empty($rp_img)): ?>
                                                <img src="<?php echo htmlspecialchars($rp_img); ?>" alt="<?php echo htmlspecialchars($rp['name']); ?>">
                                            <?php else: ?>
                                                <img src="https://via.placeholder.com/300x300?text=No+Image" alt="No image">
                                            <?php endif; ?>
                                        </div>
                                    </a>
                                    <div class="item-details">
                                        <h3 class="item-name"><?php echo htmlspecialchars($rp['name']); ?></h3>
                                    <div class="item-price">
                                        <?php if(!empty($rp['min_price'])): ?>
                                            From $<?php echo number_format($rp['min_price'], 2); ?>
                                        <?php else: ?>
                                            $0.00
                                        <?php endif; ?>
                                    </div>
                                        <button class="select-options-btn" onclick="window.location.href='product/<?php echo htmlspecialchars($rp['slug']); ?>/'">Select options</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button class="related-ctrl-btn next"><i class="fa-solid fa-chevron-right"></i></button>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="detail-sidebar">
                <?php include_once __DIR__ . '/../views/layouts/sidebar.php'; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Qty Selector
    const qtyInput = document.getElementById('qty-input');
    const minus = document.getElementById('qty-minus');
    const plus = document.getElementById('qty-plus');
    if(qtyInput && minus && plus) {
        minus.addEventListener('click', () => { if(parseInt(qtyInput.value) > 1) qtyInput.value = parseInt(qtyInput.value) - 1; });
        plus.addEventListener('click', () => { qtyInput.value = parseInt(qtyInput.value) + 1; });
    }

    // Tab Switching
    const tabs = document.querySelectorAll('.tab-item');
    const contents = document.querySelectorAll('.tab-content');
    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            contents.forEach(c => c.classList.remove('active'));
            tab.classList.add('active');
            document.getElementById('tab-' + tab.dataset.tab).classList.add('active');
        });
    });

    // Write a review link
    const reviewLink = document.getElementById('tab-reviews-link');
    if(reviewLink) {
        reviewLink.addEventListener('click', (e) => {
            e.preventDefault();
            const revTab = document.querySelector('[data-tab="reviews"]');
            if(revTab) revTab.click();
            document.getElementById('product-tabs').scrollIntoView({ behavior: 'smooth' });
        });
    }

    // Related Products Slider
    const track = document.getElementById('relatedTrack');
    const prev = document.querySelector('.related-ctrl-btn.prev');
    const next = document.querySelector('.related-ctrl-btn.next');
    if(track && prev && next) {
        let scrollPos = 0;
        next.addEventListener('click', () => {
            const firstCard = track.querySelector('.product-item');
            if(!firstCard) return;
            const scrollAmount = firstCard.offsetWidth + 20; // card width + gap
            scrollPos += scrollAmount;
            if(scrollPos > track.scrollWidth - track.clientWidth) scrollPos = track.scrollWidth - track.clientWidth;
            track.style.transform = `translateX(-${scrollPos}px)`;
        });
        prev.addEventListener('click', () => {
            const firstCard = track.querySelector('.product-item');
            if(!firstCard) return;
            const scrollAmount = firstCard.offsetWidth + 20;
            scrollPos -= scrollAmount;
            if(scrollPos < 0) scrollPos = 0;
            track.style.transform = `translateX(-${scrollPos}px)`;
        });
    }
});
</script>

<?php include_once __DIR__ . '/../views/layouts/footer.php'; ?>
