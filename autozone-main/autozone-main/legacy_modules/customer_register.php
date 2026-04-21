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
                    <div class="auth-brand-subtitle">Customer onboarding for service appointments and product activity</div>
                </div>
            </div>

            <div class="auth-headline-wrap">
                <span class="auth-chip"><i class="fas fa-user-plus"></i> Customer registration</span>
                <h1 class="auth-headline">Create a customer profile that is ready for your next visit.</h1>
                <p class="auth-lead">
                    Once your account is active, you can return to book services, review your activity, and stay in step with the shop more easily.
                </p>
            </div>

            <ul class="auth-copy-list">
                <li><i class="fas fa-check-circle"></i> Fast setup with only the core details required up front.</li>
                <li><i class="fas fa-check-circle"></i> Built for repeat visits, order visibility, and booking follow-through.</li>
                <li><i class="fas fa-check-circle"></i> Clean mobile and desktop layout for self-service signups.</li>
            </ul>

            <div class="auth-hero-foot">
                <div class="auth-stat">
                    <span class="auth-stat-value">Appointments</span>
                    <span class="auth-stat-label">Keep service booking within quick reach.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Orders</span>
                    <span class="auth-stat-label">Review product activity from one customer account.</span>
                </div>
                <div class="auth-stat">
                    <span class="auth-stat-value">Follow-ups</span>
                    <span class="auth-stat-label">Return with less friction when you need service again.</span>
                </div>
            </div>
        </section>

        <section class="auth-panel auth-panel--compact">
            <div class="auth-panel-head">
                <div class="auth-panel-kicker">Customer registration</div>
                <h2 class="auth-panel-title">Create your account to access services</h2>
                <p class="auth-panel-copy">Fill in the essentials below. You can add the rest of your profile details later after sign in.</p>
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
                    <input class="auth-input" type="text" id="fullName" name="full_name" required placeholder="Your name">
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="email">Email address</label>
                    <input class="auth-input" type="email" id="email" name="email" required placeholder="your@email.com">
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="password">Password</label>
                    <input class="auth-input auth-input--with-icon" type="password" id="password" name="password" required placeholder="Use at least 8 characters">
                    <button class="auth-icon-btn" type="button" data-toggle-password data-target="password" aria-label="Toggle password visibility">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="confirmPassword">Confirm password</label>
                    <input class="auth-input auth-input--with-icon" type="password" id="confirmPassword" name="confirm_password" required placeholder="Re-enter your password">
                    <button class="auth-icon-btn" type="button" data-toggle-password data-target="confirmPassword" aria-label="Toggle confirm password visibility">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <button type="submit" class="auth-submit" data-submit-label="Creating account">
                    <span class="auth-submit-text">Create account</span>
                </button>
            </form>

            <div class="auth-note">
                <strong>After sign in:</strong> Add address, phone, and vehicle details whenever you are ready. The quick setup only asks for the essentials.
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
