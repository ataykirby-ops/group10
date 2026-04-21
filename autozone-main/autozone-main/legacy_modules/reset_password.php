<?php
require_once __DIR__ . '/../config/db.php';

$token = $_GET['token'] ?? '';
$valid = false;
$email = '';
if ($token) {
    $token_hash = hash('sha256', $token);
    execute_query('CREATE TABLE IF NOT EXISTS password_reset_tokens (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, token_hash VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_user (user_id), INDEX idx_token (token_hash));');
    $stmt = execute_query('SELECT prt.user_id, u.email, prt.expires_at FROM password_reset_tokens prt JOIN users u ON prt.user_id = u.id WHERE prt.token_hash = ? LIMIT 1', [$token_hash], 's');
    $res = $stmt->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        if (strtotime($row['expires_at']) >= time()) {
            $valid = true;
            $email = $row['email'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Cavite Auto Supplies &amp; Services</title>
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
                    <div class="auth-brand-subtitle">Secure password reset for team accounts</div>
                </div>
            </div>

            <div class="auth-headline-wrap">
                <span class="auth-chip"><i class="fas fa-lock"></i> Secure reset</span>
                <h1 class="auth-headline">Set a fresh password and get back to work.</h1>
                <p class="auth-lead">
                    Finish the reset step here, then head back into the operations workspace with your updated credentials.
                </p>
            </div>

            <ul class="auth-copy-list">
                <li><i class="fas fa-check-circle"></i> Validates reset links before accepting a new password.</li>
                <li><i class="fas fa-check-circle"></i> Keeps recovery inside the refreshed auth flow.</li>
                <li><i class="fas fa-check-circle"></i> Returns the account cleanly to the login screen.</li>
            </ul>

            <div class="auth-hero-foot">
                <div class="auth-stat">
                    <span class="auth-stat-value">Verified</span>
                    <span class="auth-stat-label">Only active reset links can continue.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Simple</span>
                    <span class="auth-stat-label">One password form, then back to sign in.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Protected</span>
                    <span class="auth-stat-label">Works with the same account security model.</span>
                </div>
            </div>
        </section>

        <section class="auth-panel auth-panel--compact">
            <div class="auth-panel-head">
                <div class="auth-panel-kicker">Reset password</div>
                <h2 class="auth-panel-title"><?php echo !$token ? 'Invalid reset link' : ($valid ? 'Create a new password' : 'Reset link expired'); ?></h2>
                <p class="auth-panel-copy">
                    <?php echo !$token
                        ? 'The recovery link is missing a token.'
                        : ($valid ? 'Choose a strong new password for the account below.' : 'This recovery link is invalid or no longer active.'); ?>
                </p>
            </div>

            <?php if (!$token): ?>
                <div class="auth-alert auth-alert--error">Invalid reset link.</div>
            <?php elseif (!$valid): ?>
                <div class="auth-alert auth-alert--error">This reset link is invalid or has expired.</div>
            <?php else: ?>
                <form method="post" action="modules/password_reset_submit.php" class="auth-form" id="resetPasswordForm">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="auth-note">
                        <strong>Resetting for:</strong><br>
                        <?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>
                    </div>

                    <div class="auth-field">
                        <label class="auth-label" for="password">New password</label>
                        <input class="auth-input auth-input--with-icon" type="password" id="password" name="password" autocomplete="new-password" required placeholder="Enter a new password (minimum 8 characters)">
                        <button class="auth-icon-btn" type="button" data-toggle-password data-target="password" aria-label="Toggle password visibility">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>

                    <div class="auth-field">
                        <label class="auth-label" for="password_confirm">Confirm password</label>
                        <input class="auth-input auth-input--with-icon" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required placeholder="Repeat the new password">
                        <button class="auth-icon-btn" type="button" data-toggle-password data-target="password_confirm" aria-label="Toggle confirm password visibility">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>

                    <button class="auth-submit" type="submit" data-submit-label="Updating password">
                        <span class="auth-submit-text">Set new password</span>
                    </button>
                </form>
            <?php endif; ?>

            <div class="auth-footer">
                <span>Ready to sign in?</span>
                <a href="admin_login.php">Back to login</a>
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

        var resetPasswordForm = document.getElementById('resetPasswordForm');
        if (resetPasswordForm) {
            resetPasswordForm.addEventListener('submit', function() {
                var button = this.querySelector('.auth-submit');
                button.disabled = true;
                button.innerHTML = '<span class="auth-submit-state"><span class="auth-spinner"></span><span>Updating password...</span></span>';
            });
        }
    </script>
</body>
</html>
