<?php
require_once __DIR__ . '/../config/database.php';

$breadcrumbs = [
    ['text' => 'Home', 'url' => 'index.php'],
    ['text' => 'Product Categories', 'current' => true]
];

include_once __DIR__ . '/../views/layouts/header.php';

try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll();
} catch(PDOException $e) {
    $categories = [];
}
?>

<div class="content-page">
    <div class="container">
        <div class="shop-grid">
            <?php if(!empty($categories)): ?>
                <?php foreach ($categories as $cat): ?>
                <div class="product-item">
                    <a href="product-category/<?php echo htmlspecialchars($cat['slug']); ?>/" class="item-link">
                        <div class="item-img-wrapper" style="height: 250px; display: flex; align-items: center; justify-content: center; background: #f8fafc; overflow: hidden; border-radius: 8px;">
                            <?php if(!empty($cat['image_url'])): ?>
                                <img src="<?php echo htmlspecialchars($cat['image_url']); ?>" alt="<?php echo htmlspecialchars($cat['name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <i class="fa-solid fa-pills" style="font-size: 48px; color: #cbd5e1;"></i>
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="item-details">
                        <h3 class="item-name"><?php echo htmlspecialchars($cat['name']); ?></h3>
                        <button class="select-options-btn" onclick="window.location.href='product-category/<?php echo htmlspecialchars($cat['slug']); ?>/'">View Products</button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align:center; width: 100%; color: #999; padding: 40px;">No categories found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../views/layouts/footer.php'; ?>
