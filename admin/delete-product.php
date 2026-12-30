<?php

require_once __DIR__ . '/includes/admin-auth.php';
require_once __DIR__ . '/../config/database.php';
require_admin_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {

    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}

redirect('products.php?msg=deleted');
