Test Accounts and Scripts

Purpose:
- Provide a safe, dedicated test admin account and instructions for creating/using it during development.

Test admin (created by script):
- Email: test_admin@example.local
- Password: TestAdmin@123
- Role: admin
- Created by: `scripts/create_test_admin.php`

Scripts:
- `scripts/create_test_admin.php`
  - Usage: `php -f scripts/create_test_admin.php [email] [password] [full_name] [role]`
  - Creates the account only if the email does not already exist.

- `scripts/test_password_reset_flow.php`
  - Usage: `php -f scripts/test_password_reset_flow.php [email] [new_password]`
  - Performs end-to-end password reset steps in the database (useful in CI/local environments).

Security notes:
- These accounts are for development/testing only. Do NOT use these credentials in production.
- Consider restricting access (hosts, environment) or removing these scripts before deploying to production.

SMTP / Email notes:
- PHPMailer was added to `composer.json` and a small SMTP wrapper was added at `includes/smtp.php`.
- Configure SMTP by editing `includes/smtp.php` or provide constants (`SMTP_HOST`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM`, `SMTP_FROM_NAME`, `SMTP_PORT`, `SMTP_SECURE`).

Git commit:
- Recent changes include the test admin script, SMTP helper, password reset SMTP integration, and a CLI test harness.

Contact:
- If you want the test account password changed or for me to remove the test artifacts, tell me and I'll update accordingly.
