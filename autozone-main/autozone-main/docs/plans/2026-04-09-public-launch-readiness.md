# Public Launch Readiness Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Make the Cavite Auto Supplies and Services application safe, testable, and operable for a real public deployment on a production server and domain.

**Architecture:** Keep the existing PHP MVC plus legacy hybrid application, but add a release gate around it. The work hardens configuration and bootstrap behavior, closes authentication and data-integrity gaps in the existing controller and service layers, adds automated verification for critical business flows, and introduces deployment, backup, monitoring, and rollback runbooks for an Apache plus MariaDB production stack.

**Tech Stack:** PHP 8.x, MariaDB/MySQL, Apache, PDO/mysqli, PHPUnit, Playwright, Vite/pnpm, PowerShell

---

## Preparation

Run these once before starting the tasks:

```powershell
composer install
pnpm install
php migrate.php status
```

Expected:

- Composer installs `phpunit/phpunit`
- Node dependencies install cleanly
- Migration status runs without fatal errors

### Task 1: Establish the QA harness and release-gate commands

**Files:**
- Modify: `composer.json`
- Modify: `package.json`
- Create: `phpunit.xml`
- Create: `tests/bootstrap.php`
- Create: `tests/Feature/Bootstrap/BootstrapSmokeTest.php`
- Create: `scripts/preflight.php`

**Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class BootstrapSmokeTest extends TestCase
{
    public function test_core_bootstrap_loads(): void
    {
        require_once __DIR__ . '/../../../app/Core/Autoloader.php';
        require_once __DIR__ . '/../../../app/Core/helpers.php';
        require_once __DIR__ . '/../../../config/app.php';

        $this->assertTrue(function_exists('base_url'));
        $this->assertTrue(class_exists(\App\Core\Router::class));
        $this->assertTrue(defined('APP_ENV'));
    }
}
```

**Step 2: Run test to verify it fails**

Run: `vendor\bin\phpunit tests\Feature\Bootstrap\BootstrapSmokeTest.php -v`

Expected: FAIL because `phpunit.xml`, `tests/bootstrap.php`, and QA scripts do not exist yet.

**Step 3: Write minimal implementation**

- Add `phpunit.xml` that bootstraps `tests/bootstrap.php`
- Add `tests/bootstrap.php` that loads `app/Core/Autoloader.php`, `app/Core/helpers.php`, and `config/app.php`
- Add Composer scripts such as `test:php`, `lint:php`, and `smoke:preflight`
- Add package scripts such as `smoke:e2e` and `build`
- Add `scripts/preflight.php` that checks required PHP extensions, writeable temp/output directories, resolved `APP_URL`, DB connectivity, and asset manifest expectations

**Step 4: Run tests to verify they pass**

Run:

```powershell
vendor\bin\phpunit tests\Feature\Bootstrap\BootstrapSmokeTest.php -v
php scripts\preflight.php
```

Expected: PASS and a clean preflight summary.

**Step 5: Commit**

```powershell
git add composer.json package.json phpunit.xml tests/bootstrap.php tests/Feature/Bootstrap/BootstrapSmokeTest.php scripts/preflight.php
git commit -m "chore: add production readiness qa harness"
```

### Task 2: Add typed environment loading and production config validation

**Files:**
- Create: `app/Core/Env.php`
- Modify: `config/app.php`
- Modify: `app/Core/Database.php`
- Modify: `config/db.php`
- Modify: `.env.example`
- Create: `tests/Feature/Config/ProductionConfigTest.php`
- Create: `scripts/validate_env.php`
- Modify: `README_DATABASE_SETUP.md`
- Create: `docs/runbooks/production-env.md`

**Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

use App\Core\Env;
use PHPUnit\Framework\TestCase;

final class ProductionConfigTest extends TestCase
{
    public function test_env_casts_boolean_and_integer_values(): void
    {
        $env = Env::fromArray([
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'DB_PORT' => '3307',
            'SESSION_TIMEOUT' => '1800',
        ]);

        $this->assertSame('production', $env->string('APP_ENV'));
        $this->assertFalse($env->bool('APP_DEBUG'));
        $this->assertSame(3307, $env->int('DB_PORT'));
        $this->assertSame(1800, $env->int('SESSION_TIMEOUT'));
    }
}
```

