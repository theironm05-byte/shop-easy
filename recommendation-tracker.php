<?php

// Save user interaction (view, favorite, review, purchase)
function track_user_interaction($conn, $user_id, $product_id, $interaction_type)
{
    $user_id    = (int)$user_id;
    $product_id = (int)$product_id;
    $allowed    = ['view', 'favorite', 'review', 'purchase'];

    if ($user_id <= 0 || $product_id <= 0 || !in_array($interaction_type, $allowed, true)) {
        return false;
    }

    try {
        // Prevent duplicate favorite rows for the same user and product
        if ($interaction_type === 'favorite') {
            $check = $conn->prepare(
                "SELECT id FROM user_product_interactions
                 WHERE user_id = ? AND product_id = ? AND interaction_type = 'favorite'
                 LIMIT 1"
            );
            $check->bind_param('ii', $user_id, $product_id);
            $check->execute();
            if ($check->get_result()->fetch_assoc()) {
                return true;
            }
        }

        $stmt = $conn->prepare(
            "INSERT INTO user_product_interactions (user_id, product_id, interaction_type)
             VALUES (?, ?, ?)"
        );
        $stmt->bind_param('iis', $user_id, $product_id, $interaction_type);
        return $stmt->execute();
    } catch (mysqli_sql_exception $e) {
        return false;
    }
}

// Handle AJAX POST requests from JavaScript
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/includes/functions.php';
    require_once __DIR__ . '/includes/auth.php';

    header('Content-Type: application/json; charset=UTF-8');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['recorded' => false, 'reason' => 'method_not_allowed']);
        exit;
    }

    if (!is_logged_in()) {
        echo json_encode(['recorded' => false, 'reason' => 'not_logged_in']);
        exit;
    }

    $input = $_POST;
    if (empty($input)) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $input = $decoded;
        }
    }

    $product_id       = isset($input['product_id']) ? (int)$input['product_id'] : 0;
    $interaction_type = trim($input['interaction_type'] ?? '');

    if ($interaction_type === 'unfavorite' && $product_id > 0) {
        $stmt = $conn->prepare(
            "DELETE FROM user_product_interactions
             WHERE user_id = ? AND product_id = ? AND interaction_type = 'favorite'"
        );
        $uid = (int)$_SESSION['user_id'];
        $stmt->bind_param('ii', $uid, $product_id);
        $ok = $stmt->execute();
        echo json_encode(['recorded' => $ok]);
        exit;
    }

    $ok = track_user_interaction($conn, (int)$_SESSION['user_id'], $product_id, $interaction_type);

    echo json_encode(['recorded' => $ok]);
    exit;
}
