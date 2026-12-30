<?php

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$page_title = 'About';
include 'includes/header.php';
?>

<h1 class="page-title">About ShopEasy</h1>

<div class="text-page">
    <p><strong>ShopEasy</strong> is your everyday online destination for curated
       electronics, comfortable clothing, durable footwear, stylish accessories,
       and top reads &mdash; all in one simple and reliable storefront.</p>

    <h2>What makes ShopEasy different</h2>
    <ul>
        <li>Curated products across Electronics, Clothing, Shoes, Accessories, and Books.</li>
        <li>Personalized product recommendations tailored to your browsing and shopping interests.</li>
        <li>Real-time stock availability so you always know what is ready to ship.</li>
        <li>Fast delivery with free shipping on orders over $50 and Cash on Delivery nationwide.</li>
        <li>30-day hassle-free returns and easy order tracking from your customer account.</li>
    </ul>

    <h2>Our shopping experience</h2>
    <p>From quick search and category filtering to seamless cart management and
       personalized picks, ShopEasy is designed to make online shopping fast,
       transparent, and convenient from browsing to doorstep delivery.</p>

    <p>Have a question about an item or your order? Visit our
       <a href="contact.php">Contact</a> page and our team will be happy to help.</p>
</div>

<?php include 'includes/footer.php'; ?>
