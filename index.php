<?php

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/recommendation.php';

// Store stats
$total_products = (int)$conn->query("SELECT COUNT(*) AS c FROM products")->fetch_assoc()['c'];

// Categories list
$categories_res = $conn->query(
    "SELECT c.*, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id
     ORDER BY c.name"
);
$categories_list = [];
while ($row = $categories_res->fetch_assoc()) {
    $categories_list[] = $row;
}

// Spotlight product
$spotlight = $conn->query(
    "SELECT p.*, c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.stock > 0
     ORDER BY p.price DESC, p.id DESC
     LIMIT 1"
)->fetch_assoc();

// Featured products
$featured = $conn->query(
    "SELECT p.*, c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     ORDER BY p.id DESC
     LIMIT 8"
);

// Best value picks
$value_picks = $conn->query(
    "SELECT p.*, c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.stock > 0
     ORDER BY p.price ASC, p.id DESC
     LIMIT 4"
);

// Recommended for you
$recommended_products = get_recommended_products(
    $conn,
    is_logged_in() ? (int)$_SESSION['user_id'] : 0,
    4
);

// Promo category links
$promo_cat_map = [];
foreach ($categories_list as $cat) {
    $promo_cat_map[strtolower($cat['name'])] = (int)$cat['id'];
}
$electronics_link = isset($promo_cat_map['electronics'])
    ? 'products.php?category=' . $promo_cat_map['electronics']
    : 'products.php';
$clothing_link = isset($promo_cat_map['clothing'])
    ? 'products.php?category=' . $promo_cat_map['clothing']
    : 'products.php';

$page_title = 'Home';
include 'includes/header.php';
?>

<!-- HERO / STOREFRONT BANNER -->
<section class="hero-store">
    <div class="hero-copy">
        <span class="hero-eyebrow">New Season Collection &bull; <?php echo date('Y'); ?></span>
        <h1>Upgrade Your Everyday <span>Style &amp; Gear</span></h1>
        <p>Explore curated electronics, comfortable fashion, durable footwear, accessories, and top reads — all with fast delivery and Cash on Delivery.</p>
        <div class="hero-cta-row">
            <a href="products.php" class="btn btn-large btn-accent">Shop All Products</a>
            <a href="#categories" class="btn btn-large btn-hero-ghost">Browse Departments</a>
        </div>
        <div class="hero-stats">
            <div class="hero-stat">
                <strong><?php echo $total_products; ?>+</strong>
                <span>Curated Items</span>
            </div>
            <div class="hero-stat">
                <strong><?php echo count($categories_list); ?></strong>
                <span>Departments</span>
            </div>
            <div class="hero-stat">
                <strong>Free $50+</strong>
                <span>Express Shipping</span>
            </div>
        </div>
    </div>

    <?php if ($spotlight): ?>
        <?php $spotRating = product_rating($spotlight['id']); ?>
        <div class="hero-spotlight">
            <span class="spotlight-label">Featured Spotlight</span>
            <a href="product-details.php?id=<?php echo (int)$spotlight['id']; ?>" class="spotlight-img">
                <img src="images/<?php echo e($spotlight['image']); ?>"
                     alt="<?php echo e($spotlight['name']); ?>"
                     onerror="this.onerror=null;this.src='images/placeholder.svg';">
            </a>
            <div class="spotlight-body">
                <span class="product-category"><?php echo e($spotlight['category_name'] ?? 'Featured'); ?></span>
                <h3>
                    <a href="product-details.php?id=<?php echo (int)$spotlight['id']; ?>">
                        <?php echo e($spotlight['name']); ?>
                    </a>
                </h3>
                <div class="spotlight-meta">
                    <span class="spotlight-price"><?php echo money($spotlight['price']); ?></span>
                    <span class="spotlight-rating">
                        <?php echo render_stars($spotRating['score']); ?>
                        <span><?php echo number_format($spotRating['score'], 1); ?></span>
                    </span>
                </div>
                <a href="product-details.php?id=<?php echo (int)$spotlight['id']; ?>" class="btn btn-block btn-small">
                    View Product &rarr;
                </a>
            </div>
        </div>
    <?php endif; ?>
</section>

<!-- VALUE PROPOSITION STRIP -->
<section class="trust-strip" aria-label="Store benefits">
    <div class="trust-item">
        <div class="trust-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
        </div>
        <div>
            <h4>Fast Delivery</h4>
            <p>Free shipping on orders over $50</p>
        </div>
    </div>
    <div class="trust-item">
        <div class="trust-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
        </div>
        <div>
            <h4>Cash on Delivery</h4>
            <p>Pay conveniently at your doorstep</p>
        </div>
    </div>
    <div class="trust-item">
        <div class="trust-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
        </div>
        <div>
            <h4>30-Day Returns</h4>
            <p>Simple &amp; hassle-free exchanges</p>
        </div>
    </div>
    <div class="trust-item">
        <div class="trust-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
        </div>
        <div>
            <h4>Verified Quality</h4>
            <p>Inspected items ready to ship</p>
        </div>
    </div>
