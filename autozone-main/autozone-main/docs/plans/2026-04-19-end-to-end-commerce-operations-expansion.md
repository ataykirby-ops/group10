# End-to-End Commerce And Operations Expansion Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Deliver fully wired public browsing, payment-first order/booking flows with PayMongo webhook truth, customer messaging, and HR attendance/payroll/employee records with strict backend enforcement.

**Architecture:** Start with additive schema migrations and backward-compatible service updates, then expose secure API endpoints, then wire legacy and MVC pages. Keep business rules in services, not views, so refresh/retry/webhook delays remain consistent. Preserve mixed MVC + legacy routing by adding explicit routes and leaving fallback behavior intact.

**Tech Stack:** PHP 8 (custom MVC + legacy modules), MySQL (versioned migrations), PDO/mysqli bridge, session auth + RBAC, fetch-based frontend, PayMongo REST + webhooks.

---

### Task 1: Add Foundation Schema Migrations

**Files:**
- Create: `database/migrations/20260419000100_add_public_payment_hr_attendance_messaging_features.sql`

**Step 1: Write migration for payment domain**
- Add `payment_transactions` with gateway references, status lifecycle, idempotency token, and relation columns for `order_id`/`booking_id`.
- Add `payment_webhook_events` with unique event key and processed markers.

**Step 2: Write migration for booking and order hardening columns**
- Add `requires_online_payment`, `payment_due_at`, `payment_reference`, `payment_url`, `payment_verified_at`, `customer_cancelled_at`, and `customer_cancel_reason` where missing.

**Step 3: Write migration for product media**
- Add `auto_supplies.image_url` fallback column if missing.
- Add `item_images` (item_type, item_id, image_path, is_primary, sort_order).

**Step 4: Write migration for communications**
- Add `conversations` and `conversation_messages` tables with participant constraints and context (`order_id`, `booking_id`, `shop_id`).

**Step 5: Write migration for attendance/payroll/employee details**
- Extend `attendance_records` with check-in/out photo, lat/lng, distance, status, grace, and source columns.
- Add `attendance_settings`, `payroll_periods`, `payroll_entries`, `payroll_entry_deductions`, `payroll_audit_logs`.
- Add employee profile columns to `employees` (contact, emergency, compensation, government IDs, employment metadata).

**Step 6: Run migration**
- Run: `php migrate.php up`
- Expected: migration applied with no SQL errors.

**Step 7: Commit**
- `git add database/migrations/20260419000100_add_public_payment_hr_attendance_messaging_features.sql`
- `git commit -m "feat(db): add payment, messaging, attendance, payroll, and profile schema"`

### Task 2: Add Payment Config And Shared Helpers

**Files:**
- Modify: `config/app.php`
- Modify: `app/Core/helpers.php`

**Step 1: Add payment environment constants**
- Define PayMongo secret/public keys, webhook secret, success/cancel return URLs, and toggles for required online payment.

**Step 2: Add URL and redirect-safe helpers**
- Add helper(s) to sanitize relative redirect targets and build auth URLs with `next`.

**Step 3: Run syntax checks**
- Run: `php -l config/app.php`
- Run: `php -l app/Core/helpers.php`

**Step 4: Commit**
- `git add config/app.php app/Core/helpers.php`
- `git commit -m "feat(config): add payment gateway and redirect-safe helpers"`

### Task 3: Implement PayMongo Integration Service

**Files:**
- Create: `app/Services/PaymentGatewayService.php`
- Create: `app/Services/PaymentService.php`

**Step 1: Implement gateway client**
- Add cURL wrapper with timeout/retry-safe behavior.
- Add method to create checkout source/session and normalize responses.

**Step 2: Implement transaction service**
- Add create/update methods for `payment_transactions`.
- Add idempotent webhook processing using `payment_webhook_events` unique event keys.
- Add reconciliation methods to update order/booking payment and business statuses.

**Step 3: Add accounting hooks**
- On successful payment, create or update invoice/payment/journal records consistently.

