<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars((string) ($page_title ?? 'Cavite Auto Supplies & Services'), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Fraunces:opsz,wght@9..144,500;9..144,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --bg: #fff8f0;
            --bg-accent: #ffedd5;
            --ink: #1f2937;
            --ink-soft: #4b5563;
            --brand: #0f766e;
            --brand-dark: #115e59;
            --warm: #ea580c;
            --card: #ffffff;
            --line: #fed7aa;
            --shadow: 0 20px 40px rgba(17, 24, 39, 0.08);
            --radius-xl: 20px;
            --radius-lg: 14px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Outfit', sans-serif;
            color: var(--ink);
            background:
                radial-gradient(circle at 10% 10%, #fffbeb 0%, rgba(255, 251, 235, 0.3) 30%, transparent 55%),
                radial-gradient(circle at 90% 0%, #e0f2f1 0%, rgba(224, 242, 241, 0.35) 28%, transparent 52%),
                var(--bg);
            min-height: 100vh;
        }

        .container {
            width: min(1180px, 92vw);
            margin: 0 auto;
        }

        .nav {
            padding: 18px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--ink);
        }

        .brand-mark {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--brand) 0%, #14b8a6 100%);
            color: #fff;
            display: grid;
            place-items: center;
            font-weight: 700;
        }

        .brand-copy {
            line-height: 1.15;
        }

        .brand-name {
            font-weight: 700;
            letter-spacing: 0.2px;
        }

        .brand-sub {
            font-size: 12px;
            color: var(--ink-soft);
        }

        .nav-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            border-radius: 999px;
            padding: 10px 16px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.2s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 16px rgba(17, 24, 39, 0.12);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--brand) 0%, var(--brand-dark) 100%);
            color: #fff;
        }

        .btn-warm {
            background: linear-gradient(135deg, #fb923c 0%, var(--warm) 100%);
            color: #fff;
        }

        .btn-light {
            background: #fff;
            color: var(--ink);
            border: 1px solid #e5e7eb;
        }

        .hero {
            margin-top: 18px;
            padding: 34px;
            border-radius: 28px;
            background:
                linear-gradient(140deg, rgba(255, 237, 213, 0.95) 0%, rgba(255, 248, 240, 0.98) 52%, rgba(236, 253, 245, 0.9) 100%);
            border: 1px solid var(--line);
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .hero::after {
            content: '';
            position: absolute;
            right: -80px;
            top: -80px;
            width: 220px;
            height: 220px;
            border-radius: 999px;
            background: radial-gradient(circle, rgba(249, 115, 22, 0.25) 0%, rgba(249, 115, 22, 0) 72%);
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 1.25fr 1fr;
            gap: 26px;
            position: relative;
            z-index: 1;
        }

        .chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 999px;
            padding: 7px 12px;
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid #fcd34d;
            font-size: 12px;
            font-weight: 600;
            color: #92400e;
            margin-bottom: 14px;
        }

        h1 {
            margin: 0;
            font-family: 'Fraunces', serif;
            font-size: clamp(30px, 4vw, 48px);
            line-height: 1.05;
            color: #111827;
        }

        .lead {
            margin-top: 14px;
            color: var(--ink-soft);
            font-size: 16px;
            max-width: 62ch;
            line-height: 1.6;
        }

        .hero-actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .metrics {
            display: grid;
            gap: 10px;
        }

        .metric {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: var(--radius-lg);
            padding: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .metric-label {
            color: var(--ink-soft);
            font-size: 13px;
        }

        .metric-value {
            font-weight: 700;
            color: var(--brand-dark);
            font-size: 20px;
        }

        .section {
            margin-top: 30px;
        }

        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 12px;
            margin-bottom: 14px;
        }

        .section-title {
            margin: 0;
            font-size: 24px;
            font-family: 'Fraunces', serif;
            color: #111827;
        }

        .section-sub {
            color: var(--ink-soft);
            font-size: 14px;
            margin-top: 3px;
        }

        .grid {
            display: grid;
            gap: 14px;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        }

        .card {
            background: var(--card);
            border-radius: var(--radius-xl);
            border: 1px solid #f1f5f9;
            padding: 14px;
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.06);
            display: flex;
            flex-direction: column;
            gap: 12px;
            min-height: 210px;
        }

        .thumb {
            border-radius: 14px;
            height: 116px;
            overflow: hidden;
            background: linear-gradient(145deg, #ecfeff 0%, #fff7ed 100%);
            border: 1px solid #e2e8f0;
            display: grid;
            place-items: center;
            color: #64748b;
            font-size: 22px;
        }

        .thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .card h3 {
            margin: 0;
            font-size: 18px;
            line-height: 1.2;
        }

        .meta {
            color: #64748b;
            font-size: 13px;
            line-height: 1.5;
        }

        .price {
            font-size: 17px;
            font-weight: 700;
            color: #0f766e;
        }

        .empty {
            background: #ffffff;
            border: 1px dashed #cbd5e1;
            border-radius: 14px;
            padding: 22px;
            color: #475569;
        }

        .footer {
            margin-top: 36px;
            padding: 24px 0 30px;
            color: #64748b;
            font-size: 13px;
        }

        @media (max-width: 900px) {
            .hero {
                padding: 24px;
            }

            .hero-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<?php
$browseShopsUrl = function_exists('build_auth_url') ? build_auth_url('customer', 'customer_shops_search.php') : base_url('index.php?type=customer');
$browseServicesUrl = function_exists('build_auth_url') ? build_auth_url('customer', 'customer_book_service.php') : base_url('index.php?type=customer');
$browseProductsUrl = function_exists('build_auth_url') ? build_auth_url('customer', 'customer_shop_products.php') : base_url('index.php?type=customer');
$customerLoginUrl = base_url('index.php?type=customer');
$teamLoginUrl = base_url('index.php?type=admin');
$customerHomeUrl = base_url('customer_dashboard.php');
$staffHomeUrl = base_url('dashboard.php');
?>

<div class="container">
    <header class="nav">
        <a class="brand" href="<?php echo htmlspecialchars(base_url('/'), ENT_QUOTES, 'UTF-8'); ?>">
            <span class="brand-mark">CA</span>
            <span class="brand-copy">
                <span class="brand-name">Cavite Auto Supplies &amp; Services</span>
                <span class="brand-sub">Public browse and secure booking</span>
            </span>
        </a>

        <div class="nav-actions">
            <?php if ($isCustomerLoggedIn): ?>
                <a class="btn btn-primary" href="<?php echo htmlspecialchars($customerHomeUrl, ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-gauge"></i> Customer Dashboard</a>
            <?php elseif ($isStaffLoggedIn): ?>
                <a class="btn btn-primary" href="<?php echo htmlspecialchars($staffHomeUrl, ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-briefcase"></i> Team Workspace</a>
            <?php else: ?>
                <a class="btn btn-light" href="<?php echo htmlspecialchars($teamLoginUrl, ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-user-gear"></i> Team Login</a>
                <a class="btn btn-primary" href="<?php echo htmlspecialchars($customerLoginUrl, ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-right-to-bracket"></i> Customer Login</a>
            <?php endif; ?>
        </div>
    </header>

    <section class="hero">
        <div class="hero-grid">
            <div>
                <span class="chip"><i class="fas fa-compass"></i> Public Service Catalog</span>
                <h1>Find trusted shops, compare services, and browse auto parts before you sign in.</h1>
                <p class="lead">
                    Visitors can explore featured shops, services, and products from the same live inventory and service setup used by the internal operations team.
                    Sign in only when you are ready to book, checkout, or manage your records.
                </p>
                <div class="hero-actions">
                    <a class="btn btn-warm" href="<?php echo htmlspecialchars($browseServicesUrl, ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-calendar-check"></i> Browse Services</a>
                    <a class="btn btn-primary" href="<?php echo htmlspecialchars($browseProductsUrl, ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-cart-shopping"></i> Browse Parts</a>
                    <a class="btn btn-light" href="<?php echo htmlspecialchars($browseShopsUrl, ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-store"></i> Browse Shops</a>
                </div>
            </div>
            <div class="metrics">
                <div class="metric">
                    <div>
                        <div class="metric-label">Featured Shops</div>
                        <div class="metric-value"><?php echo count($featuredShops); ?></div>
                    </div>
                    <i class="fas fa-shop" style="color:#0f766e;"></i>
                </div>
                <div class="metric">
                    <div>
                        <div class="metric-label">Live Services</div>
                        <div class="metric-value"><?php echo count($featuredServices); ?></div>
                    </div>
                    <i class="fas fa-screwdriver-wrench" style="color:#ea580c;"></i>
                </div>
                <div class="metric">
                    <div>
                        <div class="metric-label">Parts In Showcase</div>
                        <div class="metric-value"><?php echo count($featuredProducts); ?></div>
                    </div>
                    <i class="fas fa-boxes-stacked" style="color:#115e59;"></i>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="section-head">
            <div>
                <h2 class="section-title">Featured Shops</h2>
                <div class="section-sub">Browse active shops and compare service locations.</div>
            </div>
        </div>

        <?php if (!empty($featuredShops)): ?>
            <div class="grid">
                <?php foreach ($featuredShops as $shop): ?>
                    <article class="card">
                        <div class="thumb">
                            <?php if (!empty($shop['image'])): ?>
                                <img src="<?php echo htmlspecialchars((string) $shop['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string) ($shop['shop_name'] ?? 'Shop'), ENT_QUOTES, 'UTF-8'); ?>">
                            <?php else: ?>
                                <i class="fas fa-shop"></i>
                            <?php endif; ?>
                        </div>
                        <h3><?php echo htmlspecialchars((string) ($shop['shop_name'] ?? 'Unnamed Shop'), ENT_QUOTES, 'UTF-8'); ?></h3>
                        <div class="meta">
                            <div><i class="fas fa-location-dot"></i> <?php echo htmlspecialchars(trim((string) (($shop['location'] ?? '') . ', ' . ($shop['city'] ?? ''))), ENT_QUOTES, 'UTF-8'); ?></div>
                            <div><i class="fas fa-phone"></i> <?php echo htmlspecialchars((string) ($shop['phone'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div class="price">Avg. Service: PHP <?php echo number_format((float) ($shop['avg_service_price'] ?? 0), 2); ?></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty">No shops are available for preview yet.</div>
        <?php endif; ?>
    </section>

    <section class="section">
        <div class="section-head">
            <div>
                <h2 class="section-title">Top Services</h2>
                <div class="section-sub">Sample available services and expected duration.</div>
            </div>
        </div>

        <?php if (!empty($featuredServices)): ?>
            <div class="grid">
                <?php foreach ($featuredServices as $service): ?>
                    <article class="card">
                        <div class="thumb">
                            <?php if (!empty($service['image'])): ?>
                                <img src="<?php echo htmlspecialchars((string) $service['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string) ($service['service_type'] ?? 'Service'), ENT_QUOTES, 'UTF-8'); ?>">
                            <?php else: ?>
                                <i class="fas fa-screwdriver-wrench"></i>
                            <?php endif; ?>
                        </div>
                        <h3><?php echo htmlspecialchars((string) ($service['service_type'] ?? 'Service'), ENT_QUOTES, 'UTF-8'); ?></h3>
                        <div class="meta">
                            <div><i class="fas fa-layer-group"></i> <?php echo htmlspecialchars((string) ($service['category'] ?? 'General'), ENT_QUOTES, 'UTF-8'); ?></div>
                            <div><i class="fas fa-clock"></i> <?php echo (int) ($service['duration_minutes'] ?? 0); ?> mins</div>
                        </div>
                        <div class="price">PHP <?php echo number_format((float) ($service['price'] ?? 0), 2); ?></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty">No services are currently available for preview.</div>
        <?php endif; ?>
    </section>

    <section class="section">
        <div class="section-head">
            <div>
                <h2 class="section-title">Popular Parts</h2>
                <div class="section-sub">Preview products and stock levels before checkout.</div>
            </div>
        </div>

        <?php if (!empty($featuredProducts)): ?>
            <div class="grid">
                <?php foreach ($featuredProducts as $product): ?>
                    <article class="card">
                        <div class="thumb">
                            <?php if (!empty($product['image'])): ?>
                                <img src="<?php echo htmlspecialchars((string) $product['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string) ($product['part_name'] ?? 'Part'), ENT_QUOTES, 'UTF-8'); ?>">
                            <?php else: ?>
                                <i class="fas fa-box-open"></i>
                            <?php endif; ?>
                        </div>
                        <h3><?php echo htmlspecialchars((string) ($product['part_name'] ?? 'Part Item'), ENT_QUOTES, 'UTF-8'); ?></h3>
                        <div class="meta">
                            <div><i class="fas fa-tag"></i> <?php echo htmlspecialchars((string) ($product['category'] ?? 'General'), ENT_QUOTES, 'UTF-8'); ?></div>
                            <div><i class="fas fa-layer-group"></i> Stock: <?php echo (int) ($product['quantity'] ?? 0); ?></div>
                        </div>
                        <div class="price">PHP <?php echo number_format((float) ($product['unit_price'] ?? 0), 2); ?></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty">No products are currently available for preview.</div>
        <?php endif; ?>
    </section>

    <footer class="footer">
        Public browsing is available to all visitors. Secure booking, checkout, and account history require login.
    </footer>
</div>
</body>
</html>
