<?php

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'recommendation-tracker.php';
require_once 'includes/recommendation.php';

// Load product details
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $conn->prepare(
    "SELECT p.*, c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.id = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

$recommended_products = [];
if ($product) {
    // Record product view for logged-in users
    if (is_logged_in()) {
        track_user_interaction($conn, $_SESSION['user_id'], $product['id'], 'view');
    }

    // Get recommendations ("You May Also Like")
    $recommended_products = get_recommended_products(
        $conn,
        is_logged_in() ? (int)$_SESSION['user_id'] : 0,
        4,
        $id
    );
}

$page_title = $product ? $product['name'] : 'Product Not Found';
include 'includes/header.php';
?>

<?php if (!$product): ?>
    <div class="empty-state-card">
        <h2>Sorry, that product was not found</h2>
        <p>The item you are looking for may have been removed or the link might be incorrect.</p>
        <a href="products.php" class="btn">Back to Shop</a>
    </div>
<?php else: ?>
    <?php
    $stock    = (int)$product['stock'];
    $inStock  = $stock > 0;
    $lowStock = $inStock && $stock <= 15;
    $price    = (float)$product['price'];
    $rating   = product_rating($product['id']);
    $meta     = get_product_details_meta($product);
    $sku      = product_sku($product['id']);
    $freeShip = $price >= 50;
    $toFree   = max(0, 50 - $price);
    $stockPct = $inStock ? min(100, max(12, (int)round(($stock / 50) * 100))) : 0;
    ?>

    <!-- Breadcrumb -->
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="index.php">Home</a>
        <span>/</span>
        <a href="products.php">Shop</a>
        <?php if (!empty($product['category_name'])): ?>
            <span>/</span>
            <a href="products.php?category=<?php echo (int)$product['category_id']; ?>">
                <?php echo e($product['category_name']); ?>
            </a>
        <?php endif; ?>
        <span>/</span>
        <span class="current"><?php echo e($product['name']); ?></span>
    </nav>

    <!-- MAIN PRODUCT SHOWCASE -->
    <section class="product-detail-shell">
        <!-- Left: Gallery Column -->
        <div class="product-gallery">
            <div class="product-detail-image" id="detailImageStage">
                <div class="product-badges">
                    <?php if (!$inStock): ?>
                        <span class="p-badge p-badge-out">Sold Out</span>
                    <?php elseif ($lowStock): ?>
                        <span class="p-badge p-badge-low">Low Stock</span>
                    <?php else: ?>
                        <span class="p-badge p-badge-new">In Stock</span>
                    <?php endif; ?>
                </div>
                <img id="mainProductImg"
                     src="images/<?php echo e($product['image']); ?>"
                     alt="<?php echo e($product['name']); ?>"
                     onerror="this.onerror=null;this.src='images/placeholder.svg';">
            </div>

            <!-- Interactive Studio View Switcher -->
            <div class="gallery-thumbs" role="group" aria-label="Product view modes">
                <button type="button" class="thumb-btn active" data-view-mode="standard">
                    <img src="images/<?php echo e($product['image']); ?>"
                         alt="Standard View"
                         onerror="this.onerror=null;this.src='images/placeholder.svg';">
                    <span>Front View</span>
                </button>
                <button type="button" class="thumb-btn" data-view-mode="closeup">
                    <img src="images/<?php echo e($product['image']); ?>"
                         alt="Close-up View"
                         onerror="this.onerror=null;this.src='images/placeholder.svg';">
                    <span>Detail Zoom</span>
                </button>
                <button type="button" class="thumb-btn" data-view-mode="studio">
                    <img src="images/<?php echo e($product['image']); ?>"
                         alt="Studio View"
                         onerror="this.onerror=null;this.src='images/placeholder.svg';">
                    <span>Studio Card</span>
                </button>
            </div>
        </div>

        <!-- Right: Purchase & Info Column -->
        <div class="product-detail-info">
            <div class="detail-top-meta">
                <?php if (!empty($product['category_id'])): ?>
                    <a href="products.php?category=<?php echo (int)$product['category_id']; ?>" class="product-category-pill">
                        <?php echo e($product['category_name']); ?>
                    </a>
                <?php else: ?>
                    <span class="product-category-pill">Uncategorized</span>
                <?php endif; ?>
                <span class="sku-tag">SKU: <?php echo e($sku); ?></span>
            </div>

            <h1 class="detail-title"><?php echo e($product['name']); ?></h1>

            <div class="detail-rating-bar">
                <a href="#reviews-section" class="rating-link" data-open-tab="reviews">
                    <?php echo render_stars($rating['score']); ?>
                    <strong><?php echo number_format($rating['score'], 1); ?></strong>
                    <span>(<?php echo $rating['count']; ?> customer reviews)</span>
                </a>
            </div>

            <div class="detail-price-box">
                <span class="product-price large" id="unitPrice" data-unit-price="<?php echo $price; ?>">
                    <?php echo money($price); ?>
                </span>
                <?php if ($freeShip): ?>
                    <span class="shipping-badge free">Qualifies for FREE Shipping</span>
                <?php else: ?>
                    <span class="shipping-badge">Add <?php echo money($toFree); ?> more for Free Shipping</span>
                <?php endif; ?>
            </div>

            <!-- Live Stock Bar -->
            <div class="stock-meter-card">
                <div class="stock-meter-head">
                    <?php if ($inStock): ?>
                        <span class="stock <?php echo $lowStock ? 'low-stock' : 'in-stock'; ?>">
                            <span class="dot"></span>
                            <?php if ($lowStock): ?>
                                Only <strong><?php echo $stock; ?></strong> left in stock &mdash; order soon!
                            <?php else: ?>
                                In Stock: <strong><?php echo $stock; ?></strong> units ready to ship
                            <?php endif; ?>
                        </span>
                    <?php else: ?>
                        <span class="stock out-stock"><span class="dot"></span> Currently Out of Stock</span>
                    <?php endif; ?>
                </div>
                <div class="stock-bar-track" aria-hidden="true">
                    <div class="stock-bar-fill <?php echo $lowStock ? 'low' : ($inStock ? 'ok' : 'none'); ?>"
                         style="width: <?php echo $stockPct; ?>%"></div>
                </div>
            </div>

            <p class="product-full-desc"><?php echo nl2br(e($product['description'])); ?></p>

            <!-- Category-tailored highlights -->
            <ul class="detail-highlights">
                <?php foreach ($meta['highlights'] as $bullet): ?>
                    <li>
                        <svg width="17" height="17" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        <span><?php echo e($bullet); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- Purchase Form -->
            <?php if ($inStock): ?>
                <form method="post" action="cart.php" class="detail-purchase-form">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">

                    <div class="purchase-qty-row">
                        <div>
                            <label for="quantity" class="qty-label">Quantity</label>
                            <div class="qty-stepper">
                                <button type="button" class="qty-step-btn" data-step="-1" aria-label="Decrease quantity">&minus;</button>
                                <input type="number" id="quantity" name="quantity"
                                       value="1" min="1" max="<?php echo $stock; ?>"
                                       data-max-stock="<?php echo $stock; ?>">
                                <button type="button" class="qty-step-btn" data-step="1" aria-label="Increase quantity">+</button>
                            </div>
                        </div>
                        <div class="live-subtotal-box">
                            <span>Subtotal</span>
                            <strong id="detailSubtotal"><?php echo money($price); ?></strong>
                        </div>
                    </div>

                    <div class="detail-action-buttons">
                        <button type="submit" class="btn btn-large btn-add-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                            </svg>
                            Add to Cart
                        </button>
                        <button type="button"
                                class="btn btn-outline btn-large wishlist-btn"
                                data-wishlist-id="<?php echo (int)$product['id']; ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                            </svg>
                            <span class="wishlist-label">Save</span>
                        </button>
                        <button type="button" class="btn btn-outline btn-large share-btn" id="shareProductBtn" title="Copy product link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/>
                                <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
                            </svg>
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="detail-action-buttons">
                    <button class="btn btn-large btn-add-primary" disabled>Currently Out of Stock</button>
                    <button type="button"
                            class="btn btn-outline btn-large wishlist-btn"
                            data-wishlist-id="<?php echo (int)$product['id']; ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                        </svg>
                        <span class="wishlist-label">Save for Restock</span>
                    </button>
                </div>
            <?php endif; ?>

            <!-- Delivery & Assurance Mini Grid -->
            <div class="assurance-grid">
                <div class="assurance-item">
                    <strong>Estimated Delivery</strong>
                    <span>2&ndash;4 business days</span>
                </div>
                <div class="assurance-item">
                    <strong>Payment Option</strong>
                    <span>Cash on Delivery</span>
                </div>
                <div class="assurance-item">
                    <strong>Return Policy</strong>
                    <span>30-day easy returns</span>
                </div>
                <div class="assurance-item">
                    <strong>Customer Support</strong>
                    <span>Mon&ndash;Sat assistance</span>
                </div>
            </div>
        </div>
    </section>

    <!-- PRODUCT DETAILS TABS -->
    <section class="product-tabs-card" id="reviews-section">
        <div class="tab-nav" role="tablist" aria-label="Product information">
            <button type="button" class="tab-btn active" role="tab" aria-selected="true" data-tab="overview">
                Description &amp; Highlights
            </button>
            <button type="button" class="tab-btn" role="tab" aria-selected="false" data-tab="specs">
                Specifications
            </button>
            <button type="button" class="tab-btn" role="tab" aria-selected="false" data-tab="shipping">
                Shipping &amp; Returns
            </button>
            <button type="button" class="tab-btn" role="tab" aria-selected="false" data-tab="reviews">
                Customer Reviews (<?php echo $rating['count']; ?>)
            </button>
        </div>

        <div class="tab-panels">
            <!-- Overview -->
            <div class="tab-panel active" id="tab-overview" role="tabpanel">
                <h3>About <?php echo e($product['name']); ?></h3>
                <p><?php echo nl2br(e($product['description'])); ?></p>
                <div class="overview-grid">
                    <div>
                        <h4>Key Features</h4>
                        <ul class="detail-highlights">
                            <?php foreach ($meta['highlights'] as $bullet): ?>
                                <li>
                                    <svg width="17" height="17" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    <span><?php echo e($bullet); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="overview-note-box">
                        <h4>Why Customers Love It</h4>
                        <p>Rated <strong><?php echo number_format($rating['score'], 1); ?>/5.0</strong> across <?php echo $rating['count']; ?> verified reviews. Ships directly from our central warehouse with live inventory protection.</p>
                    </div>
                </div>
            </div>

            <!-- Specifications -->
            <div class="tab-panel" id="tab-specs" role="tabpanel">
                <h3>Product Specifications</h3>
                <table class="specs-table">
                    <tbody>
                        <?php foreach ($meta['specs'] as $label => $value): ?>
                            <tr>
                                <th><?php echo e($label); ?></th>
                                <td><?php echo e($value); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Shipping & Returns -->
            <div class="tab-panel" id="tab-shipping" role="tabpanel">
                <h3>Shipping &amp; Return Policy</h3>
                <div class="shipping-info-grid">
                    <div class="shipping-info-box">
                        <h4>Standard &amp; Free Shipping</h4>
                        <p>Orders totaling <strong>$50.00 or more</strong> qualify automatically for Free Express Delivery. Orders under $50 have a flat $5.00 shipping estimate at checkout.</p>
                    </div>
                    <div class="shipping-info-box">
                        <h4>Cash on Delivery</h4>
                        <p>No card required online. Pay in cash directly when your package arrives at your delivery address.</p>
                    </div>
                    <div class="shipping-info-box">
                        <h4>30-Day Returns</h4>
                        <p>Not quite right? Contact our support team with your Order ID within 30 days of delivery for an easy replacement or return.</p>
                    </div>
                </div>
            </div>

            <!-- Reviews -->
            <div class="tab-panel" id="tab-reviews" role="tabpanel">
                <div class="reviews-layout" data-review-product="<?php echo (int)$product['id']; ?>">
                    <div class="reviews-summary">
                        <div class="big-score"><?php echo number_format($rating['score'], 1); ?></div>
                        <?php echo render_stars($rating['score']); ?>
                        <p>Based on <?php echo $rating['count']; ?> reviews</p>

                        <form class="review-form" id="productReviewForm">
                            <h4>Write a Review</h4>
                            <label for="revName">Your Name</label>
                            <input type="text" id="revName" placeholder="e.g. Sarah M." required>

                            <label for="revRating">Rating</label>
                            <select id="revRating">
                                <option value="5">5 Stars - Excellent</option>
                                <option value="4">4 Stars - Very Good</option>
                                <option value="3">3 Stars - Good</option>
                                <option value="2">2 Stars - Fair</option>
                                <option value="1">1 Star - Poor</option>
                            </select>

                            <label for="revText">Comment</label>
                            <textarea id="revText" rows="3" placeholder="Share your experience with this item..." required></textarea>

                            <button type="submit" class="btn btn-small btn-block">Submit Review</button>
                        </form>
                    </div>

                    <div class="reviews-list" id="reviewsList">
                        <article class="review-card">
                            <div class="review-head">
                                <strong>Omar K.</strong>
                                <span class="verified-pill">Verified Buyer</span>
                            </div>
                            <div class="review-stars"><?php echo render_stars(5); ?></div>
                            <p>Exactly as described and arrived within 2 days. Quality feels solid and Cash on Delivery made ordering super smooth.</p>
                        </article>
                        <article class="review-card">
                            <div class="review-head">
                                <strong>Nadia H.</strong>
                                <span class="verified-pill">Verified Buyer</span>
                            </div>
                            <div class="review-stars"><?php echo render_stars(4.7); ?></div>
                            <p>Great value for the price. Packaging was neat and the product works/fits wonderfully right out of the box.</p>
                        </article>
                        <article class="review-card">
                            <div class="review-head">
                                <strong>Karim T.</strong>
                                <span class="verified-pill">Verified Buyer</span>
                            </div>
                            <div class="review-stars"><?php echo render_stars(4.5); ?></div>
                            <p>Good build quality and quick delivery. Would definitely recommend checking out ShopEasy's other items too.</p>
                        </article>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- YOU MAY ALSO LIKE -->
    <?php if (!empty($recommended_products)): ?>
        <section class="section">
            <div class="section-head">
                <div>
                    <span class="section-kicker">Personalized Picks</span>
                    <h2 class="section-title">You May Also Like</h2>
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

<?php endif; ?>

<?php include 'includes/footer.php'; ?>