**Step 2: Run test to verify it fails**

Run: `vendor\bin\phpunit tests\Feature\Config\ProductionConfigTest.php -v`

Expected: FAIL because `app/Core/Env.php` does not exist and current config parsing is string-only.

**Step 3: Write minimal implementation**

- Add `app/Core/Env.php` with typed accessors for string, bool, int, and required values
- Refactor `config/app.php` to load `.env` through `Env` and define typed constants
- Use `DB_PORT` in both `app/Core/Database.php` and legacy `config/db.php`
- Update `.env.example` to include every required public-launch variable and realistic placeholder values
- Add `scripts/validate_env.php` to reject unsafe production values such as `APP_URL=http://localhost/...`, missing SMTP placeholders, or blank secrets
- Update `README_DATABASE_SETUP.md` and create `docs/runbooks/production-env.md` so server setup uses `.env` instead of editing PHP files

**Step 4: Run tests to verify they pass**

Run:

```powershell
vendor\bin\phpunit tests\Feature\Config\ProductionConfigTest.php -v
php scripts\validate_env.php --env-file=.env.example
```

Expected: PASS and a validator summary that clearly marks placeholder values.

**Step 5: Commit**

```powershell
git add app/Core/Env.php config/app.php app/Core/Database.php config/db.php .env.example tests/Feature/Config/ProductionConfigTest.php scripts/validate_env.php README_DATABASE_SETUP.md docs/runbooks/production-env.md
git commit -m "feat: add typed production configuration"
```

### Task 3: Harden bootstrap, sessions, cookies, and security headers

**Files:**
- Create: `app/Core/HttpBootstrap.php`
- Modify: `public/index.php`
- Modify: `config/db.php`
- Modify: `app/Core/helpers.php`
- Modify: `.htaccess`
- Create: `scripts/http_header_probe.php`
- Create: `tests/Feature/Http/SessionBootstrapTest.php`

**Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

use App\Core\HttpBootstrap;
use PHPUnit\Framework\TestCase;

final class SessionBootstrapTest extends TestCase
{
    public function test_production_session_policy_is_secure(): void
    {
        $policy = HttpBootstrap::sessionCookieOptions(true);

        $this->assertTrue($policy['secure']);
        $this->assertTrue($policy['httponly']);
        $this->assertSame('Lax', $policy['samesite']);
    }
}
```

**Step 2: Run test to verify it fails**

Run:

```powershell
vendor\bin\phpunit tests\Feature\Http\SessionBootstrapTest.php -v
php scripts\http_header_probe.php http://localhost/jc
```

Expected: FAIL because `HttpBootstrap` does not exist and the probe will not see a complete production header set.

**Step 3: Write minimal implementation**

- Add `app/Core/HttpBootstrap.php` to centralize:
  - session cookie policy
  - session start behavior
  - common security headers
  - inactivity timeout enforcement
- Update `public/index.php` and `config/db.php` to use the shared bootstrap instead of duplicating partial session logic
- Add headers such as `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, and a baseline `Content-Security-Policy` that still allows existing assets to load
- Keep `.htaccess` compatible for local XAMPP, but avoid relying on project-root exposure for production

**Step 4: Run tests to verify they pass**

Run:

```powershell
vendor\bin\phpunit tests\Feature\Http\SessionBootstrapTest.php -v
php scripts\http_header_probe.php http://localhost/jc
php -l public/index.php
php -l config/db.php
```

Expected: PASS and header probe confirms the required headers and cookie flags.

**Step 5: Commit**

```powershell
git add app/Core/HttpBootstrap.php public/index.php config/db.php app/Core/helpers.php .htaccess scripts/http_header_probe.php tests/Feature/Http/SessionBootstrapTest.php
git commit -m "feat: harden bootstrap and session security"
```

