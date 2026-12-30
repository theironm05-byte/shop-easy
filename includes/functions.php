<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($text)
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function money($amount)
{
    return '$' . number_format((float)$amount, 2);
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function short_text($text, $limit = 70)
{
    $text = trim($text ?? '');
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return mb_substr($text, 0, $limit) . '...';
}

function set_flash($type, $message)
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash()
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function cart_count()
{
    $count = 0;
    if (!empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $quantity) {
            $count += $quantity;
        }
    }
    return $count;
}

// Get favorited product IDs for the logged-in user
function get_user_wishlist_ids($conn, $user_id)
{
    $ids = [];
    $user_id = (int)$user_id;
    if (!$conn || $user_id <= 0) {
        return $ids;
    }

    try {
        $stmt = $conn->prepare(
            "SELECT DISTINCT product_id
             FROM user_product_interactions
             WHERE user_id = ? AND interaction_type = 'favorite'"
        );
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $ids[] = (string)(int)$row['product_id'];
        }
    } catch (mysqli_sql_exception $e) {
        return [];
    }

    return $ids;
}

function product_sku($id)
{
    return 'SE-' . str_pad((int)$id, 4, '0', STR_PAD_LEFT);
}

function product_rating($id)
{
    $id = max(1, (int)$id);
    $ratings = [4.8, 4.6, 4.9, 4.5, 4.7, 4.4, 4.8, 4.7];
    $counts  = [64, 42, 118, 37, 89, 29, 53, 76];
    $idx = $id % count($ratings);

    return [
        'score' => $ratings[$idx],
        'count' => $counts[$idx] + ($id * 3) % 25,
    ];
}

function render_stars($score)
{
    $full = (int)floor($score);
    $half = ($score - $full) >= 0.4 ? 1 : 0;
    $empty = max(0, 5 - $full - $half);

    $html = '<span class="star-group" aria-label="' . e(number_format($score, 1)) . ' out of 5 stars">';
    for ($i = 0; $i < $full; $i++) {
        $html .= '<svg class="star-icon filled" width="14" height="14" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>';
    }
    if ($half) {
        $html .= '<svg class="star-icon filled" width="14" height="14" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>';
    }
    for ($i = 0; $i < $empty; $i++) {
        $html .= '<svg class="star-icon" width="14" height="14" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>';
    }
    $html .= '</span>';
    return $html;
}

function category_icon_svg($name)
{
    $key = strtolower(trim($name ?? ''));
    if (strpos($key, 'electr') !== false || strpos($key, 'tech') !== false) {
        return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg>';
    }
    if (strpos($key, 'cloth') !== false || strpos($key, 'apparel') !== false || strpos($key, 'fashion') !== false) {
        return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.38 3.46L16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg>';
    }
    if (strpos($key, 'shoe') !== false || strpos($key, 'foot') !== false) {
        return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 16l2-8 5 3 4-4 5 7v4H4v-2z"/><path d="M4 18h16"/></svg>';
    }
    if (strpos($key, 'accessor') !== false || strpos($key, 'bag') !== false || strpos($key, 'watch') !== false) {
        return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="6"/><polyline points="12 9 12 12 14 13"/><path d="M9 6V3h6v3M9 18v3h6v-3"/></svg>';
    }
    if (strpos($key, 'book') !== false || strpos($key, 'read') !== false) {
        return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>';
    }
    return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>';
}

function get_product_details_meta($product)
{
    $cat = strtolower(trim($product['category_name'] ?? ''));
    $stock = (int)$product['stock'];
    $price = (float)$product['price'];

    $highlights = [
        'Quality-checked before dispatch for reliable everyday use',
        $price >= 50 ? 'Qualifies for FREE standard shipping automatically' : 'Free shipping on combined orders over $50.00',
        '30-day hassle-free returns in original condition',
        'Pay safely with Cash on Delivery at your doorstep',
    ];

    $specs = [
        'SKU'          => product_sku($product['id']),
        'Category'     => $product['category_name'] ?? 'Uncategorized',
        'Availability' => $stock > 0 ? "In Stock ({$stock} units ready)" : 'Currently Out of Stock',
        'Condition'    => 'Brand New, Factory Sealed',
    ];

    if (strpos($cat, 'electr') !== false) {
        $highlights[0] = 'Engineered for reliable performance and modern compatibility';
        $specs['Warranty'] = '1-Year Manufacturer Warranty';
        $specs['In the Box'] = $product['name'] . ', User Manual & Support Card';
    } elseif (strpos($cat, 'cloth') !== false) {
        $highlights[0] = 'Tailored everyday comfort with breathable, durable stitching';
        $specs['Care'] = 'Machine wash cold, gentle cycle';
        $specs['Fit'] = 'True-to-size modern classic fit';
    } elseif (strpos($cat, 'shoe') !== false) {
        $highlights[0] = 'Cushioned insole and high-grip outsole for all-day wear';
        $specs['Comfort'] = 'Ergonomic shock-absorbing sole';
        $specs['Sizing'] = 'Standard US/EU sizing';
    } elseif (strpos($cat, 'accessor') !== false) {
        $highlights[0] = 'Crafted with durable materials and clean everyday styling';
        $specs['Finish'] = 'Weather-resistant daily finish';
        $specs['Warranty'] = '6-Month Quality Guarantee';
    } elseif (strpos($cat, 'book') !== false) {
        $highlights[0] = 'Crisp print edition with durable binding and clear layout';
        $specs['Format'] = 'Paperback Edition';
        $specs['Language'] = 'English';
    }

    $specs['Shipping'] = '2–4 Business Days (Local Express)';
    $specs['Payment']  = 'Cash on Delivery';

    return [
        'highlights' => $highlights,
        'specs'      => $specs,
    ];
}

