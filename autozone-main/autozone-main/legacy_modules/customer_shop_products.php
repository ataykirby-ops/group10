<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['customer_id'])) {
    $next = '/' . ltrim((string) basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'customer_shop_products.php')), '/');
    $query = trim((string) ($_SERVER['QUERY_STRING'] ?? ''));
    if ($query !== '') {
        $next .= '?' . $query;
    }

    header('Location: index.php?type=customer&next=' . urlencode($next));
    exit();
}

$customer_id = $_SESSION['customer_id'];

$stmt = $conn->prepare("SELECT customer_name, email, phone, address, city FROM customers WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

$action = $_GET['action'] ?? '';

if ($action === 'add' && isset($_POST['product_id'], $_POST['quantity'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    
    $stmt = $conn->prepare("
        INSERT INTO shopping_cart (customer_id, product_id, quantity, unit_price)
        SELECT ?, ?, ?, unit_price FROM auto_supplies WHERE id = ?
        ON DUPLICATE KEY UPDATE quantity = quantity + ?
    ");
    $stmt->bind_param("iiiii", $customer_id, $product_id, $quantity, $product_id, $quantity);
    $stmt->execute();
    $stmt->close();
    
    header('Location: customer_shop_products.php');
    exit();
}

if ($action === 'remove' && isset($_POST['cart_id'])) {
    $cart_id = intval($_POST['cart_id']);
    
    $stmt = $conn->prepare("DELETE FROM shopping_cart WHERE id = ? AND customer_id = ?");
    $stmt->bind_param("ii", $cart_id, $customer_id);
    $stmt->execute();
    $stmt->close();
    
    header('Location: customer_shop_products.php');
    exit();
}

$cart_stmt = $conn->prepare("
    SELECT sc.*, s.part_name, s.quantity as stock_quantity
    FROM shopping_cart sc
    JOIN auto_supplies s ON sc.product_id = s.id
    WHERE sc.customer_id = ?
");
$cart_stmt->bind_param("i", $customer_id);
$cart_stmt->execute();
$cart_items = $cart_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$cart_stmt->close();

$cart_total = 0;
$cart_items_count = 0;
$subtotal = 0;

foreach ($cart_items as $item) {
    $item_total = $item['unit_price'] * $item['quantity'];
    $subtotal += $item_total;
    $cart_items_count += $item['quantity'];
}

$tax = $subtotal * 0.12; 
$cart_total = $subtotal + $tax;

$image_column = null;
$has_avg_rating = false;
$has_total_reviews = false;
$has_dss_band = false;
if ($columns_result = $conn->query("SHOW COLUMNS FROM auto_supplies")) {
    $candidate_columns = ['image_url', 'photo_url', 'thumbnail_url', 'image_path'];
    while ($column = $columns_result->fetch_assoc()) {
        $field = (string) ($column['Field'] ?? '');
        if ($image_column === null && in_array($field, $candidate_columns, true)) {
            $image_column = $column['Field'];
        }

        if ($field === 'avg_rating') {
            $has_avg_rating = true;
        }
        if ($field === 'total_reviews') {
            $has_total_reviews = true;
        }
        if ($field === 'dss_band') {
            $has_dss_band = true;
        }
    }
    $columns_result->close();
}

$image_select = $image_column ? (', ' . $image_column . ' AS image_url') : ", NULL AS image_url";
$rating_select = $has_avg_rating ? ', COALESCE(avg_rating, 0) AS avg_rating' : ', 0 AS avg_rating';
$rating_select .= $has_total_reviews ? ', COALESCE(total_reviews, 0) AS total_reviews' : ', 0 AS total_reviews';
$rating_select .= $has_dss_band ? ", COALESCE(dss_band, 'neutral') AS dss_band" : ", 'neutral' AS dss_band";

$products_stmt = $conn->query("
    SELECT id, part_name, category, unit_price, quantity, description" . $image_select . $rating_select . " FROM auto_supplies 
    WHERE status = 'active' AND quantity > 0
    ORDER BY part_name
");
$products = $products_stmt->fetch_all(MYSQLI_ASSOC);

$page_title = 'Shop Auto Parts - Cavite Auto Supplies';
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
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
        }

        .products-section h2 {
            font-size: 24px;
            margin-bottom: 25px;
            color: #333;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }

        .product-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
        }

        .product-card:hover {
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            transform: translateY(-4px);
        }

        .product-image {
            height: 200px;
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
        }

        .product-body {
            padding: 15px;
        }

        .product-name {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 8px;
            color: #333;
        }

        .product-category {
            font-size: 12px;
            color: #999;
            margin-bottom: 10px;
        }

        .product-price {
            font-size: 16px;
            font-weight: 700;
            color: #1a3a5c;
            margin-bottom: 8px;
        }

        .product-stock {
            font-size: 12px;
            color: #666;
            margin-bottom: 12px;
        }

        .product-rating {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 10px;
        }

        .rating-stars {
            font-size: 12px;
            letter-spacing: 1px;
            color: #f59e0b;
        }

        .rating-meta {
            font-size: 12px;
            color: #64748b;
        }

        .product-footer {
            display: flex;
            gap: 8px;
        }

        .product-actions-row {
            margin-top: 10px;
        }

        .review-link-btn {
            width: 100%;
            border: 1px solid #dbeafe;
            background: #eff6ff;
            color: #1d4ed8;
            border-radius: 6px;
            padding: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .review-link-btn:hover {
            background: #dbeafe;
        }

        .qty-input {
            width: 50px;
            padding: 6px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-align: center;
        }

        .add-to-cart-btn {
            flex: 1;
            padding: 8px;
            background: #1a3a5c;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 12px;
            transition: all 0.3s;
        }

        .add-to-cart-btn:hover {
            background: #0d1f2d;
        }

        .add-to-cart-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .cart-sidebar {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .reviewable-panel {
            background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 100%);
            border: 1px solid #bfdbfe;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 18px;
        }

        .reviewable-items-list {
            margin-top: 12px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 10px;
        }

        .reviewable-item {
            border: 1px solid #dbeafe;
            border-radius: 10px;
            padding: 10px;
            background: #fff;
        }

        .reviewable-item-title {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }

        .reviewable-item-meta {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 8px;
        }

        .reviewable-item-btn {
            border: none;
            border-radius: 6px;
            padding: 8px 10px;
            background: #1d4ed8;
            color: #fff;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }

        .review-modal {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.55);
            z-index: 9998;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .review-modal.show {
            display: flex;
        }

        .review-modal-card {
            width: 100%;
            max-width: 720px;
            max-height: 90vh;
            overflow: auto;
            background: #fff;
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 22px 50px rgba(2, 6, 23, 0.3);
            position: relative;
        }

        .review-modal-close {
            position: absolute;
            top: 8px;
            right: 10px;
            border: none;
            background: transparent;
            color: #64748b;
            font-size: 24px;
            cursor: pointer;
            line-height: 1;
        }

        .reviews-summary {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 12px;
            font-size: 13px;
            color: #334155;
        }

        .reviews-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .review-item {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px;
        }

        .review-item-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 6px;
            font-size: 12px;
            color: #64748b;
        }

        .review-report-btn {
            border: 1px solid #fecaca;
            background: #fff1f2;
            color: #b91c1c;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 8px;
            cursor: pointer;
        }

        .review-form-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .review-form-grid label {
            font-size: 12px;
            color: #475569;
            font-weight: 600;
        }

        .review-form-grid select,
        .review-form-grid textarea {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px;
            font-size: 13px;
        }

        .review-submit-btn {
            border: none;
            border-radius: 8px;
            padding: 10px 12px;
            background: #0f766e;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        .cart-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .cart-header {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .cart-items-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 15px;
            max-height: 300px;
            overflow-y: auto;
        }

        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background: #f9f9f9;
            border-radius: 6px;
            font-size: 12px;
        }

        .cart-item-name {
            flex: 1;
            font-weight: 500;
            color: #333;
        }

        .cart-item-qty {
            color: #999;
            margin: 0 8px;
        }

        .remove-btn {
            background: #fee;
            color: #c33;
            border: none;
            padding: 4px 8px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 11px;
        }

        .cart-totals {
            border-top: 1px solid #f0f0f0;
            padding-top: 15px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 13px;
            color: #666;
        }

        .total-row.grand {
            font-size: 16px;
            font-weight: 700;
            color: #1a3a5c;
            border-top: 1px solid #f0f0f0;
            padding-top: 10px;
            margin-top: 10px;
        }

        .checkout-buttons {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 15px;
        }

        .btn {
            padding: 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-align: center;
            text-decoration: none;
            display: block;
        }

        .btn-checkout {
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            color: white;
        }

        .btn-checkout:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-continue {
            background: #f0f0f0;
            color: #333;
            border: 1px solid #ddd;
        }

        .empty-cart {
            text-align: center;
            padding: 30px;
            background: #f9f9f9;
            border-radius: 6px;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .toast {
            position: fixed;
            right: 20px;
            bottom: 20px;
            background: #1f2937;
            color: #fff;
            padding: 12px 16px;
            border-radius: 8px;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.2);
            opacity: 0;
            transform: translateY(12px);
            transition: opacity 0.2s ease, transform 0.2s ease;
            z-index: 9999;
            pointer-events: none;
        }

        .toast.show {
            opacity: 1;
            transform: translateY(0);
        }

        @media (max-width: 768px) {
            .main-container {
                grid-template-columns: 1fr;
            }

            .cart-sidebar {
                position: sticky;
                top: 0;
            }

            .review-modal-card {
                padding: 14px;
            }
        }
    </style>

    <div class="main-container">
        <!-- Products Section -->
        <div class="products-section">
            <h2><i class="fas fa-box"></i> Available Parts</h2>

            <div id="reviewableItemsPanel" class="reviewable-panel" style="display:none;">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                    <div>
                        <div style="font-size:13px; font-weight:700; color:#1e3a8a;">Rate Purchased Items</div>
                        <div style="font-size:12px; color:#475569; margin-top:4px;">Only completed order items can be reviewed.</div>
                    </div>
                    <span style="font-size:12px; color:#64748b;">One review per purchased item</span>
                </div>
                <div id="reviewableItemsList" class="reviewable-items-list"></div>
            </div>
            
            <?php if (count($products) > 0): ?>
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <?php
                            $avgRating = (float) ($product['avg_rating'] ?? 0);
                            $totalReviews = (int) ($product['total_reviews'] ?? 0);
                            $filledStars = $totalReviews > 0 ? (int) round($avgRating) : 0;
                            $filledStars = max(0, min(5, $filledStars));
                            $starVisual = str_repeat('★', $filledStars) . str_repeat('☆', 5 - $filledStars);
                        ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php if (!empty($product['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['part_name']); ?>" loading="lazy" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';">
                                    <i class="fas fa-wrench" style="display:none; color: white; opacity: 0.5;"></i>
                                <?php else: ?>
                                    <i class="fas fa-wrench" style="color: white; opacity: 0.5;"></i>
                                <?php endif; ?>
                            </div>
                            <div class="product-body">
                                <div class="product-name"><?php echo htmlspecialchars($product['part_name']); ?></div>
                                <div class="product-category"><?php echo htmlspecialchars($product['category']); ?></div>
                                <div class="product-rating">
                                    <span class="rating-stars"><?php echo $starVisual; ?></span>
                                    <span class="rating-meta">
                                        <?php if ($totalReviews > 0): ?>
                                            <?php echo number_format($avgRating, 1); ?> (<?php echo number_format($totalReviews); ?> review<?php echo $totalReviews === 1 ? '' : 's'; ?>)
                                        <?php else: ?>
                                            No reviews yet
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <div class="product-price">₱<?php echo number_format($product['unit_price'], 2); ?></div>
                                <div class="product-stock">
                                    Stock: <?php echo $product['quantity']; ?> units
                                </div>
                                <form method="POST" action="?action=add" style="width: 100%;" class="js-add-to-cart-form">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <div class="product-footer">
                                        <input type="number" name="quantity" class="qty-input" value="1" min="1" max="<?php echo $product['quantity']; ?>">
                                        <button type="submit" class="add-to-cart-btn">
                                            <i class="fas fa-cart-plus"></i> Add to Cart
                                        </button>
                                    </div>
                                </form>
                                <div class="product-actions-row">
                                    <button
                                        type="button"
                                        class="review-link-btn js-open-reviews"
                                        data-supply-id="<?php echo (int) $product['id']; ?>"
                                        data-product-name="<?php echo htmlspecialchars($product['part_name'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <i class="fas fa-comment-dots"></i> View Reviews
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 60px 20px; color: #999;">
                    <i class="fas fa-box" style="font-size: 48px; margin-bottom: 20px; opacity: 0.5;"></i>
                    <h2>No products available</h2>
                </div>
            <?php endif; ?>
        </div>

        <div class="cart-sidebar">
            <div class="cart-card">
                <div class="cart-header">
                    <i class="fas fa-shopping-cart"></i> Shopping Cart (<?php echo $cart_items_count; ?>)
                </div>

                <?php if (count($cart_items) > 0): ?>
                    <div class="cart-items-list">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="cart-item">
                                <span class="cart-item-name"><?php echo htmlspecialchars(substr($item['part_name'], 0, 20)); ?></span>
                                <span class="cart-item-qty">x<?php echo $item['quantity']; ?></span>
                                <span>₱<?php echo number_format($item['unit_price'] * $item['quantity'], 2); ?></span>
                                <form method="POST" action="?action=remove" style="display: inline;" class="js-remove-from-cart-form">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                    <input type="hidden" name="product_id" value="<?php echo (int) $item['product_id']; ?>">
                                    <button type="submit" class="remove-btn">✕</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="cart-totals">
                        <div class="total-row">
                            <span>Subtotal:</span>
                            <span>₱<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        <div class="total-row">
                            <span>Tax (12%):</span>
                            <span>₱<?php echo number_format($tax, 2); ?></span>
                        </div>
                        <div class="total-row grand">
                            <span>Total:</span>
                            <span>₱<?php echo number_format($cart_total, 2); ?></span>
                        </div>
                    </div>

                    <div class="checkout-buttons">
                        <form method="POST" action="customer_checkout.php" style="width: 100%;">
                            <button type="submit" class="btn btn-checkout">
                                <i class="fas fa-credit-card"></i> Checkout
                            </button>
                        </form>
                        <a href="customer_dashboard.php" class="btn btn-continue">
                            <i class="fas fa-arrow-left"></i> Continue Shopping
                        </a>
                    </div>
                <?php else: ?>
                    <div class="empty-cart">
                        <i class="fas fa-cart-plus" style="font-size: 32px; color: #ddd; margin-bottom: 10px; display: block;"></i>
                        <p style="color: #999; font-size: 13px;">Your cart is empty</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    </div>
</div>

<div id="reviewsModal" class="review-modal" aria-hidden="true">
    <div class="review-modal-card">
        <button type="button" class="review-modal-close" data-close-modal="reviewsModal">&times;</button>
        <h3 id="reviewsModalTitle" style="margin:0 0 12px 0; font-size:18px; color:#0f172a;">Product Reviews</h3>
        <div id="reviewsSummary" class="reviews-summary">Loading review summary...</div>
        <div id="reviewsList" class="reviews-list"></div>
    </div>
</div>

<div id="reviewComposerModal" class="review-modal" aria-hidden="true">
    <div class="review-modal-card">
        <button type="button" class="review-modal-close" data-close-modal="reviewComposerModal">&times;</button>
        <h3 style="margin:0 0 10px 0; font-size:18px; color:#0f172a;">Rate This Product</h3>
        <p id="reviewComposerProduct" style="margin:0 0 12px 0; font-size:13px; color:#475569;"></p>

        <form id="reviewComposerForm" class="review-form-grid">
            <input type="hidden" name="supply_id" value="0">
            <input type="hidden" name="order_id" value="0">
            <input type="hidden" name="order_item_id" value="0">

            <label>
                Rating
                <select name="rating" required>
                    <option value="5">5 - Excellent</option>
                    <option value="4">4 - Good</option>
                    <option value="3">3 - Neutral</option>
                    <option value="2">2 - Poor</option>
                    <option value="1">1 - Very Poor</option>
                </select>
            </label>

            <label>
                Review (optional, max 1000 chars)
                <textarea name="review_text" rows="4" maxlength="1000" placeholder="Share your experience with this product."></textarea>
            </label>

            <button type="submit" class="review-submit-btn" id="submitReviewBtn">
                Submit Review
            </button>
        </form>
    </div>
</div>

<div id="cartToast" class="toast" role="status" aria-live="polite"></div>

<script>
    const cartApi = {
        add: 'api/cart/add.php',
        remove: 'api/cart/remove.php'
    };

    const reviewApi = {
        list: 'api/reviews/list.php',
        reviewableItems: 'api/reviews/reviewable_items.php',
        create: 'api/reviews/create.php',
        report: 'api/reviews/report.php'
    };

    const allowedReportReasons = ['inappropriate', 'abusive', 'fake', 'irrelevant', 'spam', 'other'];

    function showCartToast(message, isError = false) {
        const toast = document.getElementById('cartToast');
        toast.textContent = message;
        toast.style.background = isError ? '#7f1d1d' : '#1f2937';
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 2200);
    }

    function disableButton(btn, isDisabled, loadingText) {
        if (!btn) {
            return;
        }

        if (!btn.dataset.originalText) {
            btn.dataset.originalText = btn.innerHTML;
        }

        btn.disabled = isDisabled;
        btn.innerHTML = isDisabled ? loadingText : btn.dataset.originalText;
    }

    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) {
            return;
        }
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) {
            return;
        }
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
    }

    async function postJson(url, payload) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.ok) {
            throw new Error(data.message || 'Request failed.');
        }

        return data;
    }

    function starsForRating(rating) {
        const safeRating = Math.max(0, Math.min(5, Math.round(Number(rating) || 0)));
        return '★'.repeat(safeRating) + '☆'.repeat(5 - safeRating);
    }

    async function loadReviewableItems() {
        try {
            const response = await fetch(reviewApi.reviewableItems + '?limit=8');
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.ok || !Array.isArray(data.items) || data.items.length === 0) {
                return;
            }

            const panel = document.getElementById('reviewableItemsPanel');
            const list = document.getElementById('reviewableItemsList');
            if (!panel || !list) {
                return;
            }

            panel.style.display = 'block';
            list.innerHTML = data.items.map((item) => {
                const title = item.part_name || 'Purchased item';
                const orderId = Number(item.order_id || 0);
                const orderItemId = Number(item.order_item_id || 0);
                const supplyId = Number(item.supply_id || 0);
                const orderDate = item.order_date || '';
                const dateLabel = orderDate ? new Date(orderDate).toLocaleDateString() : 'Completed order';

                return `
                    <div class="reviewable-item">
                        <div class="reviewable-item-title">${title}</div>
                        <div class="reviewable-item-meta">Order #${orderId} · ${dateLabel}</div>
                        <button
                            type="button"
                            class="reviewable-item-btn js-open-review-composer"
                            data-supply-id="${supplyId}"
                            data-order-id="${orderId}"
                            data-order-item-id="${orderItemId}"
                            data-product-name="${title.replace(/"/g, '&quot;')}">
                            Rate this item
                        </button>
                    </div>
                `;
            }).join('');
        } catch (error) {
            // Non-blocking on marketplace page.
        }
    }

    async function openReviewsModal(supplyId, productName) {
        if (!supplyId) {
            return;
        }

        const titleEl = document.getElementById('reviewsModalTitle');
        const summaryEl = document.getElementById('reviewsSummary');
        const listEl = document.getElementById('reviewsList');
        if (!titleEl || !summaryEl || !listEl) {
            return;
        }

        titleEl.textContent = 'Reviews for ' + (productName || 'Product');
        summaryEl.textContent = 'Loading review summary...';
        listEl.innerHTML = '';
        openModal('reviewsModal');

        try {
            const response = await fetch(reviewApi.list + '?scope=product&supply_id=' + encodeURIComponent(String(supplyId)) + '&limit=8&page=1');
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.ok) {
                throw new Error(data.message || 'Unable to load reviews right now.');
            }

            const summary = data.summary || {};
            const avg = Number(summary.avg_rating || 0).toFixed(1);
            const total = Number(summary.total_reviews || 0);
            summaryEl.innerHTML = `
                <strong>${starsForRating(avg)}</strong>
                <span style="margin-left:8px;">${avg}/5 from ${total} review${total === 1 ? '' : 's'}</span>
            `;

            const items = Array.isArray(data.items) ? data.items : [];
            if (!items.length) {
                listEl.innerHTML = '<div class="review-item" style="color:#64748b;">No reviews yet for this product.</div>';
                return;
            }

            listEl.innerHTML = items.map((item) => {
                const reviewId = Number(item.id || 0);
                const rating = Number(item.rating || 0);
                const reviewer = item.customer_name || 'Customer';
                const text = item.review_text || '';
                const isVerified = Number(item.is_verified_buyer || 0) === 1;
                const createdAt = item.created_at ? new Date(item.created_at).toLocaleDateString() : '';

                return `
                    <div class="review-item">
                        <div class="review-item-meta">
                            <span>${starsForRating(rating)} · ${reviewer}${isVerified ? ' · Verified buyer' : ''}</span>
                            <span>${createdAt}</span>
                        </div>
                        <div style="font-size:13px; color:#0f172a; margin-bottom:8px;">${text || 'No written comment provided.'}</div>
                        <button type="button" class="review-report-btn js-report-review" data-review-id="${reviewId}">Report review</button>
                    </div>
                `;
            }).join('');
        } catch (error) {
            summaryEl.textContent = error.message || 'Unable to load reviews.';
        }
    }

    function openReviewComposer(item) {
        const modal = document.getElementById('reviewComposerModal');
        const form = document.getElementById('reviewComposerForm');
        const productLabel = document.getElementById('reviewComposerProduct');
        if (!modal || !form || !productLabel) {
            return;
        }

        form.reset();
        form.querySelector('input[name="supply_id"]').value = String(Number(item.supplyId || 0));
        form.querySelector('input[name="order_id"]').value = String(Number(item.orderId || 0));
        form.querySelector('input[name="order_item_id"]').value = String(Number(item.orderItemId || 0));
        productLabel.textContent = (item.productName || 'Product') + ' · Order #' + Number(item.orderId || 0);
        openModal('reviewComposerModal');
    }

    async function submitReviewForm(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const submitButton = document.getElementById('submitReviewBtn');

        const payload = {
            scope: 'product',
            supply_id: Number(form.querySelector('input[name="supply_id"]').value || 0),
            order_id: Number(form.querySelector('input[name="order_id"]').value || 0),
            order_item_id: Number(form.querySelector('input[name="order_item_id"]').value || 0),
            rating: Number(form.querySelector('select[name="rating"]').value || 5),
            review_text: form.querySelector('textarea[name="review_text"]').value.trim()
        };

        try {
            disableButton(submitButton, true, 'Submitting...');
            await postJson(reviewApi.create, payload);
            closeModal('reviewComposerModal');
            showCartToast('Review submitted successfully.');
            setTimeout(() => window.location.reload(), 450);
        } catch (error) {
            showCartToast(error.message || 'Unable to submit review.', true);
        } finally {
            disableButton(submitButton, false, '');
        }
    }

    async function reportReview(reviewId) {
        if (!reviewId) {
            return;
        }

        const reasonInput = window.prompt('Reason for report (inappropriate, abusive, fake, irrelevant, spam, other):', 'inappropriate');
        if (reasonInput === null) {
            return;
        }
        const reason = reasonInput.trim().toLowerCase();
        if (!allowedReportReasons.includes(reason)) {
            showCartToast('Invalid report reason.', true);
            return;
        }

        const detailsInput = window.prompt('Optional details (max 500 chars):', '');
        const details = detailsInput === null ? '' : detailsInput.trim().slice(0, 500);

        try {
            await postJson(reviewApi.report, {
                review_id: Number(reviewId),
                reason: reason,
                details: details
            });
            showCartToast('Your report was sent. We will review it soon.');
        } catch (error) {
            showCartToast(error.message || 'Unable to submit report.', true);
        }
    }

    document.querySelectorAll('[data-close-modal]').forEach((button) => {
        button.addEventListener('click', () => closeModal(button.getAttribute('data-close-modal')));
    });

    document.querySelectorAll('.review-modal').forEach((modal) => {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(modal.id);
            }
        });
    });

    document.addEventListener('click', (event) => {
        const openReviewButton = event.target.closest('.js-open-reviews');
        if (openReviewButton) {
            openReviewsModal(
                Number(openReviewButton.getAttribute('data-supply-id') || 0),
                openReviewButton.getAttribute('data-product-name') || 'Product'
            );
            return;
        }

        const openComposerButton = event.target.closest('.js-open-review-composer');
        if (openComposerButton) {
            openReviewComposer({
                supplyId: Number(openComposerButton.getAttribute('data-supply-id') || 0),
                orderId: Number(openComposerButton.getAttribute('data-order-id') || 0),
                orderItemId: Number(openComposerButton.getAttribute('data-order-item-id') || 0),
                productName: openComposerButton.getAttribute('data-product-name') || 'Product'
            });
            return;
        }

        const reportButton = event.target.closest('.js-report-review');
        if (reportButton) {
            reportReview(Number(reportButton.getAttribute('data-review-id') || 0));
        }
    });

    document.querySelectorAll('.js-add-to-cart-form').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const button = form.querySelector('.add-to-cart-btn');
            if (button.disabled) {
                return;
            }

            const productId = Number(form.querySelector('input[name="product_id"]').value || 0);
            const qtyInput = form.querySelector('input[name="quantity"]');
            const quantity = Number(qtyInput.value || 1);
            const idempotencyKey = productId + '-' + quantity + '-' + Date.now();

            try {
                disableButton(button, true, '<i class="fas fa-spinner fa-spin"></i> Adding...');
                await postJson(cartApi.add, {
                    product_id: productId,
                    quantity: quantity,
                    idempotency_key: idempotencyKey
                });
                showCartToast('Added to cart');
                setTimeout(() => window.location.reload(), 350);
            } catch (error) {
                showCartToast(error.message || 'Failed to add to cart', true);
            } finally {
                disableButton(button, false, '');
            }
        });
    });

    document.querySelectorAll('.js-remove-from-cart-form').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const button = form.querySelector('.remove-btn');
            if (button.disabled) {
                return;
            }

            const productId = Number(form.querySelector('input[name="product_id"]').value || 0);

            try {
                disableButton(button, true, '...');
                await postJson(cartApi.remove, { product_id: productId });
                showCartToast('Removed from cart');
                setTimeout(() => window.location.reload(), 300);
            } catch (error) {
                showCartToast(error.message || 'Failed to remove item', true);
            } finally {
                disableButton(button, false, '');
            }
        });
    });

    const reviewComposerForm = document.getElementById('reviewComposerForm');
    if (reviewComposerForm) {
        reviewComposerForm.addEventListener('submit', submitReviewForm);
    }

    loadReviewableItems();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>



