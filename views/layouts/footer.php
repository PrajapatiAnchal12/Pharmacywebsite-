    <!-- Site Footer -->
    <footer class="site-footer">
        <div class="container footer-grid">
            <!-- Brand Column -->
            <div class="footer-col">
                <img src="assets/images/logo.jpeg" alt="Botica Modern Logo" class="footer-logo">
                <p class="footer-desc">
                    Botica Modern Online Pharmacy is your trusted partner for high-quality medicines and healthcare products delivered right to your doorstep.
                </p>
                <div class="social-links">
                    <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#"><i class="fa-brands fa-twitter"></i></a>
                    <a href="#"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#"><i class="fa-brands fa-linkedin-in"></i></a>
                </div>
            </div>

            <!-- Links Column -->
            <div class="footer-col">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about-us.php">About Us</a></li>
                    <li><a href="shop.php">Shop</a></li>
                    <li><a href="blog.php">Blog</a></li>
                    <li><a href="contact-us.php">Contact Us</a></li>
                </ul>
            </div>

            <!-- Categories Column -->
            <div class="footer-col">
                <h3>Categories</h3>
                <ul>
                    <li><a href="product-category/medicine">Medicine</a></li>
                    <li><a href="product-category/baby-care">Baby Care</a></li>
                    <li><a href="product-category/vitamins">Vitamins</a></li>
                    <li><a href="product-category/healthcare">Healthcare</a></li>
                    <li><a href="product-category/personal-care">Personal Care</a></li>
                </ul>
            </div>

            <!-- Contact Column -->
            <div class="footer-col">
                <h3>Contact Us</h3>
                <div class="contact-info">
                    <p><i class="fa-solid fa-location-dot"></i> 123 Health Street, Medical Plaza</p>
                    <p><i class="fa-solid fa-phone"></i> +1 234 567 890</p>
                    <p><i class="fa-solid fa-envelope"></i> sales@boticamodern.com</p>
                    <p><i class="fa-solid fa-clock"></i> 24/7 Service Available</p>
                </div>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <div class="container flex-between">
                <p>&copy; <?php echo date('Y'); ?> Botica Modern Online Pharmacy. All rights reserved.</p>
                <div class="payment-icons">
                    <i class="fa-brands fa-cc-visa"></i>
                    <i class="fa-brands fa-cc-mastercard"></i>
                    <i class="fa-brands fa-cc-paypal"></i>
                    <i class="fa-brands fa-cc-apple-pay"></i>
                </div>
            </div>
        </div>
    </footer>
    <script>
        // Best Selling Slider Logic
        document.addEventListener('DOMContentLoaded', function() {
            // Main Slider (Best Selling)
            const track = document.getElementById('bestSellingTrack');
            const prevBtn = document.querySelector('.best-selling-section .ctrl-btn.prev');
            const nextBtn = document.querySelector('.best-selling-section .ctrl-btn.next');
            const container = document.querySelector('.best-selling-section .slider-container');

            if (track && prevBtn && nextBtn) {
                let scrollAmount = 0;
                const updateSlider = () => {
                    const step = container.offsetWidth;
                    const maxScroll = track.scrollWidth - container.offsetWidth;
                    if (scrollAmount > maxScroll) scrollAmount = maxScroll;
                    if (scrollAmount < 0) scrollAmount = 0;
                    track.style.transform = `translateX(-${scrollAmount}px)`;
                };

                nextBtn.addEventListener('click', () => {
                    const step = container.offsetWidth;
                    const maxScroll = track.scrollWidth - container.offsetWidth;
                    if (scrollAmount >= maxScroll) {
                        scrollAmount = 0; // Loop back to start
                    } else {
                        scrollAmount += step;
                    }
                    updateSlider();
                });

                prevBtn.addEventListener('click', () => {
                    const step = container.offsetWidth;
                    const maxScroll = track.scrollWidth - container.offsetWidth;
                    if (scrollAmount <= 0) {
                        scrollAmount = maxScroll; // Loop to end
                    } else {
                        scrollAmount -= step;
                    }
                    updateSlider();
                });

                window.addEventListener('resize', () => {
                    scrollAmount = 0;
                    track.style.transform = `translateX(0)`;
                });
            }

            // Related Products Slider (3 items)
            const relTrack = document.getElementById('relatedTrack');
            const relPrev = document.querySelector('.related-ctrl-btn.prev');
            const relNext = document.querySelector('.related-ctrl-btn.next');
            const relContainer = document.querySelector('.related-slider');

            if (relTrack && relPrev && relNext) {
                let relScroll = 0;
                
                const updateRelSlider = (instant = false) => {
                    const step = relContainer.offsetWidth;
                    const maxScroll = relTrack.scrollWidth - relContainer.offsetWidth;
                    
                    if (relScroll > maxScroll) relScroll = maxScroll;
                    if (relScroll < 0) relScroll = 0;

                    if (instant) {
                        relTrack.style.transition = 'none';
                    } else {
                        relTrack.style.transition = 'transform 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94)';
                    }
                    
                    relTrack.style.transform = `translateX(-${relScroll}px)`;
                    
                    if (instant) {
                        // Force reflow
                        relTrack.offsetHeight;
                        relTrack.style.transition = 'transform 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94)';
                    }
                };

                const nextSlide = () => {
                    const step = relContainer.offsetWidth;
                    const maxScroll = relTrack.scrollWidth - relContainer.offsetWidth;
                    if (relScroll >= maxScroll - 10) { // Slight buffer
                        relScroll = 0;
                        updateRelSlider(true); // Jump back instantly so it feels like a loop
                    } else {
                        relScroll += step;
                        updateRelSlider();
                    }
                };

                relNext.addEventListener('click', nextSlide);

                relPrev.addEventListener('click', () => {
                    const step = relContainer.offsetWidth;
                    const maxScroll = relTrack.scrollWidth - relContainer.offsetWidth;
                    if (relScroll <= 0) {
                        relScroll = maxScroll;
                        updateRelSlider(true);
                    } else {
                        relScroll -= step;
                        updateRelSlider();
                    }
                });

                // Auto slide "One flow"
                let autoSlideInterval = setInterval(nextSlide, 3000);

                // Pause on hover
                relContainer.addEventListener('mouseenter', () => clearInterval(autoSlideInterval));
                relContainer.addEventListener('mouseleave', () => autoSlideInterval = setInterval(nextSlide, 3000));

                window.addEventListener('resize', () => {
                    relScroll = 0;
                    updateRelSlider(true);
                });
            }

            // Blog Slider Logic
            const blogTrack = document.getElementById('homeBlogTrack');
            const blogPrev = document.querySelector('.home-blog-section .ctrl-btn.prev');
            const blogNext = document.querySelector('.home-blog-section .ctrl-btn.next');
            const blogContainer = document.querySelector('.blog-slider-container');

            if (blogTrack && blogPrev && blogNext) {
                let blogScroll = 0;
                
                const updateBlogSlider = (instant = false) => {
                    const step = blogContainer.offsetWidth;
                    const maxScroll = blogTrack.scrollWidth - blogContainer.offsetWidth;
                    
                    if (blogScroll > maxScroll) blogScroll = maxScroll;
                    if (blogScroll < 0) blogScroll = 0;

                    if (instant) {
                        blogTrack.style.transition = 'none';
                    } else {
                        blogTrack.style.transition = 'transform 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94)';
                    }
                    
                    blogTrack.style.transform = `translateX(-${blogScroll}px)`;
                    
                    if (instant) {
                        blogTrack.offsetHeight;
                        blogTrack.style.transition = 'transform 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94)';
                    }
                };

                blogNext.addEventListener('click', () => {
                    const step = blogContainer.offsetWidth;
                    const maxScroll = blogTrack.scrollWidth - blogContainer.offsetWidth;
                    if (blogScroll >= maxScroll - 5) {
                        blogScroll = 0;
                        updateBlogSlider(true);
                    } else {
                        blogScroll += step;
                        updateBlogSlider();
                    }
                });

                blogPrev.addEventListener('click', () => {
                    const step = blogContainer.offsetWidth;
                    const maxScroll = blogTrack.scrollWidth - blogContainer.offsetWidth;
                    if (blogScroll <= 0) {
                        blogScroll = maxScroll;
                        updateBlogSlider(true);
                    } else {
                        blogScroll -= step;
                        updateBlogSlider();
                    }
                });

                window.addEventListener('resize', () => {
                    blogScroll = 0;
                    updateBlogSlider(true);
                });
            }

            // Featured Products Slider Logic
            const featTrack = document.getElementById('featuredTrack');
            const featPrev = document.querySelector('.featured-slider-section .ctrl-btn.prev');
            const featNext = document.querySelector('.featured-slider-section .ctrl-btn.next');
            const featContainer = document.querySelector('.featured-slider-section .slider-container');

            if (featTrack && featPrev && featNext) {
                let featScroll = 0;
                
                const updateFeatSlider = (instant = false) => {
                    const step = featContainer.offsetWidth;
                    const maxScroll = featTrack.scrollWidth - featContainer.offsetWidth;
                    
                    if (featScroll > maxScroll) featScroll = maxScroll;
                    if (featScroll < 0) featScroll = 0;

                    if (instant) {
                        featTrack.style.transition = 'none';
                    } else {
                        featTrack.style.transition = 'transform 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94)';
                    }
                    
                    featTrack.style.transform = `translateX(-${featScroll}px)`;
                    
                    if (instant) {
                        featTrack.offsetHeight;
                        featTrack.style.transition = 'transform 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94)';
                    }
                };

                featNext.addEventListener('click', () => {
                    const step = featContainer.offsetWidth;
                    const maxScroll = featTrack.scrollWidth - featContainer.offsetWidth;
                    if (featScroll >= maxScroll - 5) {
                        featScroll = 0;
                        updateFeatSlider(true);
                    } else {
                        featScroll += step;
                        updateFeatSlider();
                    }
                });

                featPrev.addEventListener('click', () => {
                    const step = featContainer.offsetWidth;
                    const maxScroll = featTrack.scrollWidth - featContainer.offsetWidth;
                    if (featScroll <= 0) {
                        featScroll = maxScroll;
                        updateFeatSlider(true);
                    } else {
                        featScroll -= step;
                        updateFeatSlider();
                    }
                });

                window.addEventListener('resize', () => {
                    featScroll = 0;
                    updateFeatSlider(true);
                });
            }
        });
    </script>
</body>
</html>
