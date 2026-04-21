<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Team Login - Cavite Auto Supplies &amp; Services</title>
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
                    <div class="auth-brand-subtitle">Operations portal for staff, managers, and owners</div>
                </div>
            </div>

            <div class="auth-headline-wrap">
                <span class="auth-chip"><i class="fas fa-user-shield"></i> Team operations</span>
                <h1 class="auth-headline">Step into the workspace that keeps the shop floor moving.</h1>
                <p class="auth-lead">
                    Access inventory, supplier coordination, bookings, and customer activity from one premium dashboard experience.
                </p>
            </div>

            <ul class="auth-copy-list">
                <li><i class="fas fa-check-circle"></i> Built for front desk coordination and owner-level visibility.</li>
                <li><i class="fas fa-check-circle"></i> Clean access path for multi-role teams.</li>
                <li><i class="fas fa-check-circle"></i> Designed to feel calmer and faster at the point of work.</li>
            </ul>

            <div class="auth-hero-foot">
                <div class="auth-stat">
                    <span class="auth-stat-value">Daily Flow</span>
                    <span class="auth-stat-label">See operations without visual clutter.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Role-Aware</span>
                    <span class="auth-stat-label">Login routes match staff responsibilities.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Secure</span>
                    <span class="auth-stat-label">CSRF-protected and session-backed access.</span>
                </div>
            </div>
        </section>

        <section class="auth-panel auth-panel--compact">
            <div class="auth-mobile-brand auth-brand">
                <div class="auth-brand-mark">CASS</div>
                <div class="auth-brand-copy">
                    <div class="auth-brand-name">Cavite Auto Supplies &amp; Services</div>
                    <div class="auth-brand-subtitle auth-muted">Team access</div>
                </div>
            </div>

            <div class="auth-panel-head">
                <div class="auth-panel-kicker">Operations portal</div>
                <h2 class="auth-panel-title">Sign in to the team workspace</h2>
                <p class="auth-panel-copy">Use your staff, manager, or owner credentials to continue.</p>
            </div>

            <nav class="auth-tabs" aria-label="Team auth navigation">
                <div class="auth-tab is-active"><i class="fas fa-right-to-bracket"></i><span>Login</span></div>
                <a href="<?php echo base_url('admin_register.php'); ?>" class="auth-tab"><i class="fas fa-user-plus"></i><span>Owner setup</span></a>
            </nav>

            <?php if (isset($_GET['error'])): ?>
                <div class="auth-alert auth-alert--error"><?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['created'])): ?>
                <div class="auth-alert auth-alert--success">Account created. Sign in to continue.</div>
            <?php endif; ?>
            <?php if (isset($_GET['reset'])): ?>
                <div class="auth-alert auth-alert--success">Password updated. Sign in with your new password.</div>
            <?php endif; ?>

            <form method="post" action="<?php echo base_url('admin/login'); ?>" class="auth-form" id="adminLoginForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="next" value="<?php echo htmlspecialchars((string) ($next_path ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

                <div class="auth-field">
                    <label class="auth-label" for="email">Email address</label>
                    <input class="auth-input" id="email" name="email" type="email" placeholder="admin@caviteauto.local" autocomplete="email" required>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="password">Password</label>
                    <input class="auth-input auth-input--with-icon" id="password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required>
                    <button class="auth-icon-btn" type="button" data-toggle-password data-target="password" aria-label="Toggle password visibility">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <button class="auth-submit" type="submit" data-submit-label="Signing in">
                    <span class="auth-submit-text">Open workspace</span>
                </button>
            </form>

            <div class="auth-inline">
                <a class="auth-link" href="<?php echo base_url('index.php?type=customer' . (($next_path ?? '') !== '' ? '&next=' . urlencode((string) $next_path) : '')); ?>">Switch to customer access</a>
                <a class="auth-link" href="<?php echo base_url('forgot_password.php'); ?>">Forgot password?</a>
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

        document.getElementById('adminLoginForm').addEventListener('submit', function() {
            var button = this.querySelector('.auth-submit');
            button.disabled = true;
            button.innerHTML = '<span class="auth-submit-state"><span class="auth-spinner"></span><span>Opening workspace...</span></span>';
        });
    </script>
</body>
</html>
