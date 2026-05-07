<!-- Sidebar Component -->
<aside class="detail-sidebar">
    <!-- Coupon Box -->
    <div class="coupon-box">
        <h3>Coupon Code</h3>
        <p class="coupon-desc">Get UPTO 25% Discount on All Medicines. <br> Use Coupon Code:</p>
        <div class="coupon-code-wrapper">
            <span class="code-text" id="couponCode">PREMIUM25</span>
            <button class="copy-btn" id="copyBtn">COPY</button>
        </div>
        <p style="font-size: 13px; font-weight: 800; margin-top: 10px; color: #333;">Check Details On Payment Page</p>
    </div>

    <script>
    document.getElementById('copyBtn').addEventListener('click', function() {
        const codeText = document.getElementById('couponCode').innerText;
        const btn = this;
        
        navigator.clipboard.writeText(codeText).then(() => {
            const originalText = btn.innerText;
            btn.innerText = 'COPIED!';
            btn.style.backgroundColor = '#22c55e'; // Green success color
            
            setTimeout(() => {
                btn.innerText = originalText;
                btn.style.backgroundColor = ''; // Reset to original
            }, 2000);
        }).catch(err => {
            console.error('Failed to copy: ', err);
        });
    });
    </script>

    <!-- Categories List -->
    <div class="sidebar-categories">
        <h4 class="sidebar-title">Product categories</h4>
        <ul class="category-list">
            <?php
            // Fetch categories dynamically
            try {
                $sidebar_cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
                $sidebar_cats = $sidebar_cat_stmt->fetchAll();
                
                if(empty($sidebar_cats)) {
                    echo "<li><a href='#'><span>No categories found</span></a></li>";
                } else {
                    foreach($sidebar_cats as $sc) {
                        $thumb = !empty($sc['image_url']) ? $sc['image_url'] : "https://via.placeholder.com/40x40?text=" . substr($sc['name'], 0, 1);
                        echo "<li>
                            <a href='product-category/".htmlspecialchars($sc['slug'])."'>
                                <div class='cat-thumb' style='width:40px; height:40px; border-radius:4px; overflow:hidden; display:flex; align-items:center; justify-content:center; background:#f8fafc;'>
                                    <img src='".$thumb."' alt='".$sc['name']."' style='width:100%; height:100%; object-fit:cover;'>
                                </div>
                                <span>".$sc['name']."</span>
                            </a>
                        </li>";
                    }
                }
            } catch(PDOException $e) {
                echo "<li><a href='#'><span>Error loading categories</span></a></li>";
            }
            ?>
        </ul>
    </div>
</aside>
