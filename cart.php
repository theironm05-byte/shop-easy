<?php

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['remove_id'])) {
        $remove_id = (int)$_POST['remove_id'];
        unset($_SESSION['cart'][$remove_id]);
        set_flash('success', 'Item removed from your cart.');
        redirect('cart.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $quantity   = (int)($_POST['quantity'] ?? 1);
        if ($quantity < 1) {
            $quantity = 1;
        }

        $stmt = $conn->prepare("SELECT name, stock FROM products WHERE id = ?");
        $stmt->bind_param('i', $product_id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();

        if ($product) {
            $already = $_SESSION['cart'][$product_id] ?? 0;
            $newQty  = $already + $quantity;

            if ($newQty > $product['stock']) {
                $newQty = (int)$product['stock'];
            }
            if ($newQty > 0) {
                $_SESSION['cart'][$product_id] = $newQty;
                set_flash('success', $product['name'] . ' was added to your cart.');
            } else {
                set_flash('error', 'Sorry, that item is currently out of stock.');
            }
        }
        redirect('cart.php');
    }

    if ($action === 'update') {
        $quantities = $_POST['qty'] ?? [];
        foreach ($quantities as $product_id => $qty) {
            $product_id = (int)$product_id;
            $qty        = (int)$qty;

            if ($qty <= 0) {
                unset($_SESSION['cart'][$product_id]);
                continue;
            }

            $stmt = $conn->prepare("SELECT stock FROM products WHERE id = ?");
            $stmt->bind_param('i', $product_id);
            $stmt->execute();
            $product = $stmt->get_result()->fetch_assoc();
            if ($product) {
                if ($qty > $product['stock']) {
                    $qty = (int)$product['stock'];
                }
                $_SESSION['cart'][$product_id] = $qty;
            }
        }
        set_flash('success', 'Your cart quantities were updated.');
        redirect('cart.php');
    }

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        set_flash('success', 'Your shopping cart has been cleared.');
        redirect('cart.php');
    }
}

$cart_items = [];
$subtotal   = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $product_id => $qty) {
        $stmt = $conn->prepare(
            "SELECT p.*, c.name AS category_name
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             WHERE p.id = ?"
        );
        $stmt->bind_param('i', $product_id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();

        if ($product) {
            $lineTotal  = $product['price'] * $qty;
            $subtotal  += $lineTotal;
            $product['cart_qty']   = $qty;
            $product['line_total'] = $lineTotal;
            $cart_items[] = $product;
        } else {
            unset($_SESSION['cart'][$product_id]);
        }
    }
}

$free_ship_threshold = 50.00;
$remaining_for_free  = max(0, $free_ship_threshold - $subtotal);
$ship_progress       = $subtotal > 0 ? min(100, (int)round(($subtotal / $free_ship_threshold) * 100)) : 0;

$page_title = 'Shopping Cart';
include 'includes/header.php';
?>

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="index.php">Home</a>
    <span>/</span>
    <span class="current">Shopping Cart</span>
</nav>

<div class="catalog-header">
    <div>
        <h1 class="page-title">Shopping Cart</h1>
        <p class="catalog-subtitle">
            <?php echo cart_count(); ?> <?php echo cart_count() === 1 ? 'item' : 'items'; ?> currently in your bag
        </p>
    </div>
    <a href="products.php" class="btn btn-outline btn-small">&larr; Continue Shopping</a>
</div>

<?php if (empty($cart_items)): ?>
    <div class="empty-state-card">
        <h3>Your cart is currently empty</h3>
        <p>Explore our latest electronics, clothing, shoes, accessories, and books to get started.</p>
        <a href="products.php" class="btn btn-large">Browse Store</a>
    </div>
