<?php

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

// Remove a wishlist item if requested
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['remove_wishlist_id'])) {
    $rem_id = (int)$_POST['remove_wishlist_id'];
    if ($rem_id > 0) {
        $del = $conn->prepare(
            "DELETE FROM user_product_interactions WHERE user_id = ? AND product_id = ? AND interaction_type = 'favorite'"
        );
        $del->bind_param('ii', $_SESSION['user_id'], $rem_id);
        $del->execute();
        set_flash('success', 'Removed product from your wishlist.');
    }
    redirect('account.php');
}

// Load user profile
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Load recent orders
$stmt = $conn->prepare(
    "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 5"
);
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$orders = $stmt->get_result();

// Load user's wishlist products
$wishStmt = $conn->prepare(
    "SELECT p.*, c.name AS category_name
     FROM products p
     INNER JOIN (
         SELECT product_id, MAX(id) AS last_fav_id
         FROM user_product_interactions
         WHERE user_id = ? AND interaction_type = 'favorite'
         GROUP BY product_id
     ) f ON f.product_id = p.id
     LEFT JOIN categories c ON p.category_id = c.id
     ORDER BY f.last_fav_id DESC"
);
$wishStmt->bind_param('i', $_SESSION['user_id']);
$wishStmt->execute();
$wishlist = $wishStmt->get_result();

$page_title = 'My Account';
include 'includes/header.php';
?>

<h1 class="page-title">My Account</h1>

<div class="account-grid">
    <!-- Profile card -->
    <div class="card profile-card">
        <h2>Profile</h2>
        <p><strong>Name:</strong> <?php echo e($user['name']); ?></p>
        <p><strong>Email:</strong> <?php echo e($user['email']); ?></p>
        <p><strong>Member since:</strong> <?php echo date('d M Y', strtotime($user['created_at'])); ?></p>
        <a href="logout.php" class="btn btn-small">Logout</a>
    </div>

    <!-- Recent orders card -->
    <div class="card orders-card">
        <div class="card-head">
            <h2>Recent Orders</h2>
            <a href="orders.php" class="btn btn-small btn-outline">View All Orders</a>
        </div>

        <?php if ($orders->num_rows === 0): ?>
            <p class="empty-message">You have not placed any orders yet.
               <a href="products.php">Start shopping</a>.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($order = $orders->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo (int)$order['id']; ?></td>
                            <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                            <td><?php echo money($order['total_amount']); ?></td>
                            <td><span class="badge status-<?php echo strtolower($order['status']); ?>">
                                <?php echo e($order['status']); ?></span></td>
                            <td><a href="orders.php?id=<?php echo (int)$order['id']; ?>" class="link">View</a></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- My Wishlist section -->
<section class="section" id="wishlist">
    <div class="section-head">
        <div>
            <span class="section-kicker">Saved Items</span>
            <h2 class="section-title">My Wishlist (<?php echo (int)$wishlist->num_rows; ?>)</h2>
        </div>
        <a href="products.php" class="section-link">Browse More Products &rarr;</a>
    </div>

    <?php if ($wishlist->num_rows === 0): ?>
        <div class="empty-state-card">
            <h3>Your wishlist is empty</h3>
            <p>Click the heart icon on any product to save it to your wishlist.</p>
            <a href="products.php" class="btn">Explore Products</a>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php while ($wish = $wishlist->fetch_assoc()): ?>
                <div style="display:flex; flex-direction:column; gap:8px;">
                    <?php render_product_card($wish); ?>
                    <form method="post" action="account.php">
                        <input type="hidden" name="remove_wishlist_id" value="<?php echo (int)$wish['id']; ?>">
                        <button type="submit" class="btn btn-small btn-outline btn-block">Remove from Wishlist</button>
                    </form>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