**Step 4: Run syntax checks**
- Run: `php -l app/Services/PaymentGatewayService.php`
- Run: `php -l app/Services/PaymentService.php`

**Step 5: Commit**
- `git add app/Services/PaymentGatewayService.php app/Services/PaymentService.php`
- `git commit -m "feat(payment): add PayMongo gateway and transaction orchestration services"`

### Task 4: Add Payment API Controllers And Routes

**Files:**
- Create: `app/Controllers/Api/PaymentController.php`
- Create: `app/Controllers/Api/PaymentWebhookController.php`
- Modify: `routes/web.php`

**Step 1: Add authenticated payment endpoints**
- Endpoint(s): create checkout for order/booking, fetch status, retry checkout link.

**Step 2: Add webhook endpoint**
- Verify signature, persist webhook event, idempotently process, and return 2xx quickly.

**Step 3: Register routes**
- Add canonical and `.php` compatibility routes for payment and webhook endpoints.

**Step 4: Run syntax checks**
- Run: `php -l app/Controllers/Api/PaymentController.php`
- Run: `php -l app/Controllers/Api/PaymentWebhookController.php`
- Run: `php -l routes/web.php`

**Step 5: Commit**
- `git add app/Controllers/Api/PaymentController.php app/Controllers/Api/PaymentWebhookController.php routes/web.php`
- `git commit -m "feat(api): add payment session and webhook endpoints"`

### Task 5: Enforce Payment-First In Checkout And Booking Services

**Files:**
- Modify: `app/Services/CheckoutService.php`
- Modify: `app/Services/BookingService.php`
- Modify: `app/Controllers/Api/CheckoutController.php`
- Modify: `app/Controllers/Api/BookingController.php`

**Step 1: Checkout payment-first behavior**
- Create order in `awaiting_payment`/`for_confirmation` flow when online payment is required.
- Delay irreversible state progression until verified payment.

**Step 2: Booking payment-first behavior**
- Store payment requirement flags and prevent progression to protected states until payment is verified.

**Step 3: Return payment payloads**
- API responses include `requires_payment`, `payment_url`, and `payment_status` fields.

**Step 4: Enforce scheduled-before-approved**
- Update booking transition graph to `pending -> scheduled -> approved -> in_progress -> completed` and compatible cancel/no-show paths.

**Step 5: Run syntax checks**
- Run: `php -l app/Services/CheckoutService.php`
- Run: `php -l app/Services/BookingService.php`
- Run: `php -l app/Controllers/Api/CheckoutController.php`
- Run: `php -l app/Controllers/Api/BookingController.php`

**Step 6: Commit**
- `git add app/Services/CheckoutService.php app/Services/BookingService.php app/Controllers/Api/CheckoutController.php app/Controllers/Api/BookingController.php`
- `git commit -m "feat(flow): enforce payment-first and scheduled-before-approved booking lifecycle"`

### Task 6: Add Customer Order Cancellation Policy Enforcement

**Files:**
- Modify: `app/Services/OrderService.php`
- Modify: `app/Controllers/Api/OrderController.php`
- Modify: `routes/web.php`

**Step 1: Add customer cancel method**
- Restrict cancellable states, require reason, update timestamps/reason columns, and restore inventory exactly once.

**Step 2: Add customer cancel endpoint**
- Validate ownership by `customer_id`, require reason length and sanitization.

**Step 3: Add audit and notification hooks**
- Track cancellation event, reason, and stock restoration details.

**Step 4: Run syntax checks**
- Run: `php -l app/Services/OrderService.php`
- Run: `php -l app/Controllers/Api/OrderController.php`
- Run: `php -l routes/web.php`

**Step 5: Commit**
- `git add app/Services/OrderService.php app/Controllers/Api/OrderController.php routes/web.php`
- `git commit -m "feat(order): add customer cancellation policy with reason and stock recovery"`

### Task 7: Add Public Landing And Browse APIs

