<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></title>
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
                    <div class="auth-brand-subtitle">Modern service operations for teams and vehicle owners</div>
                </div>
            </div>

            <div class="auth-headline-wrap">
                <span class="auth-chip"><i class="fas fa-shield-halved"></i> Secure access</span>
                <h1 class="auth-headline">One polished workspace for bookings, inventory, and customer care.</h1>
                <p class="auth-lead">
                    Sign in as a team member or customer to manage parts, schedule services, review orders, and stay in sync from any device.
                </p>
            </div>

            <ul class="auth-copy-list">
                <li><i class="fas fa-check-circle"></i> Smooth handoff between staff operations and customer self-service.</li>
                <li><i class="fas fa-check-circle"></i> Clear, role-based access for service desks, managers, and returning customers.</li>
                <li><i class="fas fa-check-circle"></i> Responsive experience built for front-office desks and mobile follow-ups.</li>
            </ul>

            <div class="auth-hero-foot">
                <div class="auth-stat">
                    <span class="auth-stat-value">Inventory</span>
                    <span class="auth-stat-label">Track parts and restocking in one flow.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Bookings</span>
                    <span class="auth-stat-label">Handle appointments and service history cleanly.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Customer Care</span>
                    <span class="auth-stat-label">Give customers a calmer way to return and book again.</span>
                </div>
            </div>
        </section>

        <section class="auth-panel auth-panel--compact">
            <div class="auth-mobile-brand auth-brand">
                <div class="auth-brand-mark">CASS</div>
                <div class="auth-brand-copy">
                    <div class="auth-brand-name">Cavite Auto Supplies &amp; Services</div>
                    <div class="auth-brand-subtitle auth-muted">Service access</div>
                </div>
            </div>

            <div class="auth-panel-head">
                <div class="auth-panel-kicker"><?php echo $login_type === 'admin' ? 'Team access' : 'Customer access'; ?></div>
                <h2 class="auth-panel-title"><?php echo $login_type === 'admin' ? 'Welcome back to operations' : 'Return to your service account'; ?></h2>
                <p class="auth-panel-copy">
                    <?php echo $login_type === 'admin'
                        ? 'Open the team workspace to manage bookings, suppliers, and day-to-day service activity.'
                        : 'Sign in to review orders, manage bookings, and keep your service details up to date.'; ?>
                </p>
            </div>

            <nav class="auth-tabs" aria-label="Login type">
                <a href="<?php echo base_url('index.php?type=admin' . ($next_path !== '' ? '&next=' . urlencode((string) $next_path) : '')); ?>" class="auth-tab <?php echo $login_type === 'admin' ? 'is-active' : ''; ?>">
                    <i class="fas fa-user-gear"></i>
                    <span>Admin and Staff</span>
                </a>
                <a href="<?php echo base_url('index.php?type=customer' . ($next_path !== '' ? '&next=' . urlencode((string) $next_path) : '')); ?>" class="auth-tab <?php echo $login_type === 'customer' ? 'is-active' : ''; ?>">
                    <i class="fas fa-car-side"></i>
                    <span>Customer</span>
                </a>
            </nav>

            <?php if (isset($_GET['error'])): ?>
                <div class="auth-alert auth-alert--error"><?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if (isset($_GET['success'])): ?>
                <div class="auth-alert auth-alert--success"><?php echo htmlspecialchars($_GET['success'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if ($login_type === 'admin'): ?>
                <form method="post" action="<?php echo base_url('admin/login'); ?>" class="auth-form" id="adminUnifiedLoginForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="form_origin" value="unified">
                    <input type="hidden" name="next" value="<?php echo htmlspecialchars((string) ($next_path ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="auth-field">
                        <label class="auth-label" for="admin-email">Email address</label>
                        <input class="auth-input" type="email" id="admin-email" name="email" placeholder="admin@caviteauto.local" autocomplete="email" required>
                    </div>

                    <div class="auth-field">
                        <label class="auth-label" for="admin-password">Password</label>
                        <input class="auth-input auth-input--with-icon" type="password" id="admin-password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                        <button class="auth-icon-btn" type="button" data-toggle-password data-target="admin-password" aria-label="Toggle password visibility">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>

                    <button class="auth-submit" type="submit" data-submit-label="Enter workspace">
                        <span class="auth-submit-text">Enter workspace</span>
                    </button>
                </form>

                <div class="auth-note">
                    <strong>Need a new team account?</strong> Create a fresh account for staff access or use the owner setup flow if this is the first deployment.
                </div>

                <div class="auth-footer">
                    <span>Need sign-in access?</span>
                    <a href="<?php echo base_url('register.php'); ?>">Create a team account</a>
                </div>
            <?php else: ?>
                <form method="post" action="<?php echo base_url('customer/login'); ?>" class="auth-form" id="customerUnifiedLoginForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="form_origin" value="unified">
                    <input type="hidden" name="next" value="<?php echo htmlspecialchars((string) ($next_path ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="auth-field">
                        <label class="auth-label" for="customer-email">Email address</label>
                        <input class="auth-input" type="email" id="customer-email" name="email" placeholder="you@example.com" autocomplete="email" required>
                    </div>

                    <div class="auth-field">
                        <label class="auth-label" for="customer-password">Password</label>
                        <input class="auth-input auth-input--with-icon" type="password" id="customer-password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                        <button class="auth-icon-btn" type="button" data-toggle-password data-target="customer-password" aria-label="Toggle password visibility">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>

                    <div class="auth-inline">
                        <label class="auth-checkbox-row" for="remember-me">
                            <input id="remember-me" type="checkbox" name="remember_me" value="1">
                            <span>Remember me</span>
                        </label>
                        <a class="auth-link" href="<?php echo base_url('customer/login' . ($next_path !== '' ? '?next=' . urlencode((string) $next_path) : '')); ?>">Need help signing in?</a>
                    </div>

                    <button class="auth-submit" type="submit" data-submit-label="Sign in">
                        <span class="auth-submit-text">Sign in</span>
                    </button>
                </form>

                <div class="auth-note">
                    <strong>Create your service profile once.</strong> After that you can book visits, follow orders, and return without re-entering the basics every time.
                </div>

                <div class="auth-footer">
                    <span>New to the service portal?</span>
                    <a href="<?php echo base_url('customer_register_simple.php'); ?>">Create your customer account</a>
                </div>
            <?php endif; ?>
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

        document.querySelectorAll('form').forEach(function(form) {
            form.addEventListener('submit', function() {
                var button = form.querySelector('.auth-submit');
                var label = button ? button.getAttribute('data-submit-label') : 'Please wait';
                if (!button) {
                    return;
                }

                button.disabled = true;
                button.innerHTML = '<span class="auth-submit-state"><span class="auth-spinner"></span><span>' + label + '...</span></span>';
            });
        });
    </script>
</body>
</html>