</section>

<!-- CATEGORIES -->
<section id="categories" class="section">
    <div class="section-head">
        <div>
            <span class="section-kicker">Departments</span>
            <h2 class="section-title">Shop by Category</h2>
        </div>
        <a href="products.php" class="section-link">Explore Full Catalog &rarr;</a>
    </div>

    <div class="category-grid">
        <?php foreach ($categories_list as $cat): ?>
            <a href="products.php?category=<?php echo (int)$cat['id']; ?>" class="category-card">
                <span class="category-icon-box" aria-hidden="true">
                    <?php echo category_icon_svg($cat['name']); ?>
                </span>
                <span class="category-title"><?php echo e($cat['name']); ?></span>
                <span class="category-count"><?php echo (int)$cat['product_count']; ?> items</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- RECOMMENDED FOR YOU -->
<?php if (!empty($recommended_products)): ?>
<section class="section">
    <div class="section-head">
        <div>
            <span class="section-kicker">Personalized Picks</span>
            <h2 class="section-title">Recommended For You</h2>
        </div>
        <a href="products.php" class="section-link">Explore Full Catalog &rarr;</a>
    </div>

    <div class="product-grid">
        <?php foreach ($recommended_products as $rec): ?>
            <?php render_product_card($rec); ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- FEATURED PRODUCTS -->
<section class="section">
    <div class="section-head">
        <div>
            <span class="section-kicker">Just Landed</span>
            <h2 class="section-title">Featured &amp; New Arrivals</h2>
        </div>
        <a href="products.php?sort=newest" class="section-link">View All Products &rarr;</a>
    </div>

    <div class="product-grid">
        <?php while ($product = $featured->fetch_assoc()): ?>
            <?php render_product_card($product); ?>
        <?php endwhile; ?>
    </div>
</section>

<!-- PROMO BANNERS -->
<section class="section promo-grid">
    <div class="promo-card promo-tech">
        <span class="promo-tag">Tech Essentials</span>
        <h3>Smart Gadgets &amp; Audio</h3>
        <p>Wireless headphones, smart watches, and everyday accessories built to keep up with you.</p>
        <a href="<?php echo $electronics_link; ?>" class="btn btn-small btn-white">Shop Electronics &rarr;</a>
    </div>
    <div class="promo-card promo-style">
        <span class="promo-tag">Everyday Wardrobe</span>
        <h3>Fresh Apparel &amp; Fits</h3>
        <p>Breathable cotton tees, timeless denim layers, and cozy fleece essentials for every season.</p>
        <a href="<?php echo $clothing_link; ?>" class="btn btn-small btn-white">Shop Clothing &rarr;</a>
    </div>
</section>

<!-- BEST VALUE PICKS -->
<?php if ($value_picks && $value_picks->num_rows > 0): ?>
<section class="section">
    <div class="section-head">
        <div>
            <span class="section-kicker">Smart Savings</span>
            <h2 class="section-title">Best Value Picks</h2>
        </div>
        <a href="products.php?sort=price_asc" class="section-link">See More Deals &rarr;</a>
    </div>

    <div class="product-grid">
        <?php while ($pick = $value_picks->fetch_assoc()): ?>
            <?php render_product_card($pick); ?>
        <?php endwhile; ?>
    </div>
</section>
<?php endif; ?>

<!-- STORE PROMISE / ABOUT STRIP -->
<section class="section about-strip">
    <div class="about-strip-grid">
        <div class="about-strip-copy">
            <span class="section-kicker">Why ShopEasy</span>
            <h2>Designed for Simple, Reliable Online Shopping</h2>
            <p>From instant search and live stock visibility to effortless cart management and real-time order tracking, ShopEasy makes finding what you need fast and transparent.</p>
            <div class="about-cta-row">
                <a href="products.php" class="btn">Start Shopping</a>
                <a href="about.php" class="btn btn-outline">About Our Store</a>
            </div>
        </div>
        <div class="about-highlights">
            <div class="highlight-box">
                <strong>Live Inventory</strong>
                <span>Every item displays real-time stock counts before you add to cart.</span>
            </div>
            <div class="highlight-box">
                <strong>Order Tracking</strong>
                <span>Follow your order status anytime right from your customer account.</span>
            </div>
            <div class="highlight-box">
                <strong>Dedicated Support</strong>
                <span>Have a question about an item? Reach our team anytime via Contact.</span>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
