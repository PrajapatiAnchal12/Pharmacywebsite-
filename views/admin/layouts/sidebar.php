<aside class="admin-sidebar" id="admin-sidebar">
    <div class="sidebar-header">
        <a href="index.php" class="sidebar-brand">Meequz<span>Admin</span></a>
    </div>

    <div class="sidebar-nav">
        <div class="nav-section-title">Core</div>
        <ul class="sidebar-menu">
            <li>
                <a href="index.php" class="sidebar-link active">
                    <i class="fa-solid fa-gauge"></i>
                    Dashboard
                </a>
            </li>
        </ul>

        <div class="nav-section-title">Store Management</div>
        <ul class="sidebar-menu">
            <li>
                <a href="orders.php" class="sidebar-link">
                    <i class="fa-solid fa-cart-shopping"></i>
                    Orders
                </a>
            </li>
            <li class="has-submenu open">
                <a href="#" class="sidebar-link submenu-toggle active-dropdown">
                    <i class="fa-solid fa-box-open"></i>
                    Products
                    <i class="fa-solid fa-chevron-down submenu-arrow"></i>
                </a>
                <ul class="sidebar-submenu">
                    <li><a href="products.php" class="submenu-link">All Products</a></li>
                    <li><a href="add-product.php" class="submenu-link">Add new product</a></li>
                    <li><a href="brands.php" class="submenu-link">Brands</a></li>
                    <li><a href="tags.php" class="submenu-link">Tags</a></li>
                    <li><a href="categories.php" class="submenu-link">Categories</a></li>
                    <li><a href="coupons.php" class="submenu-link">Manage Coupons</a></li>
                </ul>
            </li>
        </ul>

        <div class="nav-section-title">Users Management</div>
        <ul class="sidebar-menu">
            <li>
                <a href="customers.php" class="sidebar-link">
                    <i class="fa-solid fa-users"></i>
                    Customers
                </a>
            </li>
        </ul>

        <div class="nav-section-title">Content Management</div>
        <ul class="sidebar-menu">
            <li class="has-submenu">
                <a href="#" class="sidebar-link submenu-toggle">
                    <i class="fa-solid fa-pen-nib"></i>
                    Blog Posts
                    <i class="fa-solid fa-chevron-down submenu-arrow"></i>
                </a>
                <ul class="sidebar-submenu">
                    <li><a href="blogs.php" class="submenu-link">All Blogs</a></li>
                    <li><a href="add-blog.php" class="submenu-link">Add new post</a></li>
                </ul>
            </li>
        </ul>
        
        <div class="nav-section-title">System</div>
        <ul class="sidebar-menu">
            <li>
                <a href="security.php" class="sidebar-link">
                    <i class="fa-solid fa-shield-halved"></i>
                    Security
                </a>
            </li>
            <li>
                <a href="settings.php" class="sidebar-link">
                    <i class="fa-solid fa-cog"></i>
                    Settings
                </a>
            </li>
            <li>
                <a href="logout.php" class="sidebar-link logout-link" style="color: #e31e24;">
                    <i class="fa-solid fa-power-off"></i>
                    Logout
                </a>
            </li>
        </ul>
    </div>
</aside>