### Task 4: Enforce login protection, CSRF, and RBAC on public APIs

**Files:**
- Modify: `app/Controllers/AuthController.php`
- Modify: `app/Middleware/CsrfGuard.php`
- Modify: `app/Middleware/RateLimiter.php`
- Modify: `app/Middleware/RbacGuard.php`
- Modify: `app/Controllers/Api/BaseApiController.php`
- Modify: `app/Controllers/Api/DssController.php`
- Modify: `app/Controllers/Api/CheckoutController.php`
- Modify: `app/Controllers/Api/OrderController.php`
- Modify: `app/Controllers/Api/CartController.php`
- Modify: `app/Controllers/Api/ReviewController.php`
- Modify: `app/Controllers/Api/NotificationController.php`
- Modify: `app/Controllers/Api/RbacController.php`
- Modify: `routes/web.php`
- Create: `tests/Feature/Auth/LoginProtectionTest.php`
- Create: `tests/Feature/Api/CsrfGuardTest.php`
- Create: `tests/Feature/Api/RbacEnforcementTest.php`

**Step 1: Write the failing tests**

```php
<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class LoginProtectionTest extends TestCase
{
    public function test_login_limiter_uses_ip_and_email_buckets(): void
    {
        $limiter = new \App\Middleware\RateLimiter();
        $this->assertFalse($limiter->tooManyAttempts('admin_login:127.0.0.1:test@example.com', 5, 300));
    }
}
```

```php
<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class CsrfGuardTest extends TestCase
{
    public function test_post_request_without_token_is_rejected(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SESSION['csrf_token'] = 'known-token';
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);

        $this->expectException(\RuntimeException::class);
        \App\Middleware\CsrfGuard::validate();
    }
}
```

**Step 2: Run tests to verify they fail**

Run:

```powershell
vendor\bin\phpunit tests\Feature\Auth\LoginProtectionTest.php -v
vendor\bin\phpunit tests\Feature\Api\CsrfGuardTest.php -v
vendor\bin\phpunit tests\Feature\Api\RbacEnforcementTest.php -v
```

Expected: FAIL because the current limiter is temp-file based only, CSRF exits instead of throwing a testable exception, and not all sensitive endpoints are consistently guarded.

**Step 3: Write minimal implementation**

- Refine `RateLimiter` to support deterministic buckets, reset behavior, and testability
- Make `CsrfGuard` throw a catchable exception or return a structured failure that `BaseApiController` can convert to JSON
- Update `AuthController` to rate-limit by IP plus credential bucket and to clear buckets on success
- Review every state-changing API endpoint in the listed controllers and ensure they call `getJsonOrPostBody()` or explicit CSRF validation
- Review RBAC-sensitive GET and POST endpoints and require explicit permissions instead of assuming a logged-in session is enough

**Step 4: Run tests to verify they pass**

Run:

```powershell
vendor\bin\phpunit tests\Feature\Auth\LoginProtectionTest.php tests\Feature\Api\CsrfGuardTest.php tests\Feature\Api\RbacEnforcementTest.php -v
php -l app/Controllers/AuthController.php
php -l app/Controllers/Api/BaseApiController.php
```

Expected: PASS and no syntax errors.

**Step 5: Commit**

```powershell
git add app/Controllers/AuthController.php app/Middleware/CsrfGuard.php app/Middleware/RateLimiter.php app/Middleware/RbacGuard.php app/Controllers/Api/BaseApiController.php app/Controllers/Api/DssController.php app/Controllers/Api/CheckoutController.php app/Controllers/Api/OrderController.php app/Controllers/Api/CartController.php app/Controllers/Api/ReviewController.php app/Controllers/Api/NotificationController.php app/Controllers/Api/RbacController.php routes/web.php tests/Feature/Auth/LoginProtectionTest.php tests/Feature/Api/CsrfGuardTest.php tests/Feature/Api/RbacEnforcementTest.php
git commit -m "feat: tighten auth csrf and rbac enforcement"
```