**Files:**
- Create: `app/Controllers/LandingController.php`
- Create: `views/public/landing.php`
- Modify: `routes/web.php`
- Modify: `app/Controllers/Api/SearchController.php`

**Step 1: Add landing page route**
- Move `/` to public landing and keep `/index.php` plus auth routes available.

**Step 2: Add public browse behavior**
- Add public search/list mode for products/services/shops without requiring session.
- Keep protected actions unavailable for guests.

**Step 3: Add action gating metadata**
- Include login/register URLs with `next` and action context for post-login continuation.

**Step 4: Run syntax checks**
- Run: `php -l app/Controllers/LandingController.php`
- Run: `php -l views/public/landing.php`
- Run: `php -l app/Controllers/Api/SearchController.php`

**Step 5: Commit**
- `git add app/Controllers/LandingController.php views/public/landing.php routes/web.php app/Controllers/Api/SearchController.php`
- `git commit -m "feat(public): add landing page and public catalog browsing APIs"`

### Task 8: Add Login/Signup Progress Preservation

**Files:**
- Modify: `app/Controllers/AuthController.php`
- Modify: `views/auth/unified_login.php`
- Modify: `legacy_modules/customer_register_simple.php`
- Modify: `legacy_modules/modules/customer_register_submit.php`

**Step 1: Support safe `next` redirect in auth flows**
- Preserve intended destination across login and registration.

**Step 2: Persist guest action context**
- Add hidden fields and query propagation for `next` and optional action state.

**Step 3: Redirect to intended page after success**
- Customer/admin login and customer registration should route back safely.

**Step 4: Run syntax checks**
- Run: `php -l app/Controllers/AuthController.php`
- Run: `php -l views/auth/unified_login.php`
- Run: `php -l legacy_modules/customer_register_simple.php`
- Run: `php -l legacy_modules/modules/customer_register_submit.php`

**Step 5: Commit**
- `git add app/Controllers/AuthController.php views/auth/unified_login.php legacy_modules/customer_register_simple.php legacy_modules/modules/customer_register_submit.php`
- `git commit -m "feat(auth): preserve intended action flow across login and signup"`

### Task 9: Add Item Image Upload Pipeline And Rendering

**Files:**
- Create: `app/Services/ItemImageService.php`
- Modify: `legacy_modules/modules/supplies/supplies.php`
- Modify: `views/supplies/index.php`
- Modify: `legacy_modules/customer_shop_products.php`
- Modify: `app/Controllers/Api/SearchController.php`

**Step 1: Add secure upload service**
- Validate mime, extension, and size.
- Save to deterministic path under `assets/uploads/items`.

**Step 2: Wire admin supply form with preview and upload**
- Add file input and preview in create/update form.

**Step 3: Render image in public/customer/admin lists**
- Use primary image with placeholder fallback.

**Step 4: Run syntax checks**
- Run: `php -l app/Services/ItemImageService.php`
- Run: `php -l legacy_modules/modules/supplies/supplies.php`
- Run: `php -l views/supplies/index.php`
- Run: `php -l legacy_modules/customer_shop_products.php`
- Run: `php -l app/Controllers/Api/SearchController.php`

**Step 5: Commit**
- `git add app/Services/ItemImageService.php legacy_modules/modules/supplies/supplies.php views/supplies/index.php legacy_modules/customer_shop_products.php app/Controllers/Api/SearchController.php`
- `git commit -m "feat(media): add item image upload, validation, and rendering"`

### Task 10: Add Messaging Module (Customer <-> Shop)

**Files:**
- Create: `app/Services/ConversationService.php`
- Create: `app/Controllers/Api/ConversationController.php`
- Modify: `routes/web.php`
- Modify: `legacy_modules/customer_bookings.php`
- Create: `legacy_modules/customer_messages.php`

**Step 1: Implement service ACL and persistence**
- Authorize participants by customer/shop/order/booking relationship.

**Step 2: Add API endpoints**
- List conversations, fetch messages, send message, create-or-open by context.

