<?php
/**
 * config/recommendations.php — Product & service recommendation logic.
 */

function getPersonalizedRecommendations($conn, $customer_id, $limit = 6)
{
    $recommendations = [
        'products' => [],
        'services' => [],
        'message'  => ''
    ];

    $customer_stmt = $conn->prepare("SELECT vehicle_info, email FROM customers WHERE id = ?");
    $customer_stmt->bind_param("i", $customer_id);
    $customer_stmt->execute();
    $customer = $customer_stmt->get_result()->fetch_assoc();
    $customer_stmt->close();

    // Get previously purchased item IDs
    $order_items_stmt = $conn->prepare("
        SELECT DISTINCT supply_id FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        WHERE o.customer_id = ?
        LIMIT 20
    ");
    $order_items_stmt->bind_param("i", $customer_id);
    $order_items_stmt->execute();
    $purchased_item_ids = [];
    $result = $order_items_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $purchased_item_ids[] = (int) $row['supply_id'];
    }
    $order_items_stmt->close();

    // Build safe parameterized exclusion query
    $exclude_ids = array_merge($purchased_item_ids, [0]);
    $placeholders = implode(',', array_fill(0, count($exclude_ids), '?'));
    $types = str_repeat('i', count($exclude_ids)) . 'i'; // +1 for $limit

    $has_dss_score = false;
    $has_avg_rating = false;
    $has_total_reviews = false;

    $column_result = $conn->query("SHOW COLUMNS FROM auto_supplies");
    if ($column_result) {
        while ($column = $column_result->fetch_assoc()) {
            $field = (string) ($column['Field'] ?? '');
            if ($field === 'dss_score') {
                $has_dss_score = true;
            }
            if ($field === 'avg_rating') {
                $has_avg_rating = true;
            }
            if ($field === 'total_reviews') {
                $has_total_reviews = true;
            }
        }
        $column_result->close();
    }

    $dss_select = $has_dss_score ? 'COALESCE(s.dss_score, 0)' : '0';
    $rating_select = $has_avg_rating ? 'COALESCE(s.avg_rating, 0)' : '0';
    $reviews_select = $has_total_reviews ? 'COALESCE(s.total_reviews, 0)' : '0';

    $popular_stmt = $conn->prepare("
        SELECT s.id, s.part_name, s.description, s.unit_price, s.quantity,
               (SELECT COUNT(*) FROM order_items WHERE supply_id = s.id) as popularity,
               {$dss_select} as dss_score,
               {$rating_select} as avg_rating,
               {$reviews_select} as total_reviews,
               (
                    ((SELECT COUNT(*) FROM order_items WHERE supply_id = s.id) * 0.35)
                    + ({$dss_select} * 0.45)
                    + (({$rating_select} * 20) * 0.20)
               ) as blended_score
        FROM auto_supplies s
        WHERE s.status = 'active'
        AND s.quantity > 0
        AND s.id NOT IN ($placeholders)
        ORDER BY blended_score DESC, popularity DESC, s.quantity DESC
        LIMIT ?
    ");
    $bind_params = array_merge($exclude_ids, [$limit]);
    $popular_stmt->bind_param($types, ...$bind_params);
    $popular_stmt->execute();
    $result = $popular_stmt->get_result();
    $recommendations['products'] = $result->fetch_all(MYSQLI_ASSOC);
    $popular_stmt->close();

    // Service recommendations
    $services_stmt = $conn->prepare("
        SELECT id, service_type, description, price, duration_minutes
        FROM auto_services
        WHERE status = 'available'
        ORDER BY price ASC
        LIMIT ?
    ");
    $services_stmt->bind_param("i", $limit);
    $services_stmt->execute();
    $result = $services_stmt->get_result();
    $recommendations['services'] = $result->fetch_all(MYSQLI_ASSOC);
    $services_stmt->close();

    $vehicle_info = $customer['vehicle_info'] ?? 'your vehicle';
    if (count($purchased_item_ids) == 0) {
        $recommendations['message'] = "Welcome! Here are some popular items and services for $vehicle_info.";
    } else {
        $recommendations['message'] = "Based on your vehicle, purchase history, and product ratings, we recommend these items.";
    }

    return $recommendations;
}

function getTrendingItems($conn, $limit = 4)
{
    $stmt = $conn->prepare("
        SELECT s.id, s.part_name, s.unit_price, s.quantity,
               COUNT(oi.id) as order_count
        FROM auto_supplies s
        JOIN order_items oi ON s.id = oi.supply_id
        JOIN orders o ON oi.order_id = o.id
        WHERE o.order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        AND s.status = 'active'
        AND s.quantity > 0
        GROUP BY s.id
        ORDER BY order_count DESC
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $trending = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $trending;
}

function getLowStockAlerts($conn, $limit = 5)
{
    $stmt = $conn->prepare("
        SELECT id, part_name, quantity, min_stock, unit_price
        FROM auto_supplies
        WHERE quantity <= min_stock
        AND status = 'active'
        ORDER BY quantity ASC
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $low_stock = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $low_stock;
}
