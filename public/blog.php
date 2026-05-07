<?php
require_once __DIR__ . '/../config/database.php';
include_once __DIR__ . '/../views/layouts/header.php';

try {
    $stmt = $pdo->query("SELECT * FROM blogs WHERE status = 1 ORDER BY created_at DESC");
    $blogsList = $stmt->fetchAll();
} catch (PDOException $e) {
    $blogsList = [];
}
?>

<div class="page-banner">
    <div class="container">
        <h1>Latest Blog</h1>
        <div class="breadcrumbs"><a href="index.php">Home</a> / Blog</div>
    </div>
</div>

<div class="content-page">
    <div class="container">
        <div class="blog-grid">
            <?php if(!empty($blogsList)): ?>
                <?php foreach ($blogsList as $b): ?>
                <div class="home-blog-card" onclick="window.location.href='blog-detail.php?slug=<?php echo $b['slug']; ?>'" style="cursor:pointer;">
                    <div class="blog-card-img">
                        <img src="<?php echo !empty($b['image_url']) ? $b['image_url'] : 'https://picsum.photos/600/400?random=' . $b['id']; ?>" alt="Blog">
                    </div>
                    <div class="blog-card-content">
                        <h3 class="blog-card-title"><a href="blog-detail.php?slug=<?php echo $b['slug']; ?>"><?php echo htmlspecialchars($b['title']); ?></a></h3>
                        <p class="blog-card-excerpt"><?php echo htmlspecialchars($b['excerpt']); ?></p>
                        <a href="blog-detail.php?slug=<?php echo $b['slug']; ?>" class="blog-read-more">READ MORE</a>
                    </div>
                    <div class="blog-card-footer">
                        <div class="blog-date">
                            <i class="fa-regular fa-clock"></i> <?php echo date('M d, Y', strtotime($b['created_at'])); ?>
                        </div>
                        <div class="blog-category">
                            <i class="fa-regular fa-folder"></i> <?php echo htmlspecialchars($b['category']); ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align:center; padding: 50px; color: #999;">No articles published yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../views/layouts/footer.php'; ?>