**Step 3: Add customer UI entry points**
- Add message actions in bookings/orders list and conversation page rendering.

**Step 4: Run syntax checks**
- Run: `php -l app/Services/ConversationService.php`
- Run: `php -l app/Controllers/Api/ConversationController.php`
- Run: `php -l routes/web.php`
- Run: `php -l legacy_modules/customer_bookings.php`
- Run: `php -l legacy_modules/customer_messages.php`

**Step 5: Commit**
- `git add app/Services/ConversationService.php app/Controllers/Api/ConversationController.php routes/web.php legacy_modules/customer_bookings.php legacy_modules/customer_messages.php`
- `git commit -m "feat(messages): add customer-shop conversation APIs and UI"`

### Task 11: Build Attendance Module With Photo + Geofence Rules

**Files:**
- Create: `app/Services/AttendanceService.php`
- Create: `app/Controllers/Api/AttendanceController.php`
- Create: `views/admin/hr_attendance.php`
- Modify: `app/Controllers/HrController.php`
- Modify: `includes/sidebar.php`
- Modify: `routes/web.php`

**Step 1: Implement attendance service validation**
- Enforce duplicate prevention, geofence checks, grace period, and status classification.

**Step 2: Add time-in/time-out APIs**
- Accept photo upload reference and location payload; persist computed validations.

**Step 3: Add HR attendance dashboard**
- Filter by date/employee/status and show evidence/location metrics.

**Step 4: Run syntax checks**
- Run: `php -l app/Services/AttendanceService.php`
- Run: `php -l app/Controllers/Api/AttendanceController.php`
- Run: `php -l app/Controllers/HrController.php`
- Run: `php -l views/admin/hr_attendance.php`
- Run: `php -l includes/sidebar.php`
- Run: `php -l routes/web.php`

**Step 5: Commit**
- `git add app/Services/AttendanceService.php app/Controllers/Api/AttendanceController.php app/Controllers/HrController.php views/admin/hr_attendance.php includes/sidebar.php routes/web.php`
- `git commit -m "feat(attendance): add geofence and photo-validated attendance workflows"`

### Task 12: Build Payroll Module With HR/Finance Separation

**Files:**
- Create: `app/Services/PayrollService.php`
- Create: `app/Controllers/Api/PayrollController.php`
- Create: `views/admin/hr_payroll.php`
- Create: `views/admin/accounting_payroll.php`
- Modify: `app/Controllers/HrController.php`
- Modify: `app/Controllers/AccountingController.php`
- Modify: `includes/sidebar.php`
- Modify: `routes/web.php`

**Step 1: Implement payroll computation and lifecycle**
- Compute gross, deductions, net; support statuses with HR submit and finance approval/release.

**Step 2: Add payroll APIs**
- Create period, upsert entry, submit, approve/reject, release.

**Step 3: Add HR and Accounting payroll views**
- HR manages draft/input; Accounting approves and marks release.

**Step 4: Run syntax checks**
- Run: `php -l app/Services/PayrollService.php`
- Run: `php -l app/Controllers/Api/PayrollController.php`
- Run: `php -l app/Controllers/HrController.php`
- Run: `php -l app/Controllers/AccountingController.php`
- Run: `php -l views/admin/hr_payroll.php`
- Run: `php -l views/admin/accounting_payroll.php`
- Run: `php -l includes/sidebar.php`
- Run: `php -l routes/web.php`

**Step 5: Commit**
- `git add app/Services/PayrollService.php app/Controllers/Api/PayrollController.php app/Controllers/HrController.php app/Controllers/AccountingController.php views/admin/hr_payroll.php views/admin/accounting_payroll.php includes/sidebar.php routes/web.php`
- `git commit -m "feat(payroll): add hr-finance payroll workflow and approvals"`

### Task 13: Expand Employee Information Module

**Files:**
- Modify: `views/admin/hr_employees.php`
- Modify: `legacy_modules/modules/admin_employee_actions.php`
- Create: `app/Controllers/Api/EmployeeProfileController.php`
- Modify: `routes/web.php`

