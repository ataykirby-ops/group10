<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../config/db.php';

header('Location: ../customer_bookings.php?info=' . urlencode('Reviews are no longer available.'));
exit();

// Check if customer is logged in
if (!isset($_SESSION['customer_id'])) {
    header('Location: ../index.php?type=customer');
    exit();
}

$customer_id = $_SESSION['customer_id'];

// Validate required fields
if (empty($_POST['booking_id'] ?? '') || empty($_POST['shop_id'] ?? '') || empty($_POST['rating'] ?? '')) {
    header('Location: ../customer_bookings.php?error=missing_fields');
    exit();
}

$booking_id = intval($_POST['booking_id']);
$shop_id = intval($_POST['shop_id']);
$rating = intval($_POST['rating']);
$review_text = trim($_POST['review_text'] ?? '');

// Validate rating (1-5)
if ($rating < 1 || $rating > 5) {
    header('Location: ../customer_leave_review.php?booking_id=' . $booking_id . '&error=invalid_rating');
    exit();
}

// Limit review text to 500 characters
$review_text = substr($review_text, 0, 500);

// Verify booking exists and belongs to customer
$stmt = $conn->prepare("SELECT id, status FROM bookings WHERE id = ? AND customer_id = ? AND shop_id = ?");
$stmt->bind_param("iii", $booking_id, $customer_id, $shop_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    error_log("[ERROR] Review submission - Invalid booking: {$booking_id} for customer {$customer_id}");
    header('Location: ../customer_bookings.php?error=booking_not_found');
    exit();
}

// Check if already reviewed
$review_check = $conn->prepare("SELECT id FROM shop_ratings WHERE booking_id = ? AND customer_id = ? AND shop_id = ?");
$review_check->bind_param("iii", $booking_id, $customer_id, $shop_id);
$review_check->execute();
if ($review_check->get_result()->num_rows > 0) {
    error_log("[ERROR] Review submission - Duplicate review for booking {$booking_id}");
    $review_check->close();
    header('Location: ../customer_bookings.php?error=already_reviewed');
    exit();
}
$review_check->close();

$conn->begin_transaction();

try {
    // Insert review
    $insert_stmt = $conn->prepare("
        INSERT INTO shop_ratings (
            shop_id, customer_id, booking_id, rating, review_text, 
            is_helpful_count, created_at
        ) VALUES (?, ?, ?, ?, ?, 0, NOW())
    ");
    
    $insert_stmt->bind_param(
        "iiis",
        $shop_id,
        $customer_id,
        $booking_id,
        $rating
    );
    
    // Adjust binding for text
    $insert_stmt->bind_param(
        "iiiss",
        $shop_id,
        $customer_id,
        $booking_id,
        $rating,
        $review_text
    );
    
    if (!$insert_stmt->execute()) {
        throw new Exception("Failed to insert review: " . $insert_stmt->error);
    }
    
    $insert_stmt->close();

    // Update shop average rating and calculate DSS score
    $rating_stmt = $conn->prepare("
        SELECT AVG(rating) as avg_rating, COUNT(*) as review_count 
        FROM shop_ratings WHERE shop_id = ?
    ");
    $rating_stmt->bind_param("i", $shop_id);
    $rating_stmt->execute();
    $rating_result = $rating_stmt->get_result()->fetch_assoc();
    $rating_stmt->close();

    $avg_rating = round($rating_result['avg_rating'], 2);
    $review_count = $rating_result['review_count'];

    // Update shop rating
    $update_shop = $conn->prepare("
        UPDATE shops 
        SET avg_rating = ?, review_count = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $update_shop->bind_param("dii", $avg_rating, $review_count, $shop_id);
    
    if (!$update_shop->execute()) {
        throw new Exception("Failed to update shop rating: " . $update_shop->error);
    }
    
    $update_shop->close();

    // Log audit entry
    $log_data = json_encode([
        'booking_id' => $booking_id,
        'shop_id' => $shop_id,
        'rating' => $rating,
        'has_review' => !empty($review_text),
        'shop_avg_rating' => $avg_rating,
        'shop_review_count' => $review_count
    ]);
    
    $log_stmt = $conn->prepare("
        INSERT INTO audit_logs (customer_id, action, description, metadata, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    $action = 'REVIEW_SUBMITTED';
    $description = 'Customer submitted review for booking #' . $booking_id;
    
    $log_stmt->bind_param(
        "isss",
        $customer_id,
        $action,
        $description,
        $log_data
    );
    
    $log_stmt->execute();
    $log_stmt->close();

    // Commit transaction
    $conn->commit();

    error_log("[OK] Review submitted successfully - Booking: {$booking_id}, Rating: {$rating}, Shop Avg: {$avg_rating}");

    // Redirect to bookings with success message
    header('Location: ../customer_bookings.php?success=review_submitted&shop_id=' . $shop_id);
    exit();

} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    
    error_log("[ERROR] Review submission error: " . $e->getMessage());
    
    header('Location: ../customer_leave_review.php?booking_id=' . $booking_id . '&error=' . urlencode($e->getMessage()));
    exit();
}

$conn->close();