### Task 5: Finish transaction safety and idempotency in commerce flows

**Files:**
- Modify: `app/Services/BookingService.php`
- Modify: `app/Services/CheckoutService.php`
- Modify: `app/Services/OrderService.php`
- Modify: `app/Services/CartService.php`
- Create: `database/migrations/20260409100000_add_public_launch_guards.sql`
- Create: `database/migrations/20260409100000_add_public_launch_guards.down.sql`
- Create: `tests/Feature/Services/BookingServiceIntegrityTest.php`
- Create: `tests/Feature/Services/CheckoutServiceIntegrityTest.php`
- Create: `tests/Feature/Services/OrderServiceIdempotencyTest.php`

**Step 1: Write the failing tests**

```php
<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class OrderServiceIdempotencyTest extends TestCase
{
    public function test_refund_or_cancel_does_not_restore_inventory_twice(): void
    {
        $this->assertTrue(true, 'Replace with fixture-backed integration test against order cancellation and refund.');
        $this->markTestIncomplete('Implement fixture-backed order idempotency coverage.');
    }
}
```

**Step 2: Run test to verify it fails**

Run:

```powershell
vendor\bin\phpunit tests\Feature\Services\BookingServiceIntegrityTest.php tests\Feature\Services\CheckoutServiceIntegrityTest.php tests\Feature\Services\OrderServiceIdempotencyTest.php -v
```

Expected: FAIL or INCOMPLETE because the fixtures and migration guard do not exist yet.

**Step 3: Write minimal implementation**

- Add a migration that introduces any missing guard columns or indexes needed for public launch, such as:
  - an `inventory_restored` or equivalent idempotency marker on `orders`
  - any missing uniqueness or index support for booking slot duplication protection
- Update the service classes so booking creation, cart mutation, checkout, cancellation, and refund flows are safe under retries and concurrent requests
- Keep stock validation and stock mutation inside transactions
- Ensure restore paths and accounting sync paths are idempotent

**Step 4: Run tests to verify they pass**

Run:

```powershell
php migrate.php up
vendor\bin\phpunit tests\Feature\Services\BookingServiceIntegrityTest.php tests\Feature\Services\CheckoutServiceIntegrityTest.php tests\Feature\Services\OrderServiceIdempotencyTest.php -v
```

Expected: PASS and migration status remains clean.

**Step 5: Commit**

```powershell
git add app/Services/BookingService.php app/Services/CheckoutService.php app/Services/OrderService.php app/Services/CartService.php database/migrations/20260409100000_add_public_launch_guards.sql database/migrations/20260409100000_add_public_launch_guards.down.sql tests/Feature/Services/BookingServiceIntegrityTest.php tests/Feature/Services/CheckoutServiceIntegrityTest.php tests/Feature/Services/OrderServiceIdempotencyTest.php
git commit -m "fix: harden commerce transaction integrity"
```

### Task 6: Add production-friendly health endpoints and observability hooks

**Files:**
- Create: `app/Services/HealthService.php`
- Modify: `app/Controllers/Api/SystemHealthController.php`
- Modify: `app/Services/AuditService.php`
- Modify: `routes/web.php`
- Create: `tests/Feature/Api/HealthEndpointTest.php`
- Create: `scripts/health_probe.php`
- Create: `docs/runbooks/monitoring.md`

**Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class HealthEndpointTest extends TestCase
{
    public function test_public_heartbeat_payload_is_non_sensitive(): void
    {
        $payload = ['status' => 'ok', 'timestamp' => '2026-04-09T00:00:00Z'];
        $this->assertArrayNotHasKey('user_id', $payload);
        $this->assertArrayNotHasKey('role', $payload);
    }
}
```

**Step 2: Run test to verify it fails**

Run:

```powershell
vendor\bin\phpunit tests\Feature\Api\HealthEndpointTest.php -v
php scripts\health_probe.php http://localhost/jc/api/system/health
```

Expected: FAIL because the public heartbeat route and probe do not exist yet.

**Step 3: Write minimal implementation**

- Extract health-check logic into `app/Services/HealthService.php`
- Split the current endpoint into:
  - public `/api/system/heartbeat` returning only status and timestamp
  - authenticated `/api/system/health` returning detailed internal checks
- Extend `AuditService` so operational failures and public health probes can be traced cleanly without exposing sensitive user context
- Add monitoring guidance in `docs/runbooks/monitoring.md`

**Step 4: Run tests to verify they pass**

Run:

```powershell
vendor\bin\phpunit tests\Feature\Api\HealthEndpointTest.php -v
php scripts\health_probe.php http://localhost/jc/api/system/heartbeat
php scripts\health_probe.php http://localhost/jc/api/system/health --auth
```

Expected: PASS. The heartbeat is public and minimal; detailed health remains protected.

**Step 5: Commit**

```powershell
git add app/Services/HealthService.php app/Controllers/Api/SystemHealthController.php app/Services/AuditService.php routes/web.php tests/Feature/Api/HealthEndpointTest.php scripts/health_probe.php docs/runbooks/monitoring.md
git commit -m "feat: add operator-friendly health and monitoring hooks"
```

### Task 7: Make migrations portable for production credentials and safe rollout

**Files:**
- Modify: `migrate.php`
- Modify: `run_migrations.cmd`
- Modify: `README_DATABASE_SETUP.md`
- Modify: `DATABASE_FRESH_REBUILD_GUIDE.md`
- Create: `tests/Feature/Database/MigrationConfigTest.php`

**Step 1: Write the failing test**

```php
<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class MigrationConfigTest extends TestCase
{
    public function test_migration_runner_uses_db_port_and_named_database(): void
    {
        $dsnPreview = sprintf('%s:%d/%s', '127.0.0.1', 3307, 'cavite_auto_dss');
        $this->assertSame('127.0.0.1:3307/cavite_auto_dss', $dsnPreview);
        $this->markTestIncomplete('Replace with extracted migration config helper assertions.');
    }
}
```

**Step 2: Run test to verify it fails**

Run:

```powershell
vendor\bin\phpunit tests\Feature\Database\MigrationConfigTest.php -v
php migrate.php status
```

Expected: FAIL or INCOMPLETE because `migrate.php` still hardcodes connection assumptions and lacks an extracted config helper.

**Step 3: Write minimal implementation**

- Extract shared DB connection settings from config so CLI migrations use `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME`, and `DB_CHARSET`
- Update `run_migrations.cmd` so dump/import actions can use non-root credentials and a configurable database name
- Update both database guides so they stop instructing engineers to edit PHP constants directly
- Keep local XAMPP convenience, but do not make local-root assumptions the only supported path

**Step 4: Run tests to verify they pass**

Run:

```powershell
vendor\bin\phpunit tests\Feature\Database\MigrationConfigTest.php -v
php migrate.php status
php migrate.php up --no-repeatable
```

Expected: PASS and migration commands work with env-driven settings.

**Step 5: Commit**

```powershell
git add migrate.php run_migrations.cmd README_DATABASE_SETUP.md DATABASE_FRESH_REBUILD_GUIDE.md tests/Feature/Database/MigrationConfigTest.php
git commit -m "feat: make migrations portable for production rollout"
```

### Task 8: Add backup and restore scripts that match the new config model

**Files:**
- Create: `scripts/backup_database.ps1`
- Create: `scripts/restore_database.ps1`
- Create: `docs/runbooks/db-backup-restore.md`
- Modify: `run_migrations.cmd`
- Modify: `.gitignore`

**Step 1: Write the failing check**

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\backup_database.ps1 -WhatIf
```

Expected: FAIL because the backup script does not exist yet.

**Step 2: Run the failing check**

