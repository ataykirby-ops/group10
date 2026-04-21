<?php
require_once __DIR__ . '/../config/db.php';

$stmt = execute_query("SELECT COUNT(*) as cnt FROM users WHERE role IN ('admin','owner')");
$res = $stmt->get_result()->fetch_assoc();
$ownerExists = ((int) ($res['cnt'] ?? 0)) > 0;

if (isset($_SESSION['user_id']) && in_array($_SESSION['role'] ?? '', ['admin', 'owner', 'manager'], true)) {
    header('Location: admin_dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Setup - Cavite Auto Supplies &amp; Services</title>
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
                    <div class="auth-brand-subtitle">Owner and admin setup for the operations workspace</div>
                </div>
            </div>

            <div class="auth-headline-wrap">
                <span class="auth-chip"><i class="fas fa-key"></i> First-time setup</span>
                <h1 class="auth-headline">Create the first leadership account for your service workspace.</h1>
                <p class="auth-lead">
                    Use this page when the platform is being initialized and the owner or primary admin still needs to be created.
                </p>
            </div>

            <ul class="auth-copy-list">
                <li><i class="fas fa-check-circle"></i> Reserved for owner and initial admin provisioning.</li>
                <li><i class="fas fa-check-circle"></i> Keeps the first account separate from day-to-day staff onboarding.</li>
                <li><i class="fas fa-check-circle"></i> Styled consistently with the refreshed access experience.</li>
            </ul>

            <div class="auth-hero-foot">
                <div class="auth-stat">
                    <span class="auth-stat-value">Owner-first</span>
                    <span class="auth-stat-label">Create the top-level account intentionally.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Guided</span>
                    <span class="auth-stat-label">Simple role selection for the initial account.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Ready</span>
                    <span class="auth-stat-label">Finish setup and continue straight to login.</span>
                </div>
            </div>
        </section>

        <section class="auth-panel auth-panel--compact">
            <div class="auth-panel-head">
                <div class="auth-panel-kicker">Owner setup</div>
                <h2 class="auth-panel-title"><?php echo $ownerExists ? 'Initial owner account already exists' : 'Create the first admin account'; ?></h2>
                <p class="auth-panel-copy">
                    <?php echo $ownerExists
                        ? 'This setup route is no longer needed. Continue to the team login page.'
                        : 'Complete the form below to create the owner or admin account for this workspace.'; ?>
                </p>
            </div>

            <?php if ($ownerExists): ?>
                <div class="auth-note">
                    <strong>Setup complete.</strong> An owner or admin account is already present in the system, so this initialization step has been closed.
                </div>
                <div class="auth-footer">
                    <span>Ready to continue?</span>
                    <a href="admin_login.php">Go to admin login</a>
                </div>
            <?php else: ?>
                <?php if (isset($_GET['error'])): ?>
                    <div class="auth-alert auth-alert--error"><?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <form method="post" action="modules/admin_register_submit.php" class="auth-form" id="ownerSetupForm">
                    <div class="auth-field">
                        <label class="auth-label" for="full_name">Full name</label>
                        <input class="auth-input" id="full_name" type="text" name="full_name" autocomplete="name" required placeholder="Enter the account owner's name">
                    </div>

                    <div class="auth-field">
                        <label class="auth-label" for="email">Email address</label>
                        <input class="auth-input" id="email" type="email" name="email" autocomplete="email" required placeholder="owner@caviteauto.local">
                    </div>

                    <div class="auth-field">
                        <label class="auth-label" for="password">Password</label>
                        <input class="auth-input auth-input--with-icon" id="password" type="password" name="password" autocomplete="new-password" required placeholder="Create a password">
                        <button class="auth-icon-btn" type="button" data-toggle-password data-target="password" aria-label="Toggle password visibility">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>

                    <div class="auth-field">
                        <label class="auth-label" for="role">Role</label>
                        <select class="auth-select" id="role" name="role">
                            <option value="owner">Owner</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>

                    <button class="auth-submit" type="submit" data-submit-label="Creating owner access">
                        <span class="auth-submit-text">Create owner access</span>
                    </button>
                </form>

                <div class="auth-footer">
                    <span>Already set up the workspace?</span>
                    <a href="admin_login.php">Return to login</a>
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

        var ownerSetupForm = document.getElementById('ownerSetupForm');
        if (ownerSetupForm) {
            ownerSetupForm.addEventListener('submit', function() {
                var button = this.querySelector('.auth-submit');
                button.disabled = true;
                button.innerHTML = '<span class="auth-submit-state"><span class="auth-spinner"></span><span>Creating owner access...</span></span>';
            });
        }
    </script>
</body>
</html>
