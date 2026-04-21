<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - Cavite Auto Supplies &amp; Services</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Sora:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo base_url('assets/css/auth-experience.css'); ?>?v=<?php echo time(); ?>">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-hero">
            <div class="auth-brand">
                <div class="auth-brand-mark">CASS</div>
                <div class="auth-brand-copy">
                    <div class="auth-brand-name">Cavite Auto Supplies &amp; Services</div>
                    <div class="auth-brand-subtitle">Customer service access for bookings, orders, and follow-ups</div>
                </div>
            </div>

            <div class="auth-headline-wrap">
                <span class="auth-chip"><i class="fas fa-car"></i> Customer access</span>
                <h1 class="auth-headline">Pick up where your last visit left off.</h1>
                <p class="auth-lead">
                    Sign in to review your bookings, manage your cart, leave service feedback, and keep your vehicle details ready for the next appointment.
                </p>
            </div>

            <ul class="auth-copy-list">
                <li><i class="fas fa-check-circle"></i> Faster repeat bookings with your profile already in place.</li>
                <li><i class="fas fa-check-circle"></i> Clear links back to parts, services, and order history.</li>
                <li><i class="fas fa-check-circle"></i> A calmer mobile experience for customers checking in on the go.</li>
            </ul>

            <div class="auth-hero-foot">
                <div class="auth-stat">
                    <span class="auth-stat-value">Bookings</span>
                    <span class="auth-stat-label">Schedule and track service visits more easily.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Orders</span>
                    <span class="auth-stat-label">Check product activity without extra calls.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Reviews</span>
                    <span class="auth-stat-label">Share service feedback after completed work.</span>
                </div>
            </div>
        </section>

        <section class="auth-panel auth-panel--compact">
            <div class="auth-mobile-brand auth-brand">
                <div class="auth-brand-mark">CASS</div>
                <div class="auth-brand-copy">
                    <div class="auth-brand-name">Cavite Auto Supplies &amp; Services</div>
                    <div class="auth-brand-subtitle auth-muted">Customer access</div>
                </div>
            </div>

            <div class="auth-panel-head">
                <div class="auth-panel-kicker">Customer portal</div>
                <h2 class="auth-panel-title">Sign in to your service account</h2>
                <p class="auth-panel-copy">Use the same account you created for booking services, shopping parts, and tracking your activity.</p>
            </div>

            <?php if (isset($_GET['error'])): ?>
                <div class="auth-alert auth-alert--error"><?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form id="loginForm" method="POST" action="<?php echo base_url('customer/login'); ?>" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="next" value="<?php echo htmlspecialchars((string) ($next_path ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

                <div class="auth-field">
                    <label class="auth-label" for="email">Email address</label>
                    <input class="auth-input" type="email" id="email" name="email" required placeholder="your@email.com" autocomplete="email" autofocus>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="password">Password</label>
                    <input class="auth-input auth-input--with-icon" type="password" id="password" name="password" required placeholder="Enter your password" autocomplete="current-password">
                    <button class="auth-icon-btn" type="button" data-toggle-password data-target="password" aria-label="Toggle password visibility">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <div class="auth-inline">
                    <label class="auth-checkbox-row" for="rememberMe">
                        <input type="checkbox" id="rememberMe" name="remember_me" value="1">
                        <span>Remember me</span>
                    </label>
                    <a class="auth-link" href="<?php echo base_url('customer_forgot_password.php' . (($next_path ?? '') !== '' ? '?next=' . urlencode((string) $next_path) : '')); ?>">Forgot password?</a>
                </div>

                <button type="submit" class="auth-submit" data-submit-label="Signing in">
                    <span class="auth-submit-text">Sign in</span>
                </button>
            </form>

            <div class="auth-footer">
                <span>Need a customer account?</span>
                <a href="<?php echo base_url('customer_register_simple.php'); ?>">Create one here</a>
            </div>

            <div class="auth-divider">or</div>

            <div class="auth-footer">
                <span>Looking for the team workspace?</span>
                <a href="<?php echo base_url('index.php' . (($next_path ?? '') !== '' ? '?next=' . urlencode((string) $next_path) : '')); ?>">Go to admin and staff access</a>
            </div>
        </section>
    </main>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach(function(button) {
            button.addEventListener('click', function() {
                var target = document.getElementById(button.getAttribute('data-target'));
                var icon = button.querySelector('i');
                if (!target || !icon) {
                    return;
                }

                var showPassword = target.type === 'password';
                target.type = showPassword ? 'text' : 'password';
                icon.classList.toggle('fa-eye', !showPassword);
                icon.classList.toggle('fa-eye-slash', showPassword);
            });
        });

        document.getElementById('loginForm').addEventListener('submit', function() {
            var button = this.querySelector('.auth-submit');
            button.disabled = true;
            button.innerHTML = '<span class="auth-submit-state"><span class="auth-spinner"></span><span>Signing in...</span></span>';
        });
    </script>
</body>
</html>