**Step 1: Add profile fields in HR employee UI**
- Include emergency contact, compensation, and government identifiers.

**Step 2: Extend employee create/update handlers**
- Validate and persist new fields safely.

**Step 3: Add employee profile API for future UI reuse**
- Read/update employee extended profile data with HR permissions.

**Step 4: Run syntax checks**
- Run: `php -l views/admin/hr_employees.php`
- Run: `php -l legacy_modules/modules/admin_employee_actions.php`
- Run: `php -l app/Controllers/Api/EmployeeProfileController.php`
- Run: `php -l routes/web.php`

**Step 5: Commit**
- `git add views/admin/hr_employees.php legacy_modules/modules/admin_employee_actions.php app/Controllers/Api/EmployeeProfileController.php routes/web.php`
- `git commit -m "feat(hr): expand employee profile management and APIs"`

### Task 14: Wire Customer UI For Payment, Cancellation, And Messaging

**Files:**
- Modify: `legacy_modules/customer_checkout.php`
- Modify: `legacy_modules/modules/customer_checkout_submit.php`
- Modify: `legacy_modules/customer_order_confirmation.php`
- Modify: `legacy_modules/customer_book_service.php`
- Modify: `legacy_modules/customer_bookings.php`

**Step 1: Enable online payment option**
- Surface PayMongo choice and redirect flow details after checkout/booking.

**Step 2: Add customer order cancellation UI**
- Add cancel button only for allowed statuses, require reason input, and call API.

**Step 3: Add payment status and retry CTA**
- Show awaiting payment state and retry payment button when needed.

**Step 4: Add messaging entry points**
- Add chat links from order and booking cards.

**Step 5: Run syntax checks**
- Run: `php -l legacy_modules/customer_checkout.php`
- Run: `php -l legacy_modules/modules/customer_checkout_submit.php`
- Run: `php -l legacy_modules/customer_order_confirmation.php`
- Run: `php -l legacy_modules/customer_book_service.php`
- Run: `php -l legacy_modules/customer_bookings.php`

**Step 6: Commit**
- `git add legacy_modules/customer_checkout.php legacy_modules/modules/customer_checkout_submit.php legacy_modules/customer_order_confirmation.php legacy_modules/customer_book_service.php legacy_modules/customer_bookings.php`
- `git commit -m "feat(customer): wire payment-first, cancellation policies, and messaging entry points"`

### Task 15: Validation, Smoke Checks, And Documentation

**Files:**
- Modify: `CUSTOMER_FEATURES_GUIDE.md`
- Modify: `MODULE_FLOWCHARTS.md`
- Modify: `docs/IMPLEMENTATION_SUMMARY.md`

**Step 1: Run migration and PHP lint smoke checks**
- Run: `php migrate.php up`
- Run: `Get-ChildItem -Recurse app,legacy_modules,views -Filter *.php | ForEach-Object { php -l $_.FullName }`

**Step 2: Manual flow smoke checks**
- Public browse as guest, then login and continue.
- Checkout with online payment and webhook simulation.
- Booking transition enforcement.
- Customer cancellation reason + stock restore.
- Attendance check-in/out with location/photo.
- Payroll draft-to-release across HR and Accounting roles.

**Step 3: Update docs**
- Document new routes, statuses, payment webhook setup, and required env variables.

**Step 4: Commit**
- `git add CUSTOMER_FEATURES_GUIDE.md MODULE_FLOWCHARTS.md docs/IMPLEMENTATION_SUMMARY.md`
- `git commit -m "docs: update feature guides for payment, messaging, hr attendance, and payroll"`

Plan complete and saved to `docs/plans/2026-04-19-end-to-end-commerce-operations-expansion.md`. Two execution options:

1. Subagent-Driven (this session) - I dispatch fresh subagent per task, review between tasks, fast iteration
2. Parallel Session (separate) - Open new session with executing-plans, batch execution with checkpoints

Which approach?