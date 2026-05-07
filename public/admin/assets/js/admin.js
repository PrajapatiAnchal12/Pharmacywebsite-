/**
 * Admin Panel Javascript
 * MNC Standard Modular Architecture
 */

document.addEventListener('DOMContentLoaded', () => {
    
    // Elements
    const mobileToggle = document.getElementById('mobile-nav-toggle');
    const adminSidebar = document.getElementById('admin-sidebar');

    // Drawer functionality
    if (mobileToggle && adminSidebar) {
        mobileToggle.addEventListener('click', () => {
            adminSidebar.classList.toggle('mobile-active');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 992) {
                if (!adminSidebar.contains(e.target) && !mobileToggle.contains(e.target)) {
                    adminSidebar.classList.remove('mobile-active');
                }
            }
        });
    }

    // Sidebar Submenu Dropdown Logic
    const toggleSubmenus = document.querySelectorAll('.submenu-toggle');
    toggleSubmenus.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            const parentLi = this.parentElement;
            
            // Close other open submenus if you want accordion effect
            /*
            document.querySelectorAll('.has-submenu').forEach(item => {
                if(item !== parentLi) {
                    item.classList.remove('open');
                    item.querySelector('.submenu-toggle').classList.remove('active-dropdown');
                }
            });
            */
            
            // Toggle the current one
            parentLi.classList.toggle('open');
            this.classList.toggle('active-dropdown');
        });
    });

    // Auto-generate Slug from Category Name
    const catNameInput = document.getElementById('cat-name');
    const catSlugInput = document.getElementById('cat-slug');

    if (catNameInput && catSlugInput) {
        catNameInput.addEventListener('input', function() {
            let slug = this.value
                .toLowerCase()                     // Convert to lowercase
                .trim()                            // Remove whitespace from ends
                .replace(/[^a-z0-9 -]/g, '')       // Remove invalid characters
                .replace(/\s+/g, '-')              // Replace spaces with hyphens
                .replace(/-+/g, '-');              // Collapse multiple hyphens into one
            
            catSlugInput.value = slug;
        });
    }

});
