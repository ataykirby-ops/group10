<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

if (!isset($_SESSION['customer_id'])) {
    $next = '/' . ltrim((string) basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'customer_shops_search.php')), '/');
    $query = trim((string) ($_SERVER['QUERY_STRING'] ?? ''));
    if ($query !== '') {
        $next .= '?' . $query;
    }

    header('Location: index.php?type=customer&next=' . urlencode($next));
    exit();
}

$customer_id = $_SESSION['customer_id'];

$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();
 
$page_title = 'Search Auto Shops - Cavite Auto Supplies';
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
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 20px;
            font-weight: 700;
        }

        .header-actions {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .header-actions a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            transition: 0.3s;
        }

        .header-actions a:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
            color: #333;
        }

        .page-header p {
            color: #666;
            font-size: 15px;
        }

        .search-filter-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }

        .filter-group input,
        .filter-group select {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            font-family: 'Roboto', sans-serif;
            transition: all 0.3s;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #1a3a5c;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .filter-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            font-size: 14px;
        }

        .btn-search {
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            color: white;
            flex: 1;
        }

        .btn-search:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-reset {
            background: #f0f0f0;
            color: #333;
            flex: 0.5;
        }

        .btn-reset:hover {
            background: #e0e0e0;
        }

        .results-section {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }

        .shop-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
        }

        .shop-card:hover {
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            transform: translateY(-4px);
        }

        .shop-card-header {
            padding: 20px;
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            color: white;
        }

        .shop-photo {
            width: 100%;
            height: 180px;
            object-fit: cover;
            display: block;
            background: #e5e7eb;
        }

        .shop-name {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .shop-location {
            font-size: 14px;
            opacity: 0.9;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .shop-card-body {
            padding: 20px;
            flex: 1;
        }

        .shop-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .info-box {
            padding: 12px;
            background: #f5f7fa;
            border-radius: 6px;
            border-left: 4px solid #1a3a5c;
        }

        .info-label {
            font-size: 12px;
            color: #666;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .info-value {
            font-size: 14px;
            color: #333;
            font-weight: 500;
        }

        .rating {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 10px 0;
        }

        .stars {
            display: flex;
            gap: 4px;
        }

        .star {
            color: #f59e0b;
            font-size: 14px;
        }

        .rating-count {
            font-size: 12px;
            color: #666;
        }

        .services-list {
            margin: 15px 0;
        }

        .services-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .service-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .badge {
            background: #e3f2fd;
            color: #1976d2;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .shop-card-footer {
            padding: 20px;
            border-top: 1px solid #f0f0f0;
            display: flex;
            gap: 10px;
        }

        .btn-action {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn-contact {
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            color: white;
        }

        .btn-contact:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-map {
            background: #f0f0f0;
            color: #333;
            border: 1px solid #ddd;
        }

        .btn-map:hover {
            background: #e0e0e0;
        }

        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .no-results-icon {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .loading {
            display: none;
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #1a3a5c;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .results-count {
            color: #666;
            font-size: 14px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .filters-grid {
                grid-template-columns: 1fr;
            }

            .shop-info {
                grid-template-columns: 1fr;
            }

            .shop-card-footer {
                flex-direction: column;
            }
        }
    </style>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-search" style="color:#1a3a5c;"></i> Find Auto Shops</h1>
            <p>Search and filter from trusted auto repair shops in Cavite</p>
        </div>

        <div class="search-filter-section">
            <form id="filterForm" method="GET">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label for="search">Shop Name</label>
                        <input type="text" id="search" name="search" placeholder="e.g., Auto Center" value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                    </div>

                    <div class="filter-group">
                        <label for="location">Location (Cavite Area)</label>
                        <select id="location" name="location">
                            <option value="">All Areas</option>
                            <option value="Imus" <?php echo ($_GET['location'] ?? '') === 'Imus' ? 'selected' : ''; ?>>Imus</option>
                            <option value="Dasmarinas" <?php echo ($_GET['location'] ?? '') === 'Dasmarinas' ? 'selected' : ''; ?>>Dasmarinas</option>
                            <option value="Bacoor" <?php echo ($_GET['location'] ?? '') === 'Bacoor' ? 'selected' : ''; ?>>Bacoor</option>
                            <option value="Kawit" <?php echo ($_GET['location'] ?? '') === 'Kawit' ? 'selected' : ''; ?>>Kawit</option>
                            <option value="Rosario" <?php echo ($_GET['location'] ?? '') === 'Rosario' ? 'selected' : ''; ?>>Rosario</option>
                            <option value="Cavite City" <?php echo ($_GET['location'] ?? '') === 'Cavite City' ? 'selected' : ''; ?>>Cavite City</option>
                            <option value="Trece Martires" <?php echo ($_GET['location'] ?? '') === 'Trece Martires' ? 'selected' : ''; ?>>Trece Martires</option>
                            <option value="Tagaytay" <?php echo ($_GET['location'] ?? '') === 'Tagaytay' ? 'selected' : ''; ?>>Tagaytay</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="rating">Minimum Rating</label>
                        <select id="rating" name="rating">
                            <option value="">All Ratings</option>
                            <option value="4.5" <?php echo ($_GET['rating'] ?? '') === '4.5' ? 'selected' : ''; ?>>4.5+</option>
                            <option value="4" <?php echo ($_GET['rating'] ?? '') === '4' ? 'selected' : ''; ?>>4.0+</option>
                            <option value="3.5" <?php echo ($_GET['rating'] ?? '') === '3.5' ? 'selected' : ''; ?>>3.5+</option>
                            <option value="3" <?php echo ($_GET['rating'] ?? '') === '3' ? 'selected' : ''; ?>>3.0+</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="serviceType">Service Type</label>
                        <select id="serviceType" name="serviceType">
                            <option value="">All Services</option>
                            <option value="Repair" <?php echo ($_GET['serviceType'] ?? '') === 'Repair' ? 'selected' : ''; ?>>Repair</option>
                            <option value="Maintenance" <?php echo ($_GET['serviceType'] ?? '') === 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                            <option value="Diagnostics" <?php echo ($_GET['serviceType'] ?? '') === 'Diagnostics' ? 'selected' : ''; ?>>Diagnostics</option>
                            <option value="Parts" <?php echo ($_GET['serviceType'] ?? '') === 'Parts' ? 'selected' : ''; ?>>Parts Sales</option>
                            <option value="Customization" <?php echo ($_GET['serviceType'] ?? '') === 'Customization' ? 'selected' : ''; ?>>Customization</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="priceRange">Price Range</label>
                        <select id="priceRange" name="priceRange">
                            <option value="">All Prices</option>
                            <option value="budget" <?php echo ($_GET['priceRange'] ?? '') === 'budget' ? 'selected' : ''; ?>>Budget (₱0-₱5,000)</option>
                            <option value="standard" <?php echo ($_GET['priceRange'] ?? '') === 'standard' ? 'selected' : ''; ?>>Standard (₱5,000-₱20,000)</option>
                            <option value="premium" <?php echo ($_GET['priceRange'] ?? '') === 'premium' ? 'selected' : ''; ?>>Premium (₱20,000+)</option>
                        </select>
                    </div>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-search">
                        <i class="fas fa-search"></i> Search Shops
                    </button>
                    <a href="customer_shops_search.php" class="btn btn-reset" style="text-decoration: none; text-align: center;">
                        Reset Filters
                    </a>
                </div>
            </form>
        </div>

        <!-- Results Section -->
        <div id="resultsContainer">
            <div class="loading" id="loading">
                <div class="spinner"></div>
                <p>Searching shops...</p>
            </div>
            <div id="results"></div>
        </div>
    </div>

    <script>
        const placeholderShopImage = <?php echo json_encode(base_url('assets/images/placeholders/shop.svg')); ?>;

        function loadShops() {
            const params = new URLSearchParams(window.location.search);
            const resultsContainer = document.getElementById('results');
            const loading = document.getElementById('loading');

            if (params.toString()) {
                loading.style.display = 'block';
            }

            fetch('api/search_shops.php?' + params)
                .then(response => { if (!response.ok) { throw new Error('Request failed'); } return response.json(); })
                .then(data => {
                    loading.style.display = 'none';
                    const shops = Array.isArray(data) ? data : (Array.isArray(data.shops) ? data.shops : []);
                    
                    if (shops.length > 0) {
                        let html = `<div class="results-count">Found ${shops.length} shop(s)</div>`;
                        
                        shops.forEach(shop => {
                            html += `
                                <div class="shop-card">
                                    <img class="shop-photo" src="${escapeHtml(shop.image_url || placeholderShopImage)}" alt="${escapeHtml(shop.shop_name || 'Shop')}" onerror="this.src='${placeholderShopImage}'">
                                    <div class="shop-card-header">
                                        <div class="shop-name">${escapeHtml(shop.shop_name)}</div>
                                        <div class="shop-location">
                                            <i class="fas fa-map-marker-alt"></i>
                                            ${escapeHtml(shop.city)}, ${escapeHtml(shop.province)}
                                        </div>
                                    </div>
                                    <div class="shop-card-body">
                                        <div class="shop-info">
                                            <div class="info-box">
                                                <div class="info-label"><i class="fas fa-phone"></i> Phone</div>
                                                <div class="info-value">${escapeHtml(shop.phone || 'N/A')}</div>
                                            </div>
                                            <div class="info-box">
                                                <div class="info-label"><i class="fas fa-envelope"></i> Email</div>
                                                <div class="info-value">${escapeHtml(shop.email || 'N/A')}</div>
                                            </div>
                                            <div class="info-box">
                                                <div class="info-label"><i class="fas fa-clock"></i> Hours</div>
                                                <div class="info-value">${escapeHtml(shop.operating_hours || '8AM-6PM')}</div>
                                            </div>
                                        </div>

                                        <div class="rating">
                                            <div class="stars">
                                                ${generateStars(shop.rating || 4)}
                                            </div>
                                            <span class="rating-count">${shop.rating || 4.0} (${shop.review_count || 0} reviews)</span>
                                        </div>

                                        <div class="services-list">
                                            <div class="services-title"><i class="fas fa-clipboard-list"></i> Services Offered</div>
                                            <div class="service-badges">
                                                <span class="badge">Repair</span>
                                                <span class="badge">Maintenance</span>
                                                <span class="badge">Diagnostics</span>
                                                <span class="badge">Parts Sales</span>
                                            </div>
                                        </div>

                                        <div style="color: #666; font-size: 13px; margin-top: 10px;">
                                            <i class="fas fa-map-pin"></i> ${escapeHtml(shop.address || 'Location details')}
                                        </div>
                                    </div>
                                    <div class="shop-card-footer">
                                        <button class="btn-action btn-contact" onclick="contactShop('${escapeHtml(shop.phone)}')">
                                            <i class="fas fa-phone"></i> Contact
                                        </button>
                                        <button class="btn-action btn-map" onclick="viewOnMap(${shop.latitude || 0}, ${shop.longitude || 0})">
                                            <i class="fas fa-map"></i> Map
                                        </button>
                                    </div>
                                </div>
                            `;
                        });
                        
                        resultsContainer.innerHTML = html;
                    } else {
                        resultsContainer.innerHTML = `
                            <div class="no-results">
                                <div class="no-results-icon"><i class="fas fa-store" style="font-size:48px;color:#94a3b8;"></i></div>
                                <h2>No shops found</h2>
                                <p>Try adjusting your filters or search terms</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    loading.style.display = 'none';
                    console.error('Error:', error);
                    resultsContainer.innerHTML = `
                        <div class="no-results">
                            <h2>Error loading shops</h2>
                            <p>Please try again later</p>
                        </div>
                    `;
                });
        }

        function generateStars(rating) {
            let stars = '';
            for (let i = 0; i < 5; i++) {
                if (i < Math.floor(rating)) {
                    stars += '<span class="star"><i class="fas fa-star" style="color:#f59e0b;"></i></span>';
                } else if (i < rating && rating % 1 !== 0) {
                    stars += '<span class="star"><i class="fas fa-star-half-alt" style="color:#f59e0b;"></i></span>';
                } else {
                    stars += '<span class="star"><i class="far fa-star" style="color:#d1d5db;"></i></span>';
                }
            }
            return stars;
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function contactShop(phone) {
            if (phone && phone !== 'N/A') {
                window.location.href = 'tel:' + phone;
            } else {
                alert('Phone number not available');
            }
        }

        function viewOnMap(lat, lng) {
            if (lat && lng) {
                window.open(`https://maps.google.com/?q=${lat},${lng}`, '_blank');
            }
        }

        document.getElementById('filterForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const params = new URLSearchParams(formData);
            window.history.pushState({}, '', '?' + params.toString());
            loadShops();
        });

        loadShops();
    </script>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>



