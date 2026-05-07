<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

$error_msg = '';
$product_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (!$product_id) {
    header("Location: products.php");
    exit;
}

// Fetch structural taxonomies for dropdowns
try {
    $categoriesList = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
    $brandsList = $pdo->query("SELECT id, name FROM brands ORDER BY name ASC")->fetchAll();
    $tagsList = $pdo->query("SELECT id, name FROM tags ORDER BY name ASC")->fetchAll();
} catch(PDOException $e) {
    $categoriesList = []; $brandsList = []; $tagsList = [];
}

// Process form update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $slug = trim($_POST['slug']);
    $description = trim($_POST['description']);
    $category_id = !empty($_POST['category_id']) ? (int) $_POST['category_id'] : null;
    $brand_id = !empty($_POST['brand_id']) ? (int) $_POST['brand_id'] : null;
    $tags_arr = isset($_POST['tags']) ? $_POST['tags'] : [];
    $tags_list = !empty($tags_arr) ? implode(', ', $tags_arr) : null;
    $qty = !empty($_POST['qty']) ? (int) $_POST['qty'] : 0;
    $status = isset($_POST['status']) ? (int) $_POST['status'] : 0;

    // File Upload Logic
    $image_url_destination = $_POST['existing_image'] ?? '';
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../assets/uploads/products/';
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
        $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', basename($_FILES['product_image']['name']));
        $target_file = $upload_dir . $file_name;
        if (move_uploaded_file($_FILES['product_image']['tmp_name'], $target_file)) {
            $image_url_destination = 'assets/uploads/products/' . $file_name;
        }
    }

    if (empty($name) || empty($slug)) {
        $error_msg = "Name and Slug are required.";
    } else {
        try {
            $pdo->beginTransaction();

            $check = $pdo->prepare("SELECT id FROM products WHERE slug = ? AND id != ?");
            $check->execute([$slug, $product_id]);
            if ($check->rowCount() > 0) {
                throw new Exception("Another product with this slug already exists.");
            }

            $stmt = $pdo->prepare("
                UPDATE products 
                SET category_id=?, brand_id=?, name=?, slug=?, description=?, qty=?, image_url=?, rating=?, total_reviews=?, tags_list=?, status=? 
                WHERE id=?
            ");
            $stmt->execute([
                $category_id, $brand_id, $name, $slug, $description, $qty, $image_url_destination, $rating, $total_reviews, $tags_list, $status, $product_id
            ]);

            // Handle Variations: Delete old, insert new
            $pdo->prepare("DELETE FROM product_variations WHERE product_id = ?")->execute([$product_id]);
            if (isset($_POST['var_name']) && is_array($_POST['var_name'])) {
                $var_insert = $pdo->prepare("INSERT INTO product_variations (product_id, variation_name, price) VALUES (?, ?, ?)");
                for ($i = 0; $i < count($_POST['var_name']); $i++) {
                    $v_name = trim($_POST['var_name'][$i]);
                    $v_price = (float) $_POST['var_price'][$i];
                    if (!empty($v_name) && $v_price > 0) {
                        $var_insert->execute([$product_id, $v_name, $v_price]);
                    }
                }
            }

            $pdo->commit();
            $_SESSION['flash_success'] = "Product updated successfully!";
            header("Location: products.php");
            exit;

        } catch(Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}

// Fetch Product Details
try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    if(!$product) die("Product not found.");
} catch(PDOException $e) { die("Database error."); }

// Fetch existing Variations
try {
    $var_stmt = $pdo->prepare("SELECT * FROM product_variations WHERE product_id = ? ORDER BY id ASC");
    $var_stmt->execute([$product_id]);
    $existing_variations = $var_stmt->fetchAll();
} catch(PDOException $e) { $existing_variations = []; }

// Parse existing tags
$product_tags = [];
if (!empty($product['tags_list'])) {
    $product_tags = array_map('trim', explode(',', $product['tags_list']));
}
?>
<?php include_once __DIR__ . '/../../views/admin/layouts/header.php'; ?>

<div class="page-header-block">
    <div style="display:flex; align-items:center; gap:15px;">
        <a href="products.php" class="btn-admin-action" style="background:#fff; color:var(--admin-text-main); border:1px solid var(--admin-border);"><i class="fa-solid fa-arrow-left"></i> Back</a>
        <div>
            <h1 class="page-title" style="margin-bottom: 5px;">Edit Medicine Detail</h1>
            <div style="height: 4px; width: 40px; background: var(--admin-primary); border-radius: 2px;"></div>
        </div>
    </div>
</div>

<?php if($error_msg): ?>
<div style="background: rgba(227, 30, 36, 0.1); color: var(--admin-accent); padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 600;">
    <i class="fa-solid fa-circle-exclamation" style="margin-right: 8px;"></i> <?php echo htmlspecialchars($error_msg); ?>
</div>
<?php endif; ?>

<form action="edit-product.php?id=<?php echo $product['id']; ?>" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($product['image_url']); ?>">
    <div class="admin-row">
        <!-- Main Form Left Side -->
        <div class="admin-col-8">
            <div class="admin-panel mb-25">
                <div class="panel-header" style="border-left: 4px solid var(--admin-primary);"><div class="panel-title"><i class="fa-solid fa-circle-info" style="color:var(--admin-primary); margin-right:8px;"></i> Basic Information</div></div>
                <div class="panel-body">
                    <div class="admin-form-group">
                        <label>Product Name <span style="color:var(--admin-accent);">*</span></label>
                        <input type="text" id="prod-name" name="name" required value="<?php echo htmlspecialchars($product['name']); ?>">
                    </div>
                    <div class="admin-form-group">
                        <label>Product Slug <span style="color:var(--admin-accent);">*</span></label>
                        <input type="text" id="prod-slug" name="slug" required value="<?php echo htmlspecialchars($product['slug']); ?>">
                    </div>
                    <div class="admin-form-group">
                        <label>Extensive Description</label>
                        <textarea name="description" rows="4"><?php echo htmlspecialchars($product['description']); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Pricing & Variations Matrix -->
            <div class="admin-panel mb-25">
                <div class="panel-header" style="border-left: 4px solid var(--admin-primary);"><div class="panel-title"><i class="fa-solid fa-tags" style="color:var(--admin-primary); margin-right:8px;"></i> Pricing & Variations Grid</div></div>
                <div class="panel-body">
                    <div class="admin-form-group">
                        <label>Total Stock Quantity</label>
                        <input type="number" name="qty" value="<?php echo htmlspecialchars($product['qty']); ?>">
                    </div>
                    <hr style="border:0; border-top:1px dashed var(--admin-border); margin:20px 0;">
                    <label style="font-weight:600; margin-bottom:10px; display:block;">Pill Count Variations</label>
                    <div id="variations-container">
                        <?php foreach($existing_variations as $ev): ?>
                        <div style="display:flex; gap:10px; margin-bottom:10px;">
                            <div style="flex:2;"><input type="text" name="var_name[]" value="<?php echo htmlspecialchars($ev['variation_name']); ?>" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:4px;"></div>
                            <div style="flex:1;"><input type="number" step="0.01" name="var_price[]" value="<?php echo htmlspecialchars($ev['price']); ?>" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:4px;"></div>
                            <button type="button" onclick="this.parentElement.remove()" style="padding:0 15px; background:var(--admin-accent); color:#fff; border:none; border-radius:4px; cursor:pointer;"><i class="fa-solid fa-trash"></i></button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" id="add-var-btn" class="admin-btn" style="background:rgba(227, 30, 36, 0.05); color:var(--admin-primary); border:1px dashed var(--admin-primary); margin-top:10px; width:100%;">
                        <i class="fa-solid fa-plus-circle"></i> Add New Variation
                    </button>
                </div>
            </div>

            <!-- Appearance & Reviews -->
            <div class="admin-panel">
                <div class="panel-header"><div class="panel-title"><i class="fa-solid fa-star"></i> Appearance & Reviews</div></div>
                <div class="panel-body" style="display:flex; gap:15px;">
                    <div class="admin-form-group" style="flex:1;">
                        <label>Star Rating (out of 5)</label>
                        <input type="number" step="0.1" max="5" min="1" name="rating" value="<?php echo htmlspecialchars($product['rating'] ?? '5.0'); ?>">
                    </div>
                    <div class="admin-form-group" style="flex:1;">
                        <label>Total Reviews</label>
                        <input type="number" name="total_reviews" value="<?php echo htmlspecialchars($product['total_reviews'] ?? '0'); ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side Metadata -->
        <div class="admin-col-4">
            <div class="admin-panel mb-25">
                <div class="panel-header"><div class="panel-title">Publishing</div></div>
                <div class="panel-body">
                    <div class="admin-form-group">
                        <label>Visibility Status</label>
                        <select name="status">
                            <option value="1" <?php if($product['status']==1) echo 'selected'; ?>>Active / Published</option>
                            <option value="0" <?php if($product['status']==0) echo 'selected'; ?>>Draft / Hidden</option>
                        </select>
                    </div>
                    <button type="submit" class="admin-btn btn-primary" style="width: 100%; padding:14px; font-size:16px;">Update Product</button>
                </div>
            </div>

            <div class="admin-panel mb-25">
                <div class="panel-header"><div class="panel-title">Product Identity</div></div>
                <div class="panel-body">

                    <div class="admin-form-group">
                        <label>Brand</label>
                        <select name="brand_id">
                            <option value="">-- No Brand --</option>
                            <?php foreach($brandsList as $b): ?>
                                <option value="<?php echo $b['id']; ?>" <?php if(($product['brand_id'] ?? '') == $b['id']) echo 'selected'; ?>><?php echo htmlspecialchars($b['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label>Primary Category</label>
                        <select name="category_id">
                            <option value="">-- No Category --</option>
                            <?php foreach($categoriesList as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php if($product['category_id'] == $cat['id']) echo 'selected'; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="admin-panel mb-25">
                <div class="panel-header"><div class="panel-title">Tags</div></div>
                <div class="panel-body">
                    <div class="admin-form-group">
                        <div class="checkbox-list-container" style="max-height: 150px; overflow-y: auto; border: 1px solid var(--admin-border); padding: 10px; border-radius: 4px; background: #fff;">
                            <?php if(empty($tagsList)): ?>
                                <p style="font-size: 13px; color: var(--admin-text-light);">No tags found. Add some tags first.</p>
                            <?php else: ?>
                                <?php foreach($tagsList as $t): ?>
                                    <label style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px; cursor: pointer; font-size: 14px; font-weight: 500; color: var(--admin-text-main);">
                                        <input type="checkbox" name="tags[]" value="<?php echo htmlspecialchars($t['name']); ?>" <?php if(in_array($t['name'], $product_tags)) echo 'checked'; ?> style="width: auto; margin: 0;">
                                        <?php echo htmlspecialchars($t['name']); ?>
                                    </label>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <small style="color: var(--admin-text-light); font-size: 11px; margin-top: 5px; display: block;">Select one or more relevant tags for this product.</small>
                    </div>
                </div>
            </div>

            <div class="admin-panel">
                <div class="panel-header"><div class="panel-title"><i class="fa-solid fa-image"></i> Product Image</div></div>
                <div class="panel-body">
                    <?php if(!empty($product['image_url'])): ?>
                        <div style="margin-bottom:15px; text-align:center;">
                            <?php 
                                $img = $product['image_url'] ?? '';
                                if (!empty($img) && strpos($img, 'http') !== 0) {
                                    if (strpos($img, '/public/') === 0) { $img = substr($img, 8); }
                                    $img = '../' . ltrim($img, '/');
                                }
                            ?>
                            <img id="preview_img" src="<?php echo htmlspecialchars($img); ?>" alt="Current" style="max-width:100%; max-height:200px; border-radius:8px; border:1px solid #e2e8f0;">
                        </div>
                    <?php else: ?>
                        <div id="image_preview_box" style="margin-bottom:15px; text-align:center; display:none;">
                            <img id="preview_img" src="" alt="Preview" style="max-width:100%; max-height:200px; border-radius:8px; border:1px solid #e2e8f0;">
                        </div>
                    <?php endif; ?>
                    <div class="admin-form-group">
                        <label>Upload New Image</label>
                        <input type="file" name="product_image" id="product_image" accept="image/*" style="padding:10px; border:1px dashed var(--admin-border); width:100%; border-radius:6px; cursor:pointer;">
                        <small style="color:var(--admin-text-light); font-size:11px;">Leave empty to keep current image.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
    // Image Preview
    document.getElementById('product_image').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                let img = document.getElementById('preview_img');
                if(!img) {
                    let box = document.getElementById('image_preview_box');
                    if(box) box.style.display = 'block';
                    img = document.getElementById('preview_img');
                }
                if(img) img.src = e.target.result;
            }
            reader.readAsDataURL(file);
        }
    });

    // Auto-slug
    document.addEventListener('DOMContentLoaded', () => {
        const pName = document.getElementById('prod-name');
        const pSlug = document.getElementById('prod-slug');
        if(pName && pSlug) {
            pName.addEventListener('input', function() {
                pSlug.value = this.value.toLowerCase().trim().replace(/[^a-z0-9 -]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-');
            });
        }

        // Variation Dynamic Adder
        document.getElementById('add-var-btn').addEventListener('click', () => {
            const row = document.createElement('div');
            row.style.display = 'flex';
            row.style.gap = '10px';
            row.style.marginBottom = '10px';
            row.innerHTML = `
                <div style="flex:2;"><input type="text" name="var_name[]" placeholder="e.g. 120 Pills" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:4px;"></div>
                <div style="flex:1;"><input type="number" step="0.01" name="var_price[]" placeholder="Price ($)" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:4px;"></div>
                <button type="button" onclick="this.parentElement.remove()" style="padding:0 15px; background:var(--admin-accent); color:#fff; border:none; border-radius:4px; cursor:pointer;"><i class="fa-solid fa-trash"></i></button>
            `;
            document.getElementById('variations-container').appendChild(row);
        });
    });
</script>

<?php include_once __DIR__ . '/../../views/admin/layouts/footer.php'; ?>
