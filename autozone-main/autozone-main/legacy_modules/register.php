<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$page_title = 'Create Account - Cavite Auto Supplies & Services';
?>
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
    <link rel="stylesheet" href="assets/css/auth-experience.css?v=<?php echo time(); ?>">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-hero">
            <div class="auth-brand">
                <div class="auth-brand-mark">CASS</div>
                <div class="auth-brand-copy">
                    <div class="auth-brand-name">Cavite Auto Supplies &amp; Services</div>
                    <div class="auth-brand-subtitle">Team account creation for the service workspace</div>
                </div>
            </div>

            <div class="auth-headline-wrap">
                <span class="auth-chip"><i class="fas fa-user-plus"></i> Team onboarding</span>
                <h1 class="auth-headline">Create a clean, secure login for your next team member.</h1>
                <p class="auth-lead">
                    Start a new access account for the operations side of the platform, then sign in to inventory, bookings, and customer management.
                </p>
            </div>

            <ul class="auth-copy-list">
                <li><i class="fas fa-check-circle"></i> Straightforward setup for new team access.</li>
                <li><i class="fas fa-check-circle"></i> Same polished system used across the login flow.</li>
                <li><i class="fas fa-check-circle"></i> Optimized for desktop onboarding and mobile follow-up.</li>
            </ul>

            <div class="auth-hero-foot">
                <div class="auth-stat">
                    <span class="auth-stat-value">Fast setup</span>
                    <span class="auth-stat-label">Create the account and move straight into operations.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Secure</span>
                    <span class="auth-stat-label">Password-protected access with tenant-aware onboarding.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Consistent</span>
                    <span class="auth-stat-label">Matches the rest of the redesigned auth system.</span>
                </div>
            </div>
        </section>

        <section class="auth-panel auth-panel--compact">
            <div class="auth-mobile-brand auth-brand">
                <div class="auth-brand-mark">CASS</div>
                <div class="auth-brand-copy">
                    <div class="auth-brand-name">Cavite Auto Supplies &amp; Services</div>
                    <div class="auth-brand-subtitle auth-muted">Team account creation</div>
                </div>
            </div>

            <div class="auth-panel-head">
                <div class="auth-panel-kicker">Create a team account</div>
                <h2 class="auth-panel-title">Set up access for the operations workspace</h2>
                <p class="auth-panel-copy">Complete the details below, then head back to sign in once the account is created.</p>
            </div>

            <?php if (isset($_GET['error'])): ?>
                <div class="auth-alert auth-alert--error"><?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="POST" action="modules/register.php" class="auth-form" id="teamRegisterForm">
                <div class="auth-field">
                    <label class="auth-label" for="fullname">Full name</label>
                    <input class="auth-input" type="text" id="fullname" name="fullname" placeholder="Enter the team member's full name" autocomplete="name" required>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="email">Email address</label>
                    <input class="auth-input" type="email" id="email" name="email" placeholder="name@caviteauto.local" autocomplete="email" required>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="password">Password</label>
                    <input class="auth-input auth-input--with-icon" type="password" id="password" name="password" placeholder="Create a password" autocomplete="new-password" required minlength="8">
                    <button class="auth-icon-btn" type="button" data-toggle-password data-target="password" aria-label="Toggle password visibility">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="confirm_password">Confirm password</label>
                    <input class="auth-input auth-input--with-icon" type="password" id="confirm_password" name="confirm_password" placeholder="Repeat the password" autocomplete="new-password" required minlength="8">
                    <button class="auth-icon-btn" type="button" data-toggle-password data-target="confirm_password" aria-label="Toggle confirm password visibility">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <button class="auth-submit" type="submit" data-submit-label="Creating account">
                    <span class="auth-submit-text">Create account</span>
                </button>
            </form>

            <div class="auth-footer">
                <span>Already have access?</span>
                <a href="index.php">Return to sign in</a>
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

        document.getElementById('teamRegisterForm').addEventListener('submit', function() {
            var button = this.querySelector('.auth-submit');
            button.disabled = true;
            button.innerHTML = '<span class="auth-submit-state"><span class="auth-spinner"></span><span>Creating account...</span></span>';
        });
    </script>
</body>
</html>