<?php else: ?>

    <div class="cart-layout">
        <!-- Left: Cart Items -->
        <div class="cart-items-col">
            <form method="post" action="cart.php">
                <input type="hidden" name="action" value="update">

                <table class="data-table cart-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                            <tr>
                                <td class="cart-product">
                                    <a href="product-details.php?id=<?php echo (int)$item['id']; ?>" class="cart-thumb-link">
                                        <img src="images/<?php echo e($item['image']); ?>"
                                             alt="<?php echo e($item['name']); ?>"
                                             onerror="this.onerror=null;this.src='images/placeholder.svg';">
                                    </a>
                                    <div>
                                        <span class="cart-cat-label"><?php echo e($item['category_name'] ?? 'Item'); ?></span>
                                        <a href="product-details.php?id=<?php echo (int)$item['id']; ?>" class="cart-item-title">
                                            <?php echo e($item['name']); ?>
                                        </a>
                                    </div>
                                </td>
                                <td><?php echo money($item['price']); ?></td>
                                <td>
                                    <div class="qty-stepper qty-stepper-sm">
                                        <button type="button" class="qty-step-btn" data-step="-1" aria-label="Decrease">&minus;</button>
                                        <input type="number"
                                               name="qty[<?php echo (int)$item['id']; ?>]"
                                               value="<?php echo (int)$item['cart_qty']; ?>"
                                               min="0" max="<?php echo (int)$item['stock']; ?>"
                                               data-max-stock="<?php echo (int)$item['stock']; ?>"
                                               class="qty-input">
                                        <button type="button" class="qty-step-btn" data-step="1" aria-label="Increase">+</button>
                                    </div>
                                </td>
                                <td><strong><?php echo money($item['line_total']); ?></strong></td>
                                <td>
                                    <button type="submit" name="remove_id" value="<?php echo (int)$item['id']; ?>"
                                            class="btn btn-small btn-outline btn-danger"
                                            onclick="return confirm('Remove this item from the cart?');">
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="cart-buttons">
                    <button type="submit" class="btn btn-outline">Update Quantities</button>
                </div>
            </form>
        </div>

        <!-- Right: Summary Card -->
        <aside class="cart-summary-col">
            <div class="cart-summary">
                <h2>Order Summary</h2>

                <!-- Free shipping progress bar -->
                <div class="free-ship-box">
                    <?php if ($remaining_for_free <= 0): ?>
                        <p class="free-ship-msg unlocked">You unlocked <strong>FREE Express Shipping!</strong></p>
                    <?php else: ?>
                        <p class="free-ship-msg">Add <strong><?php echo money($remaining_for_free); ?></strong> more for <strong>FREE Shipping</strong></p>
                    <?php endif; ?>
                    <div class="stock-bar-track" aria-hidden="true">
                        <div class="stock-bar-fill <?php echo $remaining_for_free <= 0 ? 'ok' : 'mid'; ?>"
                             style="width: <?php echo $ship_progress; ?>%"></div>
                    </div>
                </div>

                <div class="summary-line">
                    <span>Items (<?php echo cart_count(); ?>)</span>
                    <strong><?php echo money($subtotal); ?></strong>
                </div>
                <div class="summary-line">
                    <span>Delivery</span>
                    <strong><?php echo $remaining_for_free <= 0 ? 'Free' : 'Calculated at COD'; ?></strong>
                </div>
                <div class="summary-line total">
                    <span>Estimated Total</span>
                    <strong><?php echo money($subtotal); ?></strong>
                </div>

                <div class="cart-summary-actions">
                    <a href="checkout.php" class="btn btn-large btn-block">Proceed to Checkout &rarr;</a>
                    <form method="post" action="cart.php" class="inline-form">
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="btn btn-outline btn-danger btn-block"
                                onclick="return confirm('Clear the whole cart?');">Clear Cart</button>
                    </form>
                </div>

                <p class="summary-note">Cash on Delivery &bull; 30-day easy returns</p>
            </div>
        </aside>
    </div>

<?php endif; ?>

<?php include 'includes/footer.php'; ?>
