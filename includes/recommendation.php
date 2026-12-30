
<?php

// Step 1: Calculate User-Product Scores
function get_user_scores($conn) {

    $sql = "SELECT user_id, product_id,
            SUM(CASE interaction_type
                WHEN 'view' THEN 1
                WHEN 'favorite' THEN 3
                WHEN 'review' THEN 4
                WHEN 'purchase' THEN 5
                ELSE 0

                
            END) AS score
            FROM user_product_interactions
            GROUP BY user_id, product_id";

    $result = $conn->query($sql);
    $users = [];

    while ($row = $result->fetch_assoc()) {
        $users[$row['user_id']][$row['product_id']] =
            (float)$row['score'];
    }

    return $users;
}

// Step 2: Calculate Cosine Similarity between two users

function cosine_similarity($a, $b) {

    $dot = 0;
    $sumA = 0;
    $sumB = 0;

    foreach ($a as $product => $score) {

        $sumA += $score * $score;

        if (isset($b[$product])) {
            $dot += $score * $b[$product];
        }
    }

    foreach ($b as $score) {
        $sumB += $score * $score;
    }

    $denominator = sqrt($sumA) * sqrt($sumB);

    if ($denominator == 0) {
        return 0;
    }

    return $dot / $denominator;
}

// Find similar users (Similarity > 0)
function get_similar_users($userId, $users) {

    $similar = [];
    $current = $users[$userId] ?? [];

    foreach ($users as $id => $scores) {

        if ($id == $userId) {
            continue;
        }

        $similarity = cosine_similarity($current, $scores);

        if ($similarity > 0) {
            $similar[$id] = $similarity;
        }
    }

    arsort($similar);

    return $similar;
}

// Step 3: Calculate Recommendation Scores
function get_recommendation_scores($similar, $users, $purchased) {

    $scores = [];
    $weights = [];

    foreach ($similar as $userId => $similarity) {

        foreach ($users[$userId] as $productId => $productScore) {

            if (isset($purchased[$productId])) {
                continue;
            }

            $scores[$productId] =
                ($scores[$productId] ?? 0) +
                ($similarity * $productScore);

            $weights[$productId] =
                ($weights[$productId] ?? 0) + $similarity;
        }
    }

    foreach ($scores as $productId => $score) {

        $scores[$productId] /= $weights[$productId];
    }

    arsort($scores);

    return $scores;
}

// Get products already purchased by the user
function get_purchased_products($conn, $userId) {

    $sql = "SELECT product_id
            FROM user_product_interactions
            WHERE user_id = ? AND interaction_type = 'purchase'

            UNION

            SELECT od.product_id
            FROM order_details od
            JOIN orders o ON o.id = od.order_id
            WHERE o.user_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $userId, $userId);
    $stmt->execute();

    $result = $stmt->get_result();
    $purchased = [];

    while ($row = $result->fetch_assoc()) {
        $purchased[$row['product_id']] = true;
    }

    $stmt->close();

    return $purchased;
}

// Fallback: Recently added products for new users
function get_fallback_products($conn, $limit, $purchased, $exclude = 0) {

    $result = $conn->query(
        "SELECT p.*, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON p.category_id = c.id
         ORDER BY p.id DESC"
    );

    $products = [];

    while ($row = $result->fetch_assoc()) {

        $id = $row['id'];

        if ($id == $exclude || isset($purchased[$id])) {
            continue;
        }

        $products[] = $row;

        if (count($products) >= $limit) {
            break;
        }
    }

    return $products;
}

// Main Recommendation Function
function get_recommended_products($conn, $userId, $limit = 4, $exclude = 0) {

    $purchased = [];

    if ($userId <= 0) {
        return get_fallback_products($conn, $limit, [], $exclude);
    }

    $purchased = get_purchased_products($conn, $userId);

    $users = get_user_scores($conn);

    if (empty($users[$userId])) {
        return get_fallback_products($conn, $limit, $purchased, $exclude);
    }

    $similar = get_similar_users($userId, $users);

    if (empty($similar)) {
        return get_fallback_products($conn, $limit, $purchased, $exclude);
    }

    $scores = get_recommendation_scores($similar, $users, $purchased);

    unset($scores[$exclude]);

    if (empty($scores)) {
        return get_fallback_products($conn, $limit, $purchased, $exclude);
    }

    $ids = array_slice(array_keys($scores), 0, $limit);

    $idList = implode(',', array_map('intval', $ids));

    $result = $conn->query(
        "SELECT p.*, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON p.category_id = c.id
         WHERE p.id IN ($idList)"
    );

    $products = [];

    while ($row = $result->fetch_assoc()) {
        $products[$row['id']] = $row;
    }

    $recommended = [];

    foreach ($ids as $id) {
        if (isset($products[$id])) {
            $recommended[] = $products[$id];
        }
    }

    return $recommended ?: get_fallback_products(
        $conn, $limit, $purchased, $exclude
    );
}

?>