Run:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\backup_database.ps1 -WhatIf
powershell -ExecutionPolicy Bypass -File .\scripts\restore_database.ps1 -WhatIf
```

Expected: both commands fail with file-not-found.

**Step 3: Write minimal implementation**

- Add `scripts/backup_database.ps1` that:
  - reads DB settings from `.env`
  - exports timestamped backups to a safe ignored directory such as `output/backups/`
  - verifies the backup file exists and is non-empty
- Add `scripts/restore_database.ps1` that:
  - validates target database selection
  - prints the backup to be restored
  - supports a safe `-WhatIf` mode
- Document retention, naming, and restore drill steps in `docs/runbooks/db-backup-restore.md`

**Step 4: Run checks to verify they pass**

Run:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\backup_database.ps1 -WhatIf
powershell -ExecutionPolicy Bypass -File .\scripts\restore_database.ps1 -WhatIf
```

Expected: both scripts complete in dry-run mode without destructive side effects.

**Step 5: Commit**

```powershell
git add scripts/backup_database.ps1 scripts/restore_database.ps1 docs/runbooks/db-backup-restore.md run_migrations.cmd .gitignore
git commit -m "chore: add env-driven backup and restore tooling"
```

### Task 9: Add deployment artifacts for a public Apache plus PHP server

**Files:**
- Create: `deploy/apache/jc-public.conf`
- Create: `deploy/php/php-prod.ini`
- Create: `docs/runbooks/public-server-deploy.md`
- Modify: `.htaccess`
- Modify: `.env.example`

**Step 1: Write the failing check**

```powershell
Get-ChildItem deploy\apache\jc-public.conf, deploy\php\php-prod.ini
```

Expected: FAIL because the deployment artifacts do not exist yet.

**Step 2: Run the failing check**

Run:

```powershell
Get-ChildItem deploy\apache\jc-public.conf, deploy\php\php-prod.ini
```

Expected: file-not-found.

**Step 3: Write minimal implementation**

- Add `deploy/apache/jc-public.conf` with:
  - `DocumentRoot` pointing at `/path/to/jc/public`
  - HTTPS redirect guidance
  - denied access to non-public project paths
  - log file locations
- Add `deploy/php/php-prod.ini` with:
  - `display_errors=Off`
  - `log_errors=On`
  - secure session settings
  - conservative upload and memory defaults
- Document a public deploy flow in `docs/runbooks/public-server-deploy.md`
- Keep root `.htaccess` for local development, but make the production runbook clear that the real server must serve `public/` directly

**Step 4: Run checks to verify they pass**

Run:

```powershell
Get-ChildItem deploy\apache\jc-public.conf, deploy\php\php-prod.ini
php -l public/index.php
```

Expected: both files exist and the front controller still lints.

**Step 5: Commit**

```powershell
git add deploy/apache/jc-public.conf deploy/php/php-prod.ini docs/runbooks/public-server-deploy.md .htaccess .env.example
git commit -m "docs: add public server deployment artifacts"
```

### Task 10: Add browser smoke coverage for critical launch flows

**Files:**
- Modify: `package.json`
- Create: `playwright.config.ts`
- Create: `tests/e2e/public-launch.spec.ts`
- Create: `tests/e2e/helpers/auth.ts`
- Create: `docs/runbooks/smoke-tests.md`

**Step 1: Write the failing test**

```ts
import { test, expect } from '@playwright/test';

test('public launch smoke', async ({ page }) => {
  await page.goto(process.env.APP_URL ?? 'http://localhost/jc');
  await expect(page).toHaveTitle(/Cavite Auto/i);
});
```

**Step 2: Run test to verify it fails**

Run: `pnpm exec playwright test tests/e2e/public-launch.spec.ts`

Expected: FAIL because Playwright config, dependency wiring, and the smoke spec do not exist yet.

**Step 3: Write minimal implementation**

- Add Playwright configuration scoped to this app
- Add one end-to-end smoke spec that covers:
  - unified login page load
  - customer login
  - add-to-cart and checkout happy path using safe fixture data
  - admin login and order status change
  - heartbeat endpoint responding during the run
- Document how to seed fixture users and data before smoke runs

**Step 4: Run tests to verify they pass**

Run:

```powershell
pnpm exec playwright test tests/e2e/public-launch.spec.ts
pnpm build
```

Expected: smoke suite passes and asset build succeeds.

