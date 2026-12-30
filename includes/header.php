<?php

$page_title   = $page_title ?? 'ShopEasy';
$current_page = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$nav_search   = ($current_page === 'products.php' && isset($_GET['search'])) ? trim($_GET['search']) : '';
$flash        = function_exists('get_flash') ? get_flash() : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title); ?> | ShopEasy</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=<?php echo @filemtime(__DIR__ . '/../css/style.css') ?: time(); ?>">
    <script>
        window.SHOPEASY_USER_ID = <?php echo is_logged_in() ? (int)$_SESSION['user_id'] : 0; ?>;
        window.SHOPEASY_WISHLIST = <?php echo json_encode((is_logged_in() && isset($conn)) ? get_user_wishlist_ids($conn, $_SESSION['user_id']) : []); ?>;
    </script>
</head>
<body>

<!-- TOP ANNOUNCEMENT BAR -->
<div class="announcement-bar">
    <div class="container announcement-inner">
        <span>Free express shipping on orders over <strong>$50</strong></span>
        <span class="announcement-sep" aria-hidden="true">&bull;</span>
        <span>Cash on Delivery available nationwide</span>
        <span class="announcement-sep hide-sm" aria-hidden="true">&bull;</span>
        <span class="hide-sm">30-day easy returns</span>
    </div>
</div>

<!-- NAVIGATION BAR -->
<header class="navbar">
    <div class="container nav-inner">
        <a href="index.php" class="logo" aria-label="ShopEasy Home">
            <span class="logo-mark" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M11 11V8.5C11 5.73858 13.2386 3.5 16 3.5C18.7614 3.5 21 5.73858 21 8.5V11" stroke="white" stroke-width="2.4" stroke-linecap="round"/>
                    <path d="M6.5 11.5C6.5 10.6716 7.17157 10 8 10H24C24.8284 10 25.5 10.6716 25.5 11.5L26.8 24.5C26.94 25.9 25.84 27.1 24.43 27.1H7.57C6.16 27.1 5.06 25.9 5.2 24.5L6.5 11.5Z" fill="white" fill-opacity="0.16" stroke="white" stroke-width="2.2" stroke-linejoin="round"/>
                    <path d="M16 14.5L17.1 17.4L20 18.5L17.1 19.6L16 22.5L14.9 19.6L12 18.5L14.9 17.4L16 14.5Z" fill="#fbbf24"/>
                </svg>
            </span>
            <span class="logo-wordmark">Shop<em>Easy</em></span>
        </a>

        <!-- Global store search -->
        <form method="get" action="products.php" class="nav-search" role="search">
            <svg class="nav-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="search" name="search" placeholder="Search headphones, shoes, watches..."
                   value="<?php echo e($nav_search); ?>" aria-label="Search products">
            <button type="submit" class="nav-search-btn">Search</button>
        </form>

        <!-- Hamburger button (mobile) -->
        <button class="nav-toggle" id="navToggle" aria-label="Toggle Menu" aria-expanded="false">&#9776;</button>

        <!-- Navigation links & utility actions -->
        <nav class="nav-links" id="navLinks">
            <a href="index.php" class="<?php echo $current_page === 'index.php' ? 'active' : ''; ?>">Home</a>
            <a href="products.php" class="<?php echo ($current_page === 'products.php' || $current_page === 'product-details.php') ? 'active' : ''; ?>">Shop</a>
            <a href="index.php#categories">Categories</a>
            <a href="about.php" class="<?php echo $current_page === 'about.php' ? 'active' : ''; ?>">About</a>
            <a href="contact.php" class="<?php echo $current_page === 'contact.php' ? 'active' : ''; ?>">Contact</a>

            <div class="nav-divider" aria-hidden="true"></div>

            <a href="cart.php" class="cart-link <?php echo $current_page === 'cart.php' ? 'active' : ''; ?>" title="Shopping Cart">
                <svg class="nav-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>
                <span>Cart</span>
                <span class="cart-badge"><?php echo cart_count(); ?></span>
            </a>

            <?php if (is_logged_in()): ?>
                <a href="account.php" class="nav-user <?php echo ($current_page === 'account.php' || $current_page === 'orders.php') ? 'active' : ''; ?>">
                    <svg class="nav-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                    </svg>
                    <?php echo e($_SESSION['user_name']); ?>
                </a>
                <a href="logout.php" class="btn btn-outline btn-small">Logout</a>
            <?php else: ?>
                <a href="login.php" class="<?php echo $current_page === 'login.php' ? 'active' : ''; ?>">Login</a>
                <a href="register.php" class="btn btn-small">Sign Up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<!-- Page content starts here -->
<main class="container page-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash['type'] === 'error' ? 'error' : 'success'; ?> flash-banner">
            <span><?php echo e($flash['message']); ?></span>
            <?php if ($flash['type'] === 'success' && $current_page !== 'cart.php'): ?>
                <a href="cart.php" class="link">View Cart &rarr;</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
