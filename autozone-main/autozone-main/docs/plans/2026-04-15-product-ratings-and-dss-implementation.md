# Product Ratings System and Product DSS Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add a product ratings and review system with reporting and moderation, then use those ratings and reviews to power a practical product Decision Support System (DSS) across customer and admin flows.

**Architecture:** Extend the existing `reviews` pipeline instead of creating a parallel system. Keep customer review submission in the existing API style, auto-publish reviews by default, add report and moderation layers, and feed a lightweight product scoring model into existing dashboard and recommendation services.

**Tech Stack:** PHP MVC controllers/services, MySQL migrations, existing RBAC service and middleware, existing notifications polling endpoints, legacy customer marketplace pages, existing DSS service layer.

---

## 1. Objectives and Requirements Coverage

This plan explicitly implements all requested behavior:

- Customers can rate products with 1 to 5 stars.
- Customers can write text reviews.
- Ratings and reviews appear in listing, marketplace, and product detail views.
- Reviews auto-publish (no admin pre-approval).
- Users can report abusive/fake/irrelevant reviews.
- Reports are sent to admin moderation.
- Admin can validate reports and remove reviews.
- Product cards show average rating and total review count.
- Duplicate reviews are blocked per customer and purchased product context.
- DSS identifies top, recommended, trusted, and low-performing products.
- DSS includes ranking logic and low-rating alerts.
- Optional sentiment grouping is included (positive, neutral, negative).
- Insights appear in existing dashboard and DSS pages.
- RBAC can-view/can-manage/can-approve is respected.
- Disallowed actions are replaced by clear info/warning messages.
- Cross-module data consistency and polling-based updates are included.

---

## 2. Recommended Database Structure

### 2.1 Extend existing `reviews` table (do not create duplicate review system)

Add these columns with one versioned migration:

- `review_scope` ENUM('shop','service','product') NOT NULL DEFAULT 'product'
- `supply_id` INT NULL
- `order_item_id` INT NULL
- `sentiment_label` ENUM('positive','neutral','negative') NULL
- `report_count` INT NOT NULL DEFAULT 0
- `deleted_at` DATETIME NULL
- `deleted_by` INT NULL
- `moderation_note` TEXT NULL

Recommended indexes:

- `idx_reviews_supply_status_created` (`supply_id`, `status`, `created_at`)
- `idx_reviews_customer_scope` (`customer_id`, `review_scope`)
- `idx_reviews_order_item` (`order_item_id`)
- `idx_reviews_order_supply` (`order_id`, `supply_id`)

Recommended uniqueness rule to block duplicates:

- `UNIQUE KEY uq_reviews_customer_order_item (customer_id, order_item_id)`

Notes:

- Keep existing `status` enum for compatibility (`pending`, `approved`, `rejected`).
- Product reviews are auto-published by setting `status='approved'` at creation.

### 2.2 New `review_reports` table

Create a dedicated reporting/moderation table:

- `id` BIGINT UNSIGNED PK AUTO_INCREMENT
- `review_id` INT NOT NULL
- `reporter_type` ENUM('customer','staff') NOT NULL DEFAULT 'customer'
- `reporter_id` INT NOT NULL
- `reason` ENUM('inappropriate','abusive','fake','irrelevant','spam','other') NOT NULL
- `details` TEXT NULL
- `status` ENUM('open','under_review','valid','invalid','dismissed') NOT NULL DEFAULT 'open'
- `resolved_by` INT NULL
- `resolved_at` DATETIME NULL
- `resolution_note` TEXT NULL
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

Constraints and indexes:

- `UNIQUE KEY uq_review_reports_reporter (review_id, reporter_type, reporter_id)`
- `KEY idx_review_reports_status_created (status, created_at)`
- `KEY idx_review_reports_review (review_id)`
- FK `review_id` -> `reviews.id`
- FK `resolved_by` -> `users.id`

### 2.3 Add denormalized product rating summary to `auto_supplies`

Add columns to speed listing pages and DSS:

- `avg_rating` DECIMAL(3,2) NOT NULL DEFAULT 0.00
- `total_reviews` INT NOT NULL DEFAULT 0
- `dss_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00
- `dss_band` VARCHAR(20) NOT NULL DEFAULT 'neutral'
- `low_rating_flag` TINYINT(1) NOT NULL DEFAULT 0

Index:

- `idx_auto_supplies_dss` (`dss_score`, `low_rating_flag`, `status`)

### 2.4 Optional analytics table (recommended for maintainability)

Create `product_dss_metrics`:

- one row per product with detailed components (`weighted_rating`, `volume_score`, `sentiment_score`, `trend_score`, `final_score`, `computed_at`)

This allows recalculation transparency without bloating `auto_supplies`.

---

## 3. Data Relationships

- `customers (1) -> (N) reviews`
- `auto_supplies (1) -> (N) reviews` for product scope
- `orders (1) -> (N) order_items`
- `order_items (1) -> (0..1) reviews` via unique customer + order_item
- `reviews (1) -> (N) review_reports`
- `users (1) -> (N) moderation actions`

Business linkage:

- review creation is only allowed when the customer bought the item and order status is completed.

---

## 4. Backend Logic and Process Flow

### 4.1 Review creation flow (auto publish)

1. Customer submits `rating`, `review_text`, `supply_id`, `order_id`, `order_item_id`.
2. API validates authentication and payload.
3. API verifies order ownership and completed status.
4. API verifies `order_item_id` belongs to given `order_id` and `supply_id`.
5. API blocks duplicate via unique key and friendly error handling.
6. API stores review with `status='approved'` and `review_scope='product'`.
7. API computes `sentiment_label` based on rating.
8. API triggers aggregate refresh for the product.
9. API returns success and updated summary values.

### 4.2 Review list/read flow

1. Listing endpoints include rating summary and recent approved reviews.
2. Product detail endpoint includes:
	- average rating
	- total reviews
	- rating distribution (1..5)
	- paginated approved reviews

### 4.3 Report review flow

1. User clicks report on a review.
2. API validates reason and blocks duplicate reporter entries.
3. API inserts into `review_reports` with `status='open'`.
4. API increments `reviews.report_count`.
5. API sends admin notification event `review.reported`.

### 4.4 Admin moderation flow

1. Admin opens report queue.
2. Admin reviews report details and review content.
3. Admin action choices:
	- Keep review: mark report `invalid` or `dismissed`.
	- Remove review: mark report `valid`, set review to removed state.
4. On removal, product aggregates and DSS score are recomputed.
5. Audit log is created for traceability.

### 4.5 Aggregate and DSS sync flow

Trigger product recomputation on:

- review create
- review update/delete/remove
- moderation decision that affects visibility

Add nightly reconciliation script to recompute all product summaries and scores.

---

## 5. API and Route Plan

Update `routes/web.php` with new endpoints and `.php` aliases for compatibility:

- `GET /api/reviews/list` (extend for product scope)
- `POST /api/reviews/create` (extend validation and auto-publish)
- `POST /api/reviews/report` (new)
- `GET /api/reviews/reports/list` (new, admin)
- `POST /api/reviews/reports/resolve` (new, admin)
- `POST /api/reviews/moderate/remove` (optional separate admin endpoint)

Controller approach:

- Extend `App\Controllers\Api\ReviewController` for product review create/list.
- Create `App\Controllers\Api\ReviewReportController` for report + moderation queue.

Service approach:

- New `App\Services\ProductReviewService` for eligibility checks, aggregate refresh, sentiment tagging.
- New `App\Services\ReviewModerationService` for report resolution and side effects.

---

## 6. Frontend Behavior and UI Placement

### 6.1 Customer marketplace/listing/product pages

Primary files:

- `legacy_modules/customer_shop_products.php`
- `views/supplies/search_list.php` (if used for customer product browsing)
- product detail view (create if not present)

UI behavior:

- Product card shows stars, average, and review count.
- Product detail shows:
  - review summary panel
  - rating histogram
  - recent reviews list
  - "Write a review" button (enabled only when eligible)

### 6.2 Order-linked review entry points

Primary files:

- `legacy_modules/customer_order_confirmation.php`
- customer orders/my orders pages

UI behavior:

- For completed order items, show "Rate this item" action.
- For non-completed orders, show info text:
  - "You can rate this item after delivery is completed."

### 6.3 Review report UI

On each review item:

- "Report review" action opens a small reason selector + optional details.
- Success message:
  - "Your report was sent. We will review it soon."

### 6.4 Admin moderation page

Create admin moderation screen:

- route example: `/admin/reviews/moderation`
- list open reports with filters (status, reason, date)
- quick actions: Keep review, Remove review
- show moderation note field for decision rationale

---

## 7. Review Reporting and Admin Moderation Workflow

1. Customer reports review.
2. Report appears in moderation queue with `open` status.
3. Admin checks context and decides validity.
4. If valid:
	- review removed from public display
	- report marked `valid`
	- aggregates and DSS recomputed
5. If invalid:
	- review remains published
	- report marked `invalid`
6. Notifications and audit entries are recorded.

---

## 8. DSS Logic and Scoring Approach

### 8.1 Base metrics per product

- `R`: product mean rating
- `V`: review count
- `S`: sentiment score
- `T`: trend score
- `C`: global average rating
- `m`: minimum confidence threshold (example: 10)

Bayesian weighted rating:

`WR = (V / (V + m)) * R + (m / (V + m)) * C`

### 8.2 Practical final score

Scale all components to 0..100 and compute:

`FinalScore = 0.60 * WR100 + 0.20 * Sentiment + 0.15 * Volume + 0.05 * Trend`

Where:

- `WR100 = WR * 20`
- `Sentiment = ((positive - negative) / max(total,1) + 1) * 50`
- `Volume = min(100, V * 5)`
- `Trend` compares last 30 days vs previous 30 days

### 8.3 Product labels

- `Top Rated`: `FinalScore >= 85` and `V >= 10`
- `Recommended`: `FinalScore >= 75` and `V >= 5`
- `Trusted`: `R >= 4.2` and low valid-report ratio
- `Low Performing`: `FinalScore < 60`

### 8.4 Low-rating warnings

Raise warning when both are true:

- 30-day avg rating < 3.0
- at least 5 recent reviews

Set `low_rating_flag=1` and emit admin notification.

---

## 9. Dashboard and Management Integration

### 9.1 Admin dashboard widgets

Update `views/admin/dashboard.php` to include:

- "Reported Reviews Pending" count
- "Low Rated Products" list
- "Top Rated Products" list
- quick links to moderation page and product DSS page

### 9.2 DSS page enhancements

Update `legacy_modules/modules/dss/dss.php` with product review intelligence:

- ranking table by `dss_score`
- low performing alert table
- trusted product table
- simple trend indicator

### 9.3 Customer recommendation improvements

Update `config/recommendations.php` to blend:

- purchase history
- product popularity
- `dss_score`
- `avg_rating`

---

## 10. Permission Handling and Access Control

### 10.1 Add review permissions to RBAC

Create versioned migration to seed:

- module: `reviews`
- permission keys:
  - `reviews.nav`
  - `reviews.view`
  - `reviews.create`
  - `reviews.update`
  - `reviews.delete`
  - `reviews.search`
  - `reviews.export`
  - `reviews.print`
  - `reviews.approve`

Template assignment:

- Manager: `reviews.view`, `reviews.update`, `reviews.approve`, `reviews.nav`
- Editor: `reviews.view`, `reviews.update`, `reviews.nav`
- Viewer: `reviews.view`, `reviews.nav`

### 10.2 Server-side guards

- Customer endpoints require customer auth.
- Moderation endpoints require `reviews.approve`.
- Admin report queue requires `reviews.view`.

### 10.3 UI handling for no permission

Current `rbac-client.js` hides gated elements.

Enhancement:

- keep hide for nav items
- for action buttons, use disabled mode and info message:
  - "You do not have permission for this action."

This satisfies "replace disabled actions with clear warning/info messages".

---

## 11. Validation Rules

- `rating` required integer between 1 and 5.
- `review_text` max 1000 chars.
- `reason` required for reports.
- Report details max 500 chars.
- Product review requires completed customer order and matching order item.
- Duplicate review blocked by unique key and pre-check query.
- Duplicate report by same reporter blocked by unique key.
- Reject reviews for unavailable/missing product.
- All state-changing endpoints use CSRF validation via base API pipeline.

---

## 12. Real-Time Updates / Polling

Reuse existing notification pipeline:

- `app_notifications`
- `/api/notifications/poll.php`
- topbar poll interval (15 seconds)

New events:

- `review.reported`
- `review.removed`
- `review.warning.low_rating`

Admin side:

- show unread moderation alerts in topbar.

---

## 13. Step-by-Step Implementation Tasks

### Phase 1: Schema foundation

1. Create migration `database/migrations/20260415000100_add_product_review_reporting.sql`.
2. Add `reviews` columns, indexes, and unique constraint.
3. Create `review_reports` table with constraints.
4. Add product summary columns to `auto_supplies`.
5. Run `run_migrations.cmd status` and `run_migrations.cmd up`.

### Phase 2: RBAC support

1. Create migration `database/migrations/20260415000200_add_reviews_module_permissions.sql`.
2. Seed `reviews` module and permission keys.
3. Update role templates for manager/editor/viewer mappings.
4. Run migrations and verify in settings roles page.

### Phase 3: Services

1. Create `app/Services/ProductReviewService.php`.
2. Implement methods:
	- `canCustomerReviewOrderItem(...)`
	- `createProductReview(...)`
	- `refreshProductRatingSummary(...)`
	- `computeSentimentLabel(...)`
3. Create `app/Services/ReviewModerationService.php`.
4. Implement report create, list, resolve, and review removal flows.

### Phase 4: API updates

1. Extend `app/Controllers/Api/ReviewController.php` for product review payload and checks.
2. Add report endpoints in new `ReviewReportController`.
3. Add moderation endpoints with `RbacGuard::requirePermission('reviews.approve')`.
4. Register routes and compatibility aliases in `routes/web.php`.

### Phase 5: Notifications and audit

1. Extend `app/Services/NotificationService.php` with review-related notifications.
2. Add audit logging for report creation and moderation decisions.
3. Verify notifications appear through existing polling UI.

### Phase 6: DSS integration

1. Extend `app/Services/DssRecommendationService.php` with product review ranking methods.
2. Compute `dss_score`, `dss_band`, and `low_rating_flag` per product.
3. Add low-rating warning detection.
4. Update dashboard suggestion generation to include review-quality insights.

### Phase 7: Customer UI

1. Update product listing cards to show star summary and count.
2. Add product review section in product detail UI.
3. Add "Rate this item" entry points on completed orders.
4. Add report review controls and non-technical messages.

### Phase 8: Admin moderation UI

1. Add moderation page under admin routes/views.
2. Add queue table, filters, detail panel, and action buttons.
3. Wire actions to moderation endpoints.
4. Add permission gates for view vs approve capabilities.

### Phase 9: Dashboard updates

1. Add admin dashboard widgets for reported reviews and rating insights.
2. Add product quality section to DSS page.
3. Add quick links to moderation and low-rated product views.

### Phase 10: Permission UX polish

1. Enhance client permission gating to support disabled controls.
2. Show clear reason text when action is blocked.
3. Keep navigation hiding behavior for restricted sections.

### Phase 11: Testing

1. Extend `scripts/test_crud_operations.php` with:
	- product review create/read/update/delete checks
	- review report create/resolve checks
2. Extend `scripts/test_business_logic.php` with:
	- DSS product ranking tests
	- low-rating warning trigger tests
3. Add integration script `scripts/test_review_reporting_flow.php`.
4. Run lint on touched PHP files.
5. Run full migration status and app smoke checks.

### Phase 12: Rollout

1. Deploy schema migration first.
2. Deploy API/services second.
3. Deploy UI third.
4. Run reconciliation script once after deployment.
5. Monitor moderation queue and dashboard metrics for 1 week.

---

## 14. Suggested UI/UX Improvements

- Use plain text labels:
  - "Rate this product"
  - "Share your experience"
  - "Report this review"
  - "Report sent"
- Show "Verified buyer" badge for order-linked reviews.
- Keep review forms short and clear.
- Use warning tone for low-rated products, not technical error wording.
- Keep mobile layout simple with stacked cards and short actions.

---

## 15. Definition of Done

Done criteria:

- Customers can submit one product review per purchased order item.
- Reviews are visible immediately after submission.
- Review report flow works end-to-end.
- Admin can validate reports and remove reviews.
- Product avg rating and review count update correctly.
- Product DSS ranking and low-rating alerts are visible on admin pages.
- RBAC permissions are enforced server-side and reflected in UI.
- No broken flows in checkout, orders, or existing DSS features.
- Migration and test scripts pass in local environment.

