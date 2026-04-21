<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration - Cavite Auto Supplies &amp; Services</title>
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
                    <div class="auth-brand-subtitle">Quick customer onboarding for service bookings and orders</div>
                </div>
            </div>

            <div class="auth-headline-wrap">
                <span class="auth-chip"><i class="fas fa-bolt"></i> Quick registration</span>
                <h1 class="auth-headline">Create your customer account in one calm, fast step.</h1>
                <p class="auth-lead">
                    Set up your profile once, then come back to book services, check orders, and manage your visit history without retyping the basics.
                </p>
            </div>

            <ul class="auth-copy-list">
                <li><i class="fas fa-check-circle"></i> Designed for fast customer onboarding on desktop and mobile.</li>
                <li><i class="fas fa-check-circle"></i> Keeps service details ready for the next appointment.</li>
                <li><i class="fas fa-check-circle"></i> Matches the same visual language as the refreshed login flow.</li>
            </ul>

            <div class="auth-hero-foot">
                <div class="auth-stat">
                    <span class="auth-stat-value">Book faster</span>
                    <span class="auth-stat-label">Return without rebuilding your profile each time.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Track activity</span>
                    <span class="auth-stat-label">See orders and bookings from one account.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Stay ready</span>
                    <span class="auth-stat-label">Add extra vehicle details after sign in if needed.</span>
                </div>
            </div>
        </section>

        <section class="auth-panel auth-panel--compact">
            <div class="auth-panel-head">
                <div class="auth-panel-kicker">Customer registration</div>
                <h2 class="auth-panel-title">Create your account</h2>
                <p class="auth-panel-copy">Enter the essentials below and you will be ready to sign in right away.</p>
            </div>

            <?php if (isset($_GET['error'])): ?>
                <div class="auth-alert auth-alert--error"><?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['success'])): ?>
                <div class="auth-alert auth-alert--success"><?php echo htmlspecialchars($_GET['success'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <div id="registerAlert" class="auth-alert auth-alert--error auth-hidden"></div>

            <form id="registrationForm" method="POST" action="modules/customer_register_submit.php" class="auth-form">
                <div class="auth-field">
                    <label class="auth-label" for="fullName">Full name</label>
                    <input class="auth-input" type="text" id="fullName" name="full_name" required placeholder="Your full name" autocomplete="name">
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="email">Email address</label>
                    <input class="auth-input" type="email" id="email" name="email" required placeholder="you@example.com" autocomplete="email">
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="password">Password</label>
                    <input class="auth-input auth-input--with-icon" type="password" id="password" name="password" required placeholder="Use at least 8 characters" autocomplete="new-password">
                    <button class="auth-icon-btn" type="button" data-toggle-password data-target="password" aria-label="Toggle password visibility">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="confirmPassword">Confirm password</label>
                    <input class="auth-input auth-input--with-icon" type="password" id="confirmPassword" name="confirm_password" required placeholder="Re-enter your password" autocomplete="new-password">
                    <button class="auth-icon-btn" type="button" data-toggle-password data-target="confirmPassword" aria-label="Toggle confirm password visibility">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <button type="submit" class="auth-submit" data-submit-label="Creating account">
                    <span class="auth-submit-text">Create account</span>
                </button>
            </form>

            <div class="auth-note">
                <strong>Good to know:</strong> You can add your address, phone number, and vehicle details to your profile after sign in.
            </div>

            <div class="auth-footer">
                <span>Already have an account?</span>
                <a href="index.php?type=customer">Login here</a>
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

        document.getElementById('registrationForm').addEventListener('submit', function(event) {
            var alertDiv = document.getElementById('registerAlert');
            var password = document.getElementById('password').value;
            var confirmPassword = document.getElementById('confirmPassword').value;

            alertDiv.classList.add('auth-hidden');
            alertDiv.textContent = '';

            if (password.length < 8) {
                event.preventDefault();
                alertDiv.textContent = 'Password must be at least 8 characters long.';
                alertDiv.classList.remove('auth-hidden');
                return;
            }

            if (password !== confirmPassword) {
                event.preventDefault();
                alertDiv.textContent = 'Passwords do not match.';
                alertDiv.classList.remove('auth-hidden');
                return;
            }

            var button = this.querySelector('.auth-submit');
            button.disabled = true;
            button.innerHTML = '<span class="auth-submit-state"><span class="auth-spinner"></span><span>Creating account...</span></span>';
        });
    </script>
</body>
</html>
