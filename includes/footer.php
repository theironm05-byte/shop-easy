</main><!-- /.page-content -->

<!-- NEWSLETTER BAR -->
<section class="newsletter-strip">
    <div class="container newsletter-inner">
        <div class="newsletter-copy">
            <h3>Get Exclusive Store Deals &amp; New Arrivals</h3>
            <p>Subscribe for weekly curated picks, restock alerts, and member-only offers.</p>
        </div>
        <form class="newsletter-form" id="newsletterForm">
            <input type="email" id="newsletterEmail" placeholder="Enter your email address" required aria-label="Email address">
            <button type="submit" class="btn">Subscribe</button>
        </form>
    </div>
</section>

<!-- FOOTER -->
<footer class="footer">
    <div class="container footer-inner">
        <div class="footer-col">
            <h3 class="logo">Shop<span>Easy</span></h3>
            <p>Your modern everyday store for electronics, fashion, footwear, accessories, and curated books — delivered fast with Cash on Delivery.</p>
            <div class="footer-badges">
                <span class="trust-pill">Cash on Delivery</span>
                <span class="trust-pill">30-Day Returns</span>
                <span class="trust-pill">Verified Quality</span>
            </div>
        </div>
        <div class="footer-col">
            <h4>Shop</h4>
            <ul>
                <li><a href="products.php">All Products</a></li>
                <li><a href="products.php?sort=newest">New Arrivals</a></li>
                <li><a href="products.php?sort=price_asc">Budget Picks</a></li>
                <li><a href="index.php#categories">Categories</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Customer Care</h4>
            <ul>
                <li><a href="account.php">My Account</a></li>
                <li><a href="orders.php">Track Orders</a></li>
                <li><a href="cart.php">Shopping Cart</a></li>
                <li><a href="about.php">About Us</a></li>
                <li><a href="contact.php">Contact Support</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Contact Store</h4>
            <p>Email: support@shopeasy.test</p>
            <p>Phone: +1 555 000 1234</p>
            <p>Hours: Mon–Sat, 9:00 AM – 8:00 PM</p>
            <p>123 Main Street, Springfield</p>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <p>&copy; <?php echo date('Y'); ?> ShopEasy Store. All rights reserved.</p>
            <div class="footer-links-mini">
                <a href="about.php">Store Policy</a>
                <a href="contact.php">Help Center</a>
                <a href="admin/login.php">Admin Portal</a>
            </div>
        </div>
    </div>
</footer>

<!-- QUICK VIEW MODAL -->
<div class="modal-backdrop" id="quickViewModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="qvTitle">
    <div class="modal-dialog">
        <button type="button" class="modal-close" id="qvClose" aria-label="Close modal">&times;</button>
        <div class="qv-grid">
            <div class="qv-image-box">
                <img id="qvImage" src="images/placeholder.svg" alt="">
            </div>
            <div class="qv-info">
                <span class="product-category" id="qvCategory"></span>
                <h2 id="qvTitle"></h2>
                <div class="qv-rating-row">
                    <span class="qv-stars" id="qvStars"></span>
                    <span class="qv-sku" id="qvSku"></span>
                </div>
                <p class="product-price large" id="qvPrice"></p>
                <p class="stock" id="qvStock"></p>
                <p class="qv-desc" id="qvDesc"></p>

                <form method="post" action="cart.php" id="qvCartForm" class="qv-form">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" id="qvProductId" value="">
                    <div class="qty-stepper">
                        <button type="button" class="qty-step-btn" data-step="-1" aria-label="Decrease quantity">&minus;</button>
                        <input type="number" name="quantity" id="qvQty" value="1" min="1" max="1" aria-label="Quantity">
                        <button type="button" class="qty-step-btn" data-step="1" aria-label="Increase quantity">+</button>
                    </div>
                    <button type="submit" class="btn btn-large" id="qvAddBtn">Add to Cart</button>
                </form>

                <a href="#" id="qvDetailsLink" class="link qv-full-link">View Full Product Details &rarr;</a>
            </div>
        </div>
    </div>
</div>

<!-- Toast notification container -->
<div class="toast-container" id="toastContainer" aria-live="polite"></div>

<script src="js/script.js?v=<?php echo @filemtime(__DIR__ . '/../js/script.js') ?: time(); ?>"></script>
</body>
</html>
