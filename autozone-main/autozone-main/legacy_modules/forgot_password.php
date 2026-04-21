<?php
require_once __DIR__ . '/../config/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Recovery - Cavite Auto Supplies &amp; Services</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Sora:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/auth-experience.css?v=<?php echo time(); ?>">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-hero">
            <div class="auth-brand">
                <div class="auth-brand-mark">CASS</div>
                <div class="auth-brand-copy">
                    <div class="auth-brand-name">Cavite Auto Supplies &amp; Services</div>
                    <div class="auth-brand-subtitle">Password recovery for team access</div>
                </div>
            </div>

            <div class="auth-headline-wrap">
                <span class="auth-chip"><i class="fas fa-life-ring"></i> Recovery</span>
                <h1 class="auth-headline">Reset access without losing momentum.</h1>
                <p class="auth-lead">
                    Request a reset link and head back into the workspace with a fresh password and minimal downtime.
                </p>
            </div>

            <ul class="auth-copy-list">
                <li><i class="fas fa-check-circle"></i> Keeps password recovery inside the same branded access flow.</li>
                <li><i class="fas fa-check-circle"></i> Simple handoff back to the team login page.</li>
                <li><i class="fas fa-check-circle"></i> Lightweight recovery step for staff and owner accounts.</li>
            </ul>

            <div class="auth-hero-foot">
                <div class="auth-stat">
                    <span class="auth-stat-value">Email reset</span>
                    <span class="auth-stat-label">Send the recovery link to the account email.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Fast return</span>
                    <span class="auth-stat-label">Get back into operations without a manual reset.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Guided flow</span>
                    <span class="auth-stat-label">One clear route from recovery to login.</span>
                </div>
            </div>
        </section>

        <section class="auth-panel auth-panel--compact">
            <div class="auth-panel-head">
                <div class="auth-panel-kicker">Password recovery</div>
                <h2 class="auth-panel-title">Send a reset link</h2>
                <p class="auth-panel-copy">Enter the account email and we will prepare a recovery link if the address exists.</p>
            </div>

            <?php if (isset($_GET['sent'])): ?>
                <div class="auth-alert auth-alert--success">If that email exists, a reset link was sent.</div>
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
                <div class="auth-alert auth-alert--error"><?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['link'])): ?>
                <div class="auth-note">
                    <strong>Development link:</strong><br>
                    <a class="auth-link" href="<?php echo htmlspecialchars($_GET['link'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($_GET['link'], ENT_QUOTES, 'UTF-8'); ?></a>
                </div>
            <?php endif; ?>

            <form method="post" action="modules/password_reset_request.php" class="auth-form" id="forgotPasswordForm">
                <div class="auth-field">
                    <label class="auth-label" for="email">Account email</label>
                    <input class="auth-input" id="email" name="email" type="email" placeholder="you@caviteauto.local" autocomplete="email" required>
                </div>

                <button class="auth-submit" type="submit" data-submit-label="Sending link">
                    <span class="auth-submit-text">Send reset link</span>
                </button>
            </form>

            <div class="auth-footer">
                <span>Remembered your password?</span>
                <a href="admin_login.php">Back to login</a>
            </div>
        </section>
    </main>

    <script>
        document.getElementById('forgotPasswordForm').addEventListener('submit', function() {
            var button = this.querySelector('.auth-submit');
            button.disabled = true;
            button.innerHTML = '<span class="auth-submit-state"><span class="auth-spinner"></span><span>Sending link...</span></span>';
        });
    </script>
</body>
</html>
