<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Location: customer_bookings.php?info=' . urlencode('Reviews are no longer available.'));
exit();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['customer_id'])) {
    $next = '/' . ltrim((string) basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'customer_leave_review.php')), '/');
    $query = trim((string) ($_SERVER['QUERY_STRING'] ?? ''));
    if ($query !== '') {
        $next .= '?' . $query;
    }

    header('Location: index.php?type=customer&next=' . urlencode($next));
    exit();
}

$customer_id = $_SESSION['customer_id'];

$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;

if ($booking_id == 0) {
    header('Location: customer_bookings.php');
    exit();
}

$stmt = $conn->prepare("
    SELECT b.*, s.shop_name, s.location, s.phone as shop_phone, s.email as shop_email, 
           svc.service_name, svc.price
    FROM bookings b
    JOIN shops s ON b.shop_id = s.id
    JOIN auto_services svc ON b.service_id = svc.id
    WHERE b.id = ? AND b.customer_id = ?
");
$stmt->bind_param("ii", $booking_id, $customer_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    header('Location: customer_bookings.php');
    exit();
}

$review_stmt = $conn->prepare("
    SELECT id FROM shop_ratings 
    WHERE shop_id = ? AND customer_id = ? AND booking_id = ?
");
$review_stmt->bind_param("iii", $booking['shop_id'], $customer_id, $booking_id);
$review_stmt->execute();
$existing_review = $review_stmt->get_result()->fetch_assoc();
$review_stmt->close();

if ($existing_review) {
    header('Location: customer_bookings.php?message=already_reviewed');
    exit();
}

$rating_stmt = $conn->prepare("
    SELECT AVG(rating) as avg_rating, COUNT(*) as review_count FROM shop_ratings 
    WHERE shop_id = ?
");
$rating_stmt->bind_param("i", $booking['shop_id']);
$rating_stmt->execute();
$rating_info = $rating_stmt->get_result()->fetch_assoc();
$rating_stmt->close();

$avg_rating = $rating_info['avg_rating'] ? round($rating_info['avg_rating'], 1) : 0;
$review_count = $rating_info['review_count'] ?? 0;

$page_title = 'Leave Review - Cavite Auto Supplies';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/customer_sidebar.php';
?>

<div class="main-content">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>
    <div class="page-content">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: #f5f7fa;
            color: #333;
        }

        header {
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .review-wrapper {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
        }

        .shop-info-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
        }

        .shop-header {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }

        .shop-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 28px;
            flex-shrink: 0;
        }

        .shop-details h2 {
            font-size: 18px;
            margin-bottom: 5px;
        }

        .shop-location {
            font-size: 13px;
            color: #666;
        }

        .shop-service {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }

        .shop-rating {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
            font-size: 13px;
        }

        .stars {
            color: #f59e0b;
        }

        .review-form {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .form-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 10px;
            display: block;
            color: #555;
        }

        .rating-input {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .star-rating {
            display: flex;
            gap: 10px;
            font-size: 32px;
        }

        .star {
            cursor: pointer;
            color: #ddd;
            transition: all 0.2s;
        }

        .star:hover,
        .star.active {
            color: #f59e0b;
            transform: scale(1.1);
        }

        .rating-value {
            font-size: 14px;
            font-weight: 600;
            color: #1a3a5c;
            min-width: 50px;
            text-align: center;
        }

        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-family: inherit;
            font-size: 13px;
            resize: vertical;
            min-height: 120px;
            transition: all 0.3s;
        }

        textarea:focus {
            outline: none;
            border-color: #1a3a5c;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .char-count {
            font-size: 11px;
            color: #999;
            margin-top: 5px;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: #f0f0f0;
            color: #333;
            border: 1px solid #ddd;
        }

        .btn-secondary:hover {
            background: #e8e8e8;
        }

        .review-sidebar {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .booking-info {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .booking-info-title {
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 15px;
            text-transform: uppercase;
            color: #999;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 12px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .info-label {
            color: #999;
            font-weight: 500;
        }

        .info-value {
            font-weight: 600;
            color: #333;
        }

        .helpful-tips {
            background: #f0f7ff;
            border-left: 4px solid #2196f3;
            padding: 15px;
            border-radius: 6px;
            font-size: 12px;
            color: #1565c0;
            line-height: 1.6;
        }

        .helpful-tips strong {
            display: block;
            margin-bottom: 8px;
        }

        @media (max-width: 768px) {
            .review-wrapper {
                grid-template-columns: 1fr;
            }

            .review-sidebar {
                order: -1;
            }

            .star-rating {
                font-size: 28px;
            }
        }
    </style>

    <div class="container">
        <div class="review-wrapper">
            <div>
                <div class="shop-info-card">
                    <div class="shop-header">
                        <div class="shop-icon">
                            <i class="fas fa-wrench"></i>
                        </div>
                        <div class="shop-details">
                            <h2><?php echo htmlspecialchars($booking['shop_name']); ?></h2>
                            <div class="shop-location">
                                <i class="fas fa-map-pin"></i> <?php echo htmlspecialchars($booking['location']); ?>
                            </div>
                            <div class="shop-service">
                                Service: <?php echo htmlspecialchars($booking['service_name']); ?>
                            </div>
                        </div>
                    </div>

                    <div class="shop-rating">
                        <span class="stars">
                            <?php 
                            for ($i = 0; $i < 5; $i++) {
                                if ($i < floor($avg_rating)) {
                                    echo '<i class="fas fa-star"></i>';
                                } elseif ($i < $avg_rating) {
                                    echo '<i class="fas fa-star-half-alt"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>';
                                }
                            }
                            ?>
                        </span>
                        <strong><?php echo $avg_rating; ?>/5</strong>
                        <span style="color: #999; font-size: 12px;">(<?php echo $review_count; ?> reviews)</span>
                    </div>
                </div>

                <form method="POST" action="modules/customer_review_submit.php" class="review-form">
                    <input type="hidden" name="booking_id" value="<?php echo $booking_id; ?>">
                    <input type="hidden" name="shop_id" value="<?php echo $booking['shop_id']; ?>">

                    <div class="form-title">
                        <i class="fas fa-pen"></i> Share Your Experience
                    </div>

                    <div class="form-group">
                        <label class="form-label">How would you rate this service? *</label>
                        <div class="rating-input">
                            <div class="star-rating" id="starRating">
                                <span class="star" data-value="1"><i class="fas fa-star"></i></span>
                                <span class="star" data-value="2"><i class="fas fa-star"></i></span>
                                <span class="star" data-value="3"><i class="fas fa-star"></i></span>
                                <span class="star" data-value="4"><i class="fas fa-star"></i></span>
                                <span class="star" data-value="5"><i class="fas fa-star"></i></span>
                            </div>
                            <div class="rating-value" id="ratingValue">-</div>
                        </div>
                        <input type="hidden" name="rating" id="ratingInput" value="" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="review">Your Review (Optional)</label>
                        <textarea id="review" name="review_text" placeholder="Share your experience with this service..."></textarea>
                        <div class="char-count">
                            <span id="charCount">0</span>/500 characters
                        </div>
                    </div>

                    <div class="action-buttons">
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='customer_bookings.php'">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                            <i class="fas fa-check"></i> Submit Review
                        </button>
                    </div>
                </form>
            </div>

            <div class="review-sidebar">
                <div class="booking-info">
                    <div class="booking-info-title">Booking Details</div>
                    <div class="info-item">
                        <span class="info-label">Booking ID</span>
                        <span class="info-value"><?php echo htmlspecialchars($booking['booking_id']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Service Date</span>
                        <span class="info-value"><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Service Time</span>
                        <span class="info-value"><?php echo date('h:i A', strtotime($booking['booking_time'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Estimated Cost</span>
                        <span class="info-value">₱<?php echo number_format($booking['estimated_cost'], 2); ?></span>
                    </div>
                </div>

                <div class="helpful-tips">
                    <strong><i class="fas fa-lightbulb"></i> Helpful Tips</strong>
                    <div>• Be specific about what you experienced</div>
                    <div>• Share both positive and constructive feedback</div>
                    <div>• Your review helps other customers</div>
                    <div>• Shop ratings help us improve service quality</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const stars = document.querySelectorAll('.star');
        const ratingInput = document.getElementById('ratingInput');
        const ratingValue = document.getElementById('ratingValue');
        const submitBtn = document.getElementById('submitBtn');
        const textarea = document.getElementById('review');
        const charCount = document.getElementById('charCount');

        stars.forEach(star => {
            star.addEventListener('click', () => {
                const value = star.dataset.value;
                ratingInput.value = value;
                ratingValue.textContent = value;
                
                stars.forEach(s => {
                    if (s.dataset.value <= value) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });
                
                updateSubmitButton();
            });

            star.addEventListener('mouseenter', () => {
                const value = star.dataset.value;
                stars.forEach(s => {
                    if (s.dataset.value <= value) {
                        s.style.color = '#f59e0b';
                    } else {
                        s.style.color = '#ddd';
                    }
                });
            });
        });

        document.getElementById('starRating').addEventListener('mouseleave', () => {
            const value = ratingInput.value;
            stars.forEach(s => {
                if (value && s.dataset.value <= value) {
                    s.classList.add('active');
                } else {
                    s.classList.remove('active');
                }
            });
        });

        textarea.addEventListener('input', () => {
            const length = textarea.value.length;
            charCount.textContent = Math.min(length, 500);
            textarea.value = textarea.value.substring(0, 500);
        });

        function updateSubmitButton() {
            if (ratingInput.value) {
                submitBtn.disabled = false;
            }
        }
    </script>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>