function render_product_card($p)
{
    $id      = (int)$p['id'];
    $stock   = (int)$p['stock'];
    $inStock = $stock > 0;
    $lowStock = $inStock && $stock <= 15;
    $rating  = product_rating($id);
    $detailUrl = 'product-details.php?id=' . $id;

    $quickData = json_encode([
        'id'          => $id,
        'name'        => $p['name'],
        'category'    => $p['category_name'] ?? 'Uncategorized',
        'price'       => money($p['price']),
        'rawPrice'    => (float)$p['price'],
        'stock'       => $stock,
        'image'       => 'images/' . ($p['image'] ?: 'placeholder.svg'),
        'description' => $p['description'] ?? '',
        'url'         => $detailUrl,
        'sku'         => product_sku($id),
        'rating'      => $rating['score'],
        'reviews'     => $rating['count'],
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    ?>
    <article class="product-card" data-product-id="<?php echo $id; ?>">
        <div class="product-image-wrap">
            <a href="<?php echo $detailUrl; ?>" class="product-image">
                <img src="images/<?php echo e($p['image']); ?>"
                     alt="<?php echo e($p['name']); ?>"
                     loading="lazy"
                     onerror="this.onerror=null;this.src='images/placeholder.svg';">
            </a>

            <div class="product-badges">
                <?php if (!$inStock): ?>
                    <span class="p-badge p-badge-out">Sold Out</span>
                <?php elseif ($lowStock): ?>
                    <span class="p-badge p-badge-low">Only <?php echo $stock; ?> left</span>
                <?php elseif ($id >= 15): ?>
                    <span class="p-badge p-badge-new">New</span>
                <?php endif; ?>
            </div>

            <div class="product-hover-tools">
                <button type="button"
                        class="icon-pill wishlist-btn"
                        data-wishlist-id="<?php echo $id; ?>"
                        aria-label="Save <?php echo e($p['name']); ?> to wishlist"
                        title="Save to Wishlist">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                    </svg>
                </button>
                <button type="button"
                        class="icon-pill quick-view-btn"
                        data-product='<?php echo $quickData; ?>'
                        aria-label="Quick view <?php echo e($p['name']); ?>"
                        title="Quick View">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="product-info">
            <div class="product-top-row">
                <span class="product-category"><?php echo e($p['category_name'] ?? 'Uncategorized'); ?></span>
                <span class="product-rating-mini" title="<?php echo number_format($rating['score'], 1); ?> out of 5">
                    <?php echo render_stars($rating['score']); ?>
                    <span>(<?php echo $rating['count']; ?>)</span>
                </span>
            </div>

            <h3 class="product-name">
                <a href="<?php echo $detailUrl; ?>"><?php echo e($p['name']); ?></a>
            </h3>

            <p class="product-desc"><?php echo e(short_text($p['description'], 75)); ?></p>

            <div class="product-meta">
                <div class="price-block">
                    <span class="product-price"><?php echo money($p['price']); ?></span>
                    <?php if ((float)$p['price'] >= 50): ?>
                        <span class="free-ship-tag">Free Shipping</span>
                    <?php endif; ?>
                </div>
                <?php if ($inStock): ?>
                    <span class="stock in-stock"><span class="dot"></span> In Stock</span>
                <?php else: ?>
                    <span class="stock out-stock"><span class="dot"></span> Out of Stock</span>
                <?php endif; ?>
            </div>

            <div class="product-actions">
                <?php if ($inStock): ?>
                    <form method="post" action="cart.php" class="inline-form">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?php echo $id; ?>">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" class="btn btn-small btn-cart-add">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                            </svg>
                            Add to Cart
                        </button>
                    </form>
                <?php else: ?>
                    <button class="btn btn-small" disabled>Out of Stock</button>
                <?php endif; ?>
                <a href="<?php echo $detailUrl; ?>" class="btn btn-outline btn-small">Details</a>
            </div>
        </div>
    </article>
    <?php
}
