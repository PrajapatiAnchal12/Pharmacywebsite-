<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

$error_msg = '';

// Fetch structural taxonomies for dropdowns
try {
    $categoriesList = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
    $brandsList = $pdo->query("SELECT id, name FROM brands ORDER BY name ASC")->fetchAll();
    $tagsList = $pdo->query("SELECT id, name FROM tags ORDER BY name ASC")->fetchAll();
} catch(PDOException $e) {
    $categoriesList = []; $brandsList = []; $tagsList = [];
    $error_msg = "Please run the setup_ecommerce.sql file in your database to create the required tables.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $slug = trim($_POST['slug']);
    $description = trim($_POST['description']);
    $category_id = !empty($_POST['category_id']) ? (int) $_POST['category_id'] : null;
    $brand_id = !empty($_POST['brand_id']) ? (int) $_POST['brand_id'] : null;
    
    // Convert tags array to comma string
    $tags_arr = isset($_POST['tags']) ? $_POST['tags'] : [];
    $tags_list = !empty($tags_arr) ? implode(', ', $tags_arr) : null;
    
    $qty = !empty($_POST['qty']) ? (int) $_POST['qty'] : 0;
    $status = isset($_POST['status']) ? (int) $_POST['status'] : 0;
    
    // File Upload Logic
    $image_url_destination = '';
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../assets/uploads/products/';
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
        
        $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', basename($_FILES['product_image']['name']));
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['product_image']['tmp_name'], $target_file)) {
            $image_url_destination = 'assets/uploads/products/' . $file_name;
        } else {
            $error_msg = "Failed to move uploaded image file.";
        }
    }

    if (empty($name) || empty($slug)) {
        $error_msg = "Name and Slug are required.";
    } else {
        try {
            $pdo->beginTransaction(); // Start Transaction for safe insertions
            
            $check = $pdo->prepare("SELECT id FROM products WHERE slug = ?");
            $check->execute([$slug]);
            
            if ($check->rowCount() > 0) {
                throw new Exception("A product with this slug already exists.");
            }
            
            // Insert Main Product
            $stmt = $pdo->prepare("
                INSERT INTO products 
                (category_id, brand_id, name, slug, description, qty, image_url, rating, total_reviews, tags_list, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $category_id, $brand_id, $name, $slug, $description, $qty, $image_url_destination, $rating, $total_reviews, $tags_list, $status
            ]);
            
            $new_product_id = $pdo->lastInsertId();
            
            // Handle Dynamic Variations Grid
            if (isset($_POST['var_name']) && is_array($_POST['var_name'])) {
                $var_insert = $pdo->prepare("INSERT INTO product_variations (product_id, variation_name, price) VALUES (?, ?, ?)");
                for ($i = 0; $i < count($_POST['var_name']); $i++) {
                    $v_name = trim($_POST['var_name'][$i]);
                    $v_price = (float) $_POST['var_price'][$i];
                    if (!empty($v_name) && $v_price > 0) {
                        $var_insert->execute([$new_product_id, $v_name, $v_price]);
                    }
                }
            }
            
            $pdo->commit();
            $_SESSION['flash_success'] = "Advanced Variable Product created successfully!";
            header("Location: products.php");
            exit;
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}
?>
<?php include_once __DIR__ . '/../../views/admin/layouts/header.php'; ?>

<div class="page-header-block">
    <div style="display:flex; align-items:center; gap:15px;">
        <a href="products.php" class="btn-admin-action" style="background:#fff; color:var(--admin-text-main); border:1px solid var(--admin-border);"><i class="fa-solid fa-arrow-left"></i> Back</a>
        <div>
            <h1 class="page-title" style="margin-bottom: 5px;">Add New Medicine</h1>
            <div style="height: 4px; width: 40px; background: var(--admin-primary); border-radius: 2px;"></div>
        </div>
    </div>
</div>

<?php if($error_msg): ?>
<div style="background: rgba(227, 30, 36, 0.1); color: var(--admin-accent); padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 600;">
    <i class="fa-solid fa-circle-exclamation" style="margin-right: 8px;"></i> <?php echo htmlspecialchars($error_msg); ?>
</div>
<?php endif; ?>

<form action="add-product.php" method="POST" enctype="multipart/form-data">
    <div class="admin-row">
        <!-- Main Form Left Side -->
        <div class="admin-col-8">
            <div class="admin-panel mb-25">
                <div class="panel-header" style="border-left: 4px solid var(--admin-primary);"><div class="panel-title"><i class="fa-solid fa-circle-info" style="color:var(--admin-primary); margin-right:8px;"></i> Basic Information</div></div>
                <div class="panel-body">
                    <div class="admin-form-group">
                        <label>Product Name <span style="color:var(--admin-accent);">*</span></label>
                        <input type="text" id="prod-name" name="name" required placeholder="e.g. Diazepam 10mg">
                    </div>
                    <div class="admin-form-group">
                        <label>Product Slug <span style="color:var(--admin-accent);">*</span></label>
                        <input type="text" id="prod-slug" name="slug" required placeholder="diazepam-10mg">
                    </div>
                    <div class="admin-form-group">
                        <label>Extensive Description</label>
                        <textarea name="description" rows="4" placeholder="Format your product copy here..."></textarea>
                    </div>
                </div>
            </div>
            
            <!-- Pricing & Variations Matrix -->
            <div class="admin-panel mb-25">
                <div class="panel-header" style="border-left: 4px solid var(--admin-primary);"><div class="panel-title"><i class="fa-solid fa-tags" style="color:var(--admin-primary); margin-right:8px;"></i> Pricing & Variations Grid</div></div>
                <div class="panel-body">
                    <div style="display:flex; gap:15px;">
                        <div class="admin-form-group">
                            <label>Total Stock Quantity</label>
                            <input type="number" name="qty" placeholder="10" value="1">
                        </div>
                    </div>
                    
                    <hr style="border:0; border-top:1px dashed var(--admin-border); margin:20px 0;">
                    <label style="font-weight:600; margin-bottom:10px; display:block;">Pill Count Variations (Variable Product Logic)</label>
                    
                    <div id="variations-container"></div>
                    
                    <button type="button" id="add-var-btn" class="admin-btn" style="background:rgba(227, 30, 36, 0.05); color:var(--admin-primary); border:1px dashed var(--admin-primary); margin-top:10px; width:100%;">
                        <i class="fa-solid fa-plus-circle"></i> Add New Pill Count Variation
                    </button>
                </div>
            </div>

            <!-- Fake Review / Meta Logic -->
            <div class="admin-panel">
                <div class="panel-header"><div class="panel-title"><i class="fa-solid fa-star"></i> Appearance & Reviews</div></div>
                <div class="panel-body" style="display:flex; gap:15px;">
                    <div class="admin-form-group" style="flex:1;">
                        <label>Star Rating (out of 5)</label>
                        <input type="number" step="0.1" max="5" min="1" name="rating" value="5.0">
                    </div>
                    <div class="admin-form-group" style="flex:1;">
                        <label>Total Hidden Reviews</label>
                        <input type="number" name="total_reviews" value="0">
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
                            <option value="1">Active / Published</option>
                            <option value="0">Draft / Hidden</option>
                        </select>
                    </div>
                    <button type="submit" class="admin-btn btn-primary" style="width: 100%; padding:14px; font-size:16px;">Save Product Master</button>
                </div>
            </div>

            <div class="admin-panel mb-25">
                <div class="panel-header"><div class="panel-title">Product Identity</div></div>
                <div class="panel-body">

                    <div class="admin-form-group">
                        <label style="display:flex; justify-content:space-between; align-items:center;">
                            Brand
                            <button type="button" class="quick-add-btn" data-type="brand" title="Add New Brand">
                                <i class="fa-solid fa-plus"></i>
                            </button>
                        </label>
                        <select name="brand_id" id="prod-brand">
                            <option value="">-- No Brand --</option>
                            <?php foreach($brandsList as $b): ?>
                                <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label style="display:flex; justify-content:space-between; align-items:center;">
                            Primary Category
                            <button type="button" class="quick-add-btn" data-type="primary-category" title="Add New Category">
                                <i class="fa-solid fa-plus"></i>
                            </button>
                        </label>
                        <select name="category_id" id="prod-category">
                            <option value="">-- No Category --</option>
                            <?php foreach($categoriesList as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="admin-panel mb-25">
                <div class="panel-header">
                    <div class="panel-title" style="display:flex; justify-content:space-between; align-items:center; width:100%;">
                        Tags
                        <button type="button" class="quick-add-btn" data-type="tag" title="Add New Tag" style="background:var(--admin-primary); border-radius:4px; padding:2px 6px; font-size:11px;">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="admin-form-group">
                        <div class="checkbox-list-container" id="tags-checkbox-container" style="max-height: 150px; overflow-y: auto; border: 1px solid var(--admin-border); padding: 10px; border-radius: 4px; background: #fff;">
                            <?php if(empty($tagsList)): ?>
                                <p class="no-tags-msg" style="font-size: 13px; color: var(--admin-text-light);">No tags found. Add some tags first.</p>
                            <?php else: ?>
                                <?php foreach($tagsList as $t): ?>
                                    <label style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px; cursor: pointer; font-size: 14px; font-weight: 500; color: var(--admin-text-main);">
                                        <input type="checkbox" name="tags[]" value="<?php echo htmlspecialchars($t['name']); ?>" style="width: auto; margin: 0;">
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
                    <div class="admin-form-group">
                        <label>Upload Image from Computer</label>
                        <input type="file" name="product_image" id="product_image" accept="image/*" style="padding:10px; border:1px dashed var(--admin-border); width:100%; border-radius:6px; cursor:pointer;">
                        
                        <!-- Image Preview Box -->
                        <div id="image_preview_box" style="margin-top:15px; text-align:center; display:none;">
                            <img id="preview_img" src="" alt="Preview" style="max-width:100%; max-height:200px; border-radius:8px; border:1px solid #e2e8f0;">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Quick Add Modal (Brands/Tags) -->
<style>
.quick-add-btn { background:var(--admin-primary); color:#fff; border:none; border-radius:4px; width:22px; height:22px; font-size:12px; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:0.3s; }
.qa-modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: none; align-items: center; justify-content: center; z-index: 1000; }
.qa-modal { background: #fff; padding: 25px; border-radius: 12px; width: 400px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
.qa-modal h3 { margin-bottom: 20px; font-size: 18px; font-weight: 700; color: #1e293b; border-bottom: 1px solid #f1f5f9; padding-bottom: 15px; }
.qa-modal label { display: block; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 8px; }
.qa-modal input, .qa-modal textarea { width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 15px; font-size: 14px; }
.qa-modal small { color: #64748b; font-size: 11px; display: block; margin-top: -10px; margin-bottom: 15px; }

/* Category Specific Styles */
.cat-upload-wrapper { display: flex; gap: 20px; align-items: center; margin-bottom: 20px; }
.cat-img-preview-box { width: 80px; height: 80px; border: 1px solid #e2e8f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; background: #f8fafc; overflow: hidden; flex-shrink: 0; }
.cat-img-preview-box img { width: 100%; height: 100%; object-fit: cover; }
.cat-img-preview-box i { font-size: 24px; color: #94a3b8; }
.cat-file-input-box { flex: 1; }
.cat-file-input-box input { margin-bottom: 5px; border: 1px solid #e2e8f0; padding: 8px; font-size: 12px; }

.btn-cat-save { background: var(--admin-primary); color: #fff; border: none; padding: 12px 25px; border-radius: 8px; font-weight: 700; cursor: pointer; width: 100%; transition: 0.3s; }
.btn-cat-save:hover { background: var(--admin-accent); }
</style>

<!-- Generic Modal for Brands/Tags -->
<div class="qa-modal-overlay" id="qaModal">
    <div class="qa-modal">
        <h3 id="qa-modal-title">Add New</h3>
        <label id="qa-label-name">Name *</label>
        <input type="text" id="qa-input-name" placeholder="Enter name...">
        <div class="qa-modal-actions">
            <button type="button" class="admin-btn" style="background:#f1f5f9; color:#1e293b;" onclick="closeQaModal()">Cancel</button>
            <button type="button" class="admin-btn btn-primary" id="qa-save-btn">Save Item</button>
        </div>
    </div>
</div>

<!-- Detailed Modal for Categories (Matches Image #5) -->
<div class="qa-modal-overlay" id="catModal">
    <div class="qa-modal" style="width: 480px;">
        <h3>Add New Category</h3>
        
        <label>Category Image</label>
        <div class="cat-upload-wrapper">
            <div class="cat-img-preview-box" id="cat-preview-box">
                <i class="fa-regular fa-image"></i>
            </div>
            <div class="cat-file-input-box">
                <input type="file" id="cat-image-input" accept="image/*">
                <small>Recommended size: 300x300px</small>
            </div>
        </div>

        <label>Name *</label>
        <input type="text" id="cat-input-name" placeholder="e.g. Health & Wellness">
        <small>The name is how it appears on your site.</small>

        <label>Slug *</label>
        <input type="text" id="cat-input-slug" placeholder="e.g. health-wellness">
        <small>The "slug" is the URL-friendly version of the name.</small>

        <label>Description</label>
        <textarea id="cat-input-desc" rows="3" placeholder="Category description..."></textarea>

        <div class="qa-modal-actions" style="margin-top:10px;">
            <button type="button" class="admin-btn" style="background:#f1f5f9; color:#1e293b;" onclick="closeCatModal()">Cancel</button>
            <button type="button" id="cat-save-btn" class="btn-cat-save">Add New Category</button>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    let currentQaType = '';

    function closeQaModal() { $('#qaModal').hide(); $('#qa-input-name').val(''); }
    function closeCatModal() { $('#catModal').hide(); $('#cat-input-name').val(''); $('#cat-input-slug').val(''); $('#cat-preview-box').html('<i class="fa-regular fa-image"></i>'); }

    $(document).ready(function() {
        // Quick Add Buttons
        $('.quick-add-btn').on('click', function() {
            currentQaType = $(this).data('type');
            if(currentQaType === 'primary-category') {
                $('#catModal').css('display', 'flex');
                $('#cat-input-name').focus();
            } else {
                let title = 'Add New ' + currentQaType.charAt(0).toUpperCase() + currentQaType.slice(1).replace('-', ' ');
                $('#qa-modal-title').text(title);
                $('#qaModal').css('display', 'flex');
                $('#qa-input-name').focus();
            }
        });

        // Auto-slug for Category
        $('#cat-input-name').on('input', function() {
            let slug = $(this).val().toLowerCase().trim().replace(/[^a-z0-9 -]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-');
            $('#cat-input-slug').val(slug);
        });

        // Category Image Preview
        $('#cat-image-input').on('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#cat-preview-box').html(`<img src="${e.target.result}" alt="Preview">`);
                }
                reader.readAsDataURL(file);
            }
        });

        // Save Simple Item (Brand/Tag)
        $('#qa-save-btn').on('click', function() {
            const name = $('#qa-input-name').val().trim();
            if(!name) return alert('Please enter a name');

            $.ajax({
                url: 'ajax/add-' + currentQaType + '.php',
                method: 'POST',
                data: { name: name },
                success: function(response) {
                    if(response.success) {
                        if(currentQaType === 'brand') {
                            $('#prod-brand').append(`<option value="${response.id}" selected>${response.name}</option>`);
                        } else if(currentQaType === 'tag') {
                            $('.no-tags-msg').remove();
                            $('#tags-checkbox-container').append(`
                                <label style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px; cursor: pointer; font-size: 14px; font-weight: 500; color: var(--admin-text-main);">
                                    <input type="checkbox" name="tags[]" value="${response.name}" checked style="width: auto; margin: 0;">
                                    ${response.name}
                                </label>
                            `);
                        }
                        closeQaModal();
                    } else { alert(response.message); }
                }
            });
        });

        // Save Category (Complex with logic)
        $('#cat-save-btn').on('click', function() {
            const name = $('#cat-input-name').val().trim();
            const slug = $('#cat-input-slug').val().trim();
            const desc = $('#cat-input-desc').val().trim();
            const image = $('#cat-image-input')[0].files[0];

            if(!name || !slug) return alert('Name and Slug are required');

            let formData = new FormData();
            formData.append('name', name);
            formData.append('slug', slug);
            formData.append('description', desc);
            if(image) formData.append('cat_image', image);

            $.ajax({
                url: 'ajax/add-primary-category.php',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if(response.success) {
                        $('#prod-category').append(`<option value="${response.id}" selected>${response.name}</option>`);
                        closeCatModal();
                    } else { alert(response.message); }
                }
            });
        });

        // Main Image Preview
        $('#product_image').on('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#preview_img').attr('src', e.target.result);
                    $('#image_preview_box').show();
                }
                reader.readAsDataURL(file);
            }
        });

        // Main Auto-slug
        $('#prod-name').on('input', function() {
            $('#prod-slug').val(this.value.toLowerCase().trim().replace(/[^a-z0-9 -]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-'));
        });

        // Variation Dynamic Adder
        $('#add-var-btn').on('click', () => {
            const row = $(`<div style="display:flex; gap:10px; margin-bottom:10px;">
                <div style="flex:2;">
                    <input type="text" name="var_name[]" placeholder="e.g. 120 Pills" required style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:4px;">
                </div>
                <div style="flex:1;">
                    <input type="number" step="0.01" name="var_price[]" placeholder="Price ($)" required style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:4px;">
                </div>
                <button type="button" class="remove-var-btn" style="padding:0 15px; background:var(--admin-accent); color:#fff; border:none; border-radius:4px; cursor:pointer;"><i class="fa-solid fa-trash"></i></button>
            </div>`);
            $('#variations-container').append(row);
        });

        $(document).on('click', '.remove-var-btn', function() { $(this).parent().remove(); });
    });
</script>

<?php include_once __DIR__ . '/../../views/admin/layouts/footer.php'; ?>
