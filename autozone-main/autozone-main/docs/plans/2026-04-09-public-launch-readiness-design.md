# Public Launch Readiness Design

**Date:** 2026-04-09

## Goal

Prepare the Cavite Auto Supplies and Services application for deployment on a real public server and domain without rewriting the stack.

## Approved Direction

**Staged public-launch hardening**

- Keep the existing PHP MVC plus legacy hybrid architecture.
- Expand the earlier production-readiness fixes into a complete launch program.
- Use release gates with evidence instead of relying on "done" documentation.
- Improve the current codebase in place rather than attempting a risky modernization before launch.

## Why This Direction

The repository is already mid-migration and currently has a large dirty worktree. The application has meaningful business logic in place, but the launch story is incomplete:

- configuration is still development-biased
- environment loading is string-based and untyped
- local docs still assume XAMPP and `localhost`
- health checks are not production-operator friendly
- migrations and backup workflows still assume local defaults
- the test surface is mostly ad hoc scripts instead of a release gate
- public deployment requirements such as server hardening, rollback, and monitoring are not yet captured as first-class deliverables

This makes a staged hardening pass the safest route to a real deployment.

## System Reality

### Application shape

- Front controller: `public/index.php`
- Router: `app/Core/Router.php`
- Shared config: `config/app.php`
- Legacy DB shim: `config/db.php`
- Mixed MVC and `legacy_modules/` execution paths
- Core business flows in service classes such as `BookingService`, `CheckoutService`, `OrderService`, and `CartService`

### Current readiness gaps

- `.env` values are loaded as raw strings in `config/app.php`
- `DB_PORT` exists in `.env.example` but is not used by `app/Core/Database.php` or `migrate.php`
- session and cookie policy are not centralized in one testable bootstrap path
- health reporting is currently authenticated-only and mixes operator concerns with application concerns
- migration and snapshot workflows still assume root-style local access
- release verification is not automated end to end

## Readiness Tracks

### 1. Application hardening

- Type-safe environment loading
- Production-aware bootstrap and session policy
- Security headers and cookie hardening
- Stronger CSRF, rate limiting, and RBAC enforcement
- Data-integrity protections for booking, cart, checkout, and order lifecycle flows

### 2. Verification and release gates

- Add a real PHPUnit harness
- Add preflight validation for environment and dependencies
- Add smoke coverage for public and authenticated HTTP flows
- Add critical browser-flow validation for login, booking, cart, checkout, and admin order handling
- Require clean migration status, build output, and syntax checks before release

### 3. Production operations

- Make deployment target explicit: Apache plus PHP plus MariaDB with `public/` as the document root
- Add backup and restore scripts that do not depend on local defaults
- Separate public heartbeat from operator-only health detail
- Document deployment, rollback, backup, restore, and monitoring procedures

## Architecture Decisions

### Keep the existing stack

Do not replatform before launch. Preserve the current PHP application, legacy compatibility layer, migration runner, and Vite asset build.

### Centralize configuration behavior

Move from ad hoc constant definition to a typed environment-loading path that supports:

- booleans such as `APP_DEBUG`
- integers such as `DB_PORT`, `SESSION_TIMEOUT`, `SMTP_PORT`
- required-value validation for production
- one source of truth shared by MVC, legacy modules, CLI scripts, and migrations

### Make bootstrap testable

Extract session/bootstrap behavior into code paths that can be checked by automated tests and simple smoke probes rather than only by manual browser testing.

### Separate health surfaces

- Public heartbeat: lightweight, non-sensitive, no authentication required
- Operator/admin health: deeper checks, authenticated, includes database and workflow state

### Keep data integrity in the service layer

Continue using service classes as the place for transactional safety, idempotency, and inventory consistency. Add the missing guards there instead of scattering them across controllers.

## Launch Gates

The application is not "public launch ready" until all of the following have evidence:

1. Production configuration is validated from `.env`
2. Database migrations run cleanly on non-local credentials
3. Sessions, cookies, headers, CSRF, and rate limits behave correctly
4. Core customer and admin flows pass automated smoke coverage
5. Backups and restore procedures are documented and rehearsable
6. Deployment instructions and rollback steps exist for a real server
7. Monitoring and health endpoints support post-launch operations

## Constraints

- No rewrite before launch
- Do not break the legacy compatibility path during hardening
- Keep local XAMPP development usable while making public deployment safe
- Avoid assumptions that only hold for `localhost`
- Work around the current dirty worktree instead of reverting existing user changes

## Verification Strategy

Use layered evidence:

- `php -l` syntax checks on touched PHP files
- PHPUnit for config, security, and service-level regression coverage
- migration status and preflight scripts
- asset build verification with `pnpm build`
- HTTP smoke probes for headers, health, and auth boundaries
- browser-flow smoke coverage for the highest-value user journeys

## Deliverables

- Production launch implementation plan
- Updated configuration and bootstrap code
- Automated QA harness
- Deployment and database runbooks
- Backup/restore tooling
- Release checklist and rollback guide