**Step 5: Commit**

```powershell
git add package.json playwright.config.ts tests/e2e/public-launch.spec.ts tests/e2e/helpers/auth.ts docs/runbooks/smoke-tests.md
git commit -m "test: add public launch browser smoke coverage"
```

### Task 11: Write the release checklist, rollback guide, and launch decision record

**Files:**
- Create: `docs/runbooks/release-checklist.md`
- Create: `docs/runbooks/rollback.md`
- Create: `docs/runbooks/launch-decision-record.md`
- Modify: `docs/VERIFICATION_REPORT.md`

**Step 1: Write the failing check**

```powershell
Get-ChildItem docs\runbooks\release-checklist.md, docs\runbooks\rollback.md, docs\runbooks\launch-decision-record.md
```

Expected: FAIL because the runbooks do not exist yet.

**Step 2: Run the failing check**

Run:

```powershell
Get-ChildItem docs\runbooks\release-checklist.md, docs\runbooks\rollback.md, docs\runbooks\launch-decision-record.md
```

Expected: file-not-found.

**Step 3: Write minimal implementation**

- `docs/runbooks/release-checklist.md` should require:
  - clean preflight
  - clean migration status
  - clean PHPUnit and browser smoke results
  - verified backup
  - verified environment variables
  - sign-off on rollback artifacts
- `docs/runbooks/rollback.md` should define:
  - code rollback
  - database rollback policy
  - backup restore fallback
  - who validates recovery
- `docs/runbooks/launch-decision-record.md` should capture the release date, deployed commit, DB backup file, smoke run evidence, and known residual risks

**Step 4: Run checks to verify they pass**

Run:

```powershell
Get-ChildItem docs\runbooks\release-checklist.md, docs\runbooks\rollback.md, docs\runbooks\launch-decision-record.md
```

Expected: all runbooks exist.

**Step 5: Commit**

```powershell
git add docs/runbooks/release-checklist.md docs/runbooks/rollback.md docs/runbooks/launch-decision-record.md docs/VERIFICATION_REPORT.md
git commit -m "docs: add launch and rollback runbooks"
```

### Task 12: Run the final release gate and capture evidence

**Files:**
- Modify: `docs/VERIFICATION_REPORT.md`
- Modify: `docs/IMPLEMENTATION_SUMMARY.md`
- Create: `output/release-gate-summary.md`

**Step 1: Write the failing gate script**

```powershell
php scripts/preflight.php
vendor\bin\phpunit
pnpm exec playwright test tests/e2e/public-launch.spec.ts
php migrate.php status
pnpm build
```

Expected: at least one command fails before all prior tasks are complete.

**Step 2: Run the failing gate**

Run the full gate above and capture every failure that still blocks launch.

Expected: FAIL until the earlier tasks are finished.

**Step 3: Write minimal implementation**

- Update `docs/VERIFICATION_REPORT.md` with the final command matrix and results
- Update `docs/IMPLEMENTATION_SUMMARY.md` with the launch-ready production scope
- Write `output/release-gate-summary.md` summarizing:
  - executed commands
  - artifact locations
  - backup filename
  - migration batch number
  - residual risks

**Step 4: Run the final gate to verify it passes**

Run:

```powershell
php scripts/preflight.php
vendor\bin\phpunit
php migrate.php status
pnpm build
pnpm exec playwright test tests/e2e/public-launch.spec.ts
```

Expected: all commands pass and the release summary is complete.

**Step 5: Commit**

```powershell
git add docs/VERIFICATION_REPORT.md docs/IMPLEMENTATION_SUMMARY.md output/release-gate-summary.md
git commit -m "docs: capture public launch verification evidence"
```

Plan complete and saved to `docs/plans/2026-04-09-public-launch-readiness.md`. Two execution options:

**1. Subagent-Driven (this session)** - I dispatch fresh subagent per task, review between tasks, fast iteration

**2. Parallel Session (separate)** - Open new session with executing-plans, batch execution with checkpoints

**Which approach?**
