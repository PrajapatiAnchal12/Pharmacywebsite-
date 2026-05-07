<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config/database.php';
use App\Core\Security;

// Fetch the specific blog post by slug
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$blog = null;

if (!empty($slug)) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM blogs WHERE slug = ? AND status = 1 LIMIT 1");
        $stmt->execute([$slug]);
        $blog = $stmt->fetch();
    } catch (PDOException $e) {
        $blog = null;
    }
}

// Redirect if not found
if (!$blog) {
    header("Location: blog.php");
    exit;
}

include_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Blog Details</h1>
        <div class="breadcrumbs"><a href="index.php">Home</a> / <a href="blog.php">Blog</a> / <?php echo htmlspecialchars($blog['title']); ?></div>
    </div>
</div>

<div class="content-page blog-detail-page">
    <div class="container">
        <div class="blog-detail-layout">
            
            <!-- Main Content Area -->
            <div class="blog-detail-main">
                
                <!-- Blog Hero Image -->
                <div class="blog-hero">
                    <img src="<?php echo !empty($blog['image_url']) ? $blog['image_url'] : 'https://picsum.photos/1200/600?random=' . $blog['id']; ?>" alt="<?php echo htmlspecialchars($blog['title']); ?>">
                </div>
                
                <!-- Blog Content Wrapper -->
                <div class="blog-content-wrapper">
                    <div class="blog-tags">
                        <span class="tag"><?php echo htmlspecialchars($blog['category']); ?></span>
                    </div>

                    <h1 class="blog-title"><?php echo htmlspecialchars($blog['title']); ?></h1>
                    <div class="title-separator"></div>
                    
                    <div class="blog-full-content">
                        <?php echo Security::autoLink(nl2br($blog['content'])); ?>
                    </div>
                </div>

                <div class="blog-footer-separator"></div>

                <!-- Related Posts -->
                <div class="related-posts-section">
                    <h3>Related posts</h3>
                    <div class="related-posts-grid">
                        <?php
                        try {
                            // Find posts in same category, excluding current one
                            $rel_stmt = $pdo->prepare("SELECT * FROM blogs WHERE category = ? AND id != ? AND status = 1 ORDER BY created_at DESC LIMIT 6");
                            $rel_stmt->execute([$blog['category'], $blog['id']]);
                            $relatedPosts = $rel_stmt->fetchAll();
                            
                            // fallback if no related found: show latest random posts
                            if(empty($relatedPosts)) {
                                $rel_stmt = $pdo->prepare("SELECT * FROM blogs WHERE id != ? AND status = 1 ORDER BY RAND() LIMIT 4");
                                $rel_stmt->execute([$blog['id']]);
                                $relatedPosts = $rel_stmt->fetchAll();
                            }
                        } catch (PDOException $e) {
                            $relatedPosts = [];
                        }
                        ?>

                        <?php if(!empty($relatedPosts)): ?>
                            <?php foreach($relatedPosts as $rp): ?>
                            <div class="related-post-card">
                                <div class="rp-card-img">
                                    <a href="blog-detail.php?slug=<?php echo $rp['slug']; ?>">
                                        <img src="<?php echo !empty($rp['image_url']) ? $rp['image_url'] : 'https://picsum.photos/150/150?random=' . $rp['id']; ?>" alt="Related">
                                    </a>
                                </div>
                                <div class="rp-card-info">
                                    <h4><a href="blog-detail.php?slug=<?php echo $rp['slug']; ?>"><?php echo htmlspecialchars($rp['title']); ?></a></h4>
                                    <span class="rp-date"><?php echo date('M d, Y', strtotime($rp['created_at'])); ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color:#999; font-size:14px;">No other articles found yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="blog-footer-separator"></div>

                <!-- Comment Form Section -->
                <div class="reply-section">
                    <h3>Leave a Reply</h3>
                    <p class="reply-notes">Your email address will not be published. Required fields are marked *</p>

                    <form action="#" class="reply-form">
                        <div class="form-row">
                            <textarea name="comment" placeholder="Comment" rows="6"></textarea>
                        </div>
                        <div class="form-row">
                            <input type="text" name="name" placeholder="Name*">
                        </div>
                        <div class="form-row">
                            <input type="email" name="email" placeholder="Email*">
                        </div>
                        <div class="form-row">
                            <input type="text" name="website" placeholder="Website">
                        </div>
                        <div class="form-row checkbox-row">
                            <input type="checkbox" id="save-info">
                            <label for="save-info">Save my name, email, and website in this browser for the next time I comment.</label>
                        </div>
                        


                        <button type="submit" class="post-comment-btn">Post comment</button>
                    </form>
                </div>
            </div> <!-- End Main Content -->

            <!-- Sidebar -->
            <aside class="blog-sidebar">
                <div class="sidebar-widget recent-posts-widget">
                    <h3 class="widget-title">Recent Posts</h3>
                    <ul class="sidebar-rp-list">
                        <?php
                        try {
                            $recent_stmt = $pdo->query("SELECT title, slug, image_url, created_at, id FROM blogs WHERE status = 1 ORDER BY created_at DESC LIMIT 3");
                            $sidebarRecent = $recent_stmt->fetchAll();
                        } catch (PDOException $e) { $sidebarRecent = []; }
                        ?>
                        <?php foreach($sidebarRecent as $s_rp): ?>
                        <li>
                            <div class="s-rp-img">
                                <a href="blog-detail.php?slug=<?php echo $s_rp['slug']; ?>">
                                    <img src="<?php echo !empty($s_rp['image_url']) ? $s_rp['image_url'] : 'https://picsum.photos/80/80?random=' . $s_rp['id']; ?>" alt="Post">
                                </a>
                            </div>
                            <div class="s-rp-info">
                                <h4><a href="blog-detail.php?slug=<?php echo $s_rp['slug']; ?>"><?php echo htmlspecialchars($s_rp['title']); ?></a></h4>
                                <span class="s-rp-date"><?php echo date('M d, Y', strtotime($s_rp['created_at'])); ?></span>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="sidebar-widget active-categories-widget">
                    <h3 class="widget-title">Categories</h3>
                    <ul class="sidebar-cat-list">
                        <?php
                        try {
                            // Fetch unique categories and their counts
                            $cat_stmt = $pdo->query("SELECT category, COUNT(*) as count FROM blogs WHERE status = 1 GROUP BY category");
                            $catList = $cat_stmt->fetchAll();
                        } catch (PDOException $e) { $catList = []; }
                        ?>
                        <?php foreach($catList as $cat): ?>
                            <li><a href="blog.php?category=<?php echo urlencode($cat['category']); ?>"><?php echo htmlspecialchars($cat['category']); ?> <span>(<?php echo $cat['count']; ?>)</span></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </aside>

        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../views/layouts/footer.php'; ?>
