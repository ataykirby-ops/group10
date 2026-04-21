# Platform Rebuild Blueprint

Date: 2026-04-09
Project: Cavite Auto Supplies & Services
Purpose: reverse-engineer the current platform into a clean implementation specification for a full rebuild without copying the old code.

## System Overview

### What the platform is

The system is a multi-role automotive commerce and service operations platform with two main channels:

1. Customer channel
   Customers register, log in, browse auto parts, maintain a cart, place orders, book automotive services, and track both bookings and orders from one account.
2. Internal operations channel
   Owners, admins, managers, and staff manage orders, bookings, inventory, procurement, accounting, CRM, HR workload, notifications, and reporting.

### What behavior must be preserved

The rebuild must preserve these real operational truths from the current system:

- Customers can both buy parts and book services.
- Service bookings and product orders are separate lifecycles but share the same customer identity and customer activity history.
- Inventory is reduced immediately when a parts order is successfully checked out.
- Inventory may also be reduced when a service is completed, but only if service-to-supply requirements are configured.
- Orders and bookings trigger downstream operational work, notifications, CRM interactions, and accounting sync.
- Staff access is permission-driven, not just role-name driven.
- The current system mixes modern controllers/services with legacy PHP pages, but that is an implementation accident, not a business requirement.

### What the new build should be

Build the replacement as a modular monolith first, with clear bounded modules and strict service interfaces:

- Identity and Access
- Customer Accounts
- Catalog and Shops
- Cart and Checkout
- Orders and Fulfillment
- Service Booking and Execution
- Inventory and Procurement
- Finance and Accounting
- CRM
- HR and Work Assignment
- Notifications and Activity
- Reporting and DSS

Use a shared relational database, explicit domain services, and event-driven side effects through an outbox/event bus inside the monolith. That keeps the rebuild simple enough to ship and modular enough to split later if needed.

### Current-system gaps that should be formalized in the rebuild

The current platform has several behaviors that are real but only partially modeled. The rebuild should keep the behavior while formalizing it:

- Delivery exists as address + order lifecycle fields, but there is no dedicated rider or delivery dispatch subsystem.
- Refund exists as a terminal order state, but there is no full return merchandise flow.
- Communication exists as in-app notifications, not two-way chat.
- Online payment methods are allowed structurally, but no real payment gateway flow is implemented.
- Reviews exist inconsistently: the API still supports them, while legacy customer UI says the feature is retired.
- Approval columns exist for some domains, but approval workflow is not consistently enforced everywhere.

The new build should preserve the current customer-facing behavior while introducing explicit support tables and services for these operational gaps.

## User Roles and Access Logic

### Primary actors

| Actor | Purpose | Access scope |
| --- | --- | --- |
| Customer | Buy parts, book services, track requests | Own account, own cart, own orders, own bookings, own notifications |
| Owner | Full tenant/business control | Full access to all modules and settings |
| Admin | Administrative control and user management | Full operational access, RBAC management, staff lifecycle |
| Manager | Run day-to-day operations | Orders, inventory, services, procurement, accounting, CRM, HR, reports |
| Staff | Execute assigned work | Access based on explicit permissions |
| Viewer | Read-only internal access | View-only access to allowed modules |

### Access model

Use account type first, then RBAC:

- Customer accounts and staff accounts are separate personas even if they eventually share a common `accounts` table.
- A customer session can never access internal staff modules.
- A staff session can never act on behalf of a customer without an explicit impersonation or support feature.
- Owner is a hard override role with full access.
- Admin is effectively full-access within the tenant, but still goes through the RBAC engine.
- Manager and Staff must rely on permissions, not page visibility alone.

### RBAC structure

Retain the current permission namespace style:

- Module keys: `dashboard`, `products`, `inventory`, `services`, `shops`, `suppliers`, `customers`, `orders`, `service_history`, `reports`, `procurement`, `accounting`, `hr`, `crm`, `settings`
- Action keys per module: `nav`, `view`, `create`, `update`, `delete`, `search`, `export`, `print`, `approve`
- Permission format: `<module>.<action>` such as `orders.view`, `orders.update`, `services.update`

### Role templates

Retain template-driven roles but implement them cleanly:

- Viewer: view/nav only
- Editor/Staff: create/update/search within assigned modules
- Manager: broad access including approvals
- Admin: all permissions plus role/user management
- Owner: absolute override

### Access rules that must be enforced server-side

- First-owner bootstrap is allowed only if no owner/admin account exists.
- Staff deletion requires password confirmation and must block self-delete.
- Customers can only cancel their own bookings and can only see their own orders/bookings.
- Staff actions require both authentication and permission checks.
- UI hiding is never sufficient; all endpoints enforce the same rules.
- Tenant scoping must be enforced at query level for all staff data.

### Landing/redirect behavior

Preserve the current intent:

- Customer login always lands on the customer dashboard.
- Staff login lands on the highest-priority module the user can actually access.
- If no module-specific landing route exists, staff lands on the admin dashboard.

## Core Modules

### 1. Identity and Access

Responsibilities:

- unified login entry
- customer registration
- staff/owner bootstrap
- password reset
- session management
- CSRF protection
- rate limiting
- inactivity timeout
- RBAC role and permission management

Depends on:

- accounts/users
- employees
- customers
- tenants
- RBAC tables
- audit logs

### 2. Customer Accounts

Responsibilities:

- customer profile
- address/contact details
- vehicle info
- customer lifetime value counters
- customer activity timeline
- customer dashboard aggregates

Depends on:

- orders
- bookings
- notifications
- reviews if enabled

### 3. Catalog and Shops

Responsibilities:

- parts catalog
- service catalog
- shop directory
- shop-specific service availability and pricing
- product/service search

Depends on:

- shops
- auto_supplies
- auto_services
- shop_services
- suppliers

### 4. Cart and Checkout

Responsibilities:

- customer cart state
- add/remove/update quantity
- stock-aware quantity validation
- live price recalculation at checkout
- order creation from cart

Depends on:

- customers
- shopping_cart
- auto_supplies
- orders
- order_items
- inventory transactions

### 5. Orders and Fulfillment

Responsibilities:

- order lifecycle
- order detail view
- status updates
- cancellation handling
- refund handling
- delivery address and fulfillment method
- completion triggers

Depends on:

- customers
- shops
- order_items
- inventory
- accounting
- notifications
- CRM/HR integration

### 6. Service Booking and Execution

Responsibilities:

- booking creation
- booking status lifecycle
- shop slot validation
- home service handling
- service completion
- service history generation
- service supply consumption

Depends on:

- customers
- shops
- auto_services
- bookings
- service_history
- service_supply_requirements
- service_supply_usage
- inventory
- accounting

### 7. Inventory Management

Responsibilities:

- stock master
- stock thresholds
- stock movements
- low-stock alerts
- supply requests
- inventory adjustments

Depends on:

- auto_supplies
- suppliers
- inventory_transactions
- inventory_alerts
- supply_requests

### 8. Procurement

Responsibilities:

- purchase order creation
- PO approval
- receiving stock
- supplier management

Depends on:

- suppliers
- purchase_orders
- purchase_order_items
- inventory
- accounting

### 9. Finance and Accounting

Responsibilities:

- invoices
- invoice items
- payment records
- journal entries
- automatic accounting sync from orders and services
- payment status and due status
- revenue and expense reporting

Depends on:

- orders
- service_history
- invoices
- payments
- journal_entries

### 10. CRM

Responsibilities:

- lead creation and tracking
- lifecycle interactions
- customer conversion visibility
- auto-upsert from order/booking activity

Depends on:

- customers
- crm_leads
- crm_interactions
- operational events

### 11. HR and Work Assignment

Responsibilities:

- employees
- job titles
- leave requests
- operational work queue
- assignment balancing

Depends on:

- employees
- rbac_job_titles
- employee_leaves
- hr_work_items
- bookings/orders lifecycle events

### 12. Notifications and Activity

Responsibilities:

- in-app notifications
- customer/staff recipient routing
- read/unread tracking
- activity timeline
- eventual email/SMS/WhatsApp integration

Depends on:

- app_notifications
- customer_activity_timeline
- event bus/outbox

### 13. Audit and Reporting

Responsibilities:

- audit logs
- operational events
- DSS recommendations
- module dashboards
- health checks

Depends on:

- audit_logs
- app_business_events
- all major domain tables

### 14. Communication

Current behavior:

- one-way platform notifications only
- no real chat, thread, or live conversation system

Rebuild rule:

- keep notifications as the default communication layer
- add structured internal notes and optional conversation tables only if the business wants support chat later
- do not make chat a dependency for order or booking completion

### 15. Delivery and Rider Operations

Current behavior:

- delivery address can be captured for parts orders
- order lifecycle supports `ready_for_pickup`
- there is no rider table, dispatch engine, tracking number, or proof-of-delivery flow

Rebuild rule:

- keep the main order statuses unchanged for parity
- add a separate `delivery_tasks` or `fulfillment_tasks` subsystem if delivery needs to be tracked operationally
- rider assignment must be optional, not required for the platform to work

### 16. Production Logic

There is no manufacturing/BOM/work-order production module in the current system. The closest real production behavior is service execution:

- a booking becomes work performed
- work performed becomes service history
- service execution may consume supplies

The rebuild should treat service execution as the production-like process unless the business later adds actual manufacturing.

## Database / Data Model

### Identity and organization

- `tenants`
  One tenant owns users, employees, shops, and optionally customers.
- `accounts` or split `users` + `customers`
  Recommended rebuild: use a common account identity table with personas.
- `users`
  Internal staff login accounts.
- `customers`
  Customer-facing profiles.
- `employees`
  Staff profile, employment status, job title, tenant linkage.
- `rbac_roles`
- `rbac_permissions`
- `rbac_role_permissions`
- `rbac_user_roles`
- `rbac_modules`
- `rbac_job_titles`
- `rbac_audit_log`

### Customer and catalog

- `shops`
  One shop offers many services and can fulfill orders/bookings.
- `suppliers`
  One supplier provides many stock items.
- `auto_supplies`
  Sellable/consumable inventory item.
- `auto_services`
  Service master catalog.
- `shop_services`
  Shop-specific availability, price override, home-service support, home-service fee.

Relationships:

- one shop to many bookings
- one shop to many orders
- many shops to many services through `shop_services`
- one supplier to many supplies

### Commerce

- `shopping_cart`
  One customer has many cart lines; one line maps to one product.
- `orders`
  Order header with customer, shop, totals, status, payment, delivery metadata.
- `order_items`
  Order lines referencing supplies.

Relationships:

- one customer to many orders
- one order to many order items
- one shop to many orders
- one supply to many order items

### Service operations

- `bookings`
  Service request header.
- `service_history`
  Finalized service execution record.
- `service_supply_requirements`
  Optional recipe per service.
- `service_supply_usage`
  Actual supply consumption per completed service.

Relationships:

- one customer to many bookings
- one booking to zero or one service history record
- one service to many bookings
- one service to many supply requirements
- one service history to many supply usage lines

### Inventory and procurement

- `inventory_transactions`
  Immutable movement ledger.
- `inventory_alerts`
  Low-stock and threshold events.
- `supply_requests`
  Internal request to add stock.
- `purchase_orders`
- `purchase_order_items`

Relationships:

- one supply to many inventory transactions
- one purchase order to many PO items
- one supply can appear in many PO items

### Finance

- `invoices`
- `invoice_items`
- `payments`
- `journal_entries`

Relationships:

- one customer to many invoices
- one invoice to many payments
- one invoice to many invoice items

### CRM and HR

- `crm_leads`
- `crm_interactions`
- `employee_leaves`
- `hr_work_items`

Relationships:

- one lead to many interactions
- one employee to many leave requests
- one employee to many work items

### Notifications and audit

- `app_notifications`
- `app_business_events`
- `customer_activity_timeline`
- `audit_logs`

### Rebuild-only support tables that should be added

These tables should be introduced even if the old build handled them implicitly:

- `order_status_history`
- `booking_status_history`
- `payment_transactions`
- `refund_requests`
- `refund_items`
- `return_requests`
- `return_items`
- `delivery_tasks`
- `notification_deliveries`
- `outbox_events`
- `idempotency_keys`
- `internal_notes`

### Key modeling rules

- Use immutable movement tables for finance, stock, and status history.
- Keep header tables for current state and history tables for all transitions.
- Separate refund from return.
- Separate order fulfillment from rider delivery.
- Separate notification generation from notification delivery.
- Never make reporting tables the source of truth.

## End-to-End Workflows

### 1. Customer onboarding and account gating

1. Customer registers with full name, email, and password.
2. System validates email uniqueness and password confirmation.
3. Customer account is created with `active` status.
4. Optional welcome notification/email is queued.
5. Customer is logged in immediately and lands on the dashboard.
6. Customer can now access shopping, service booking, order tracking, and booking tracking.

Rules:

- Customer must be active to log in.
- Rate limiting applies to login attempts.
- CSRF applies to all state-changing requests.
- Customer session expires on inactivity.

### 2. Staff bootstrap and onboarding

1. If no owner/admin account exists, the first-owner registration flow is available.
2. After bootstrap, only authorized admins can create staff.
3. Admin creates a user account and linked employee record.
4. Admin assigns one or more RBAC roles.
5. Staff login is allowed only if the account is active.
6. On login, the platform resolves the best landing module based on granted permissions.

### 3. Product order flow

1. Customer browses parts catalog.
2. Customer adds items to cart.
3. Cart service validates product exists, is active, and has available stock.
4. Repeated clicks are de-duplicated via idempotency protection.
5. Customer opens checkout and submits payment method, delivery details, and notes.
6. Checkout locks inventory rows, re-reads live price and stock, and recalculates subtotal.
7. Tax is calculated at 12%.
8. Shipping is added.
9. Order header and line items are created in one transaction.
10. Inventory is reduced immediately.
11. Inventory transactions are written.
12. Cart is cleared.
13. Draft invoice and journal entry are created when finance tables exist.
14. Customer lifetime counters are updated.
15. Staff recipients are notified.
16. CRM, HR, and business-event side effects are triggered.

### 4. Order fulfillment flow

1. New order starts as `pending`.
2. Staff reviews it and moves it to `confirmed` or directly to `processing`.
3. Staff continues fulfillment in `processing`.
4. When goods are prepared for customer collection or internal handoff, staff may move to `ready_for_pickup`.
5. When handoff is complete, staff marks `completed`.
6. On completion, accounting recognizes revenue and marks related invoice as paid when applicable.

### 5. Order cancellation flow

1. Staff chooses `cancelled`.
2. System validates transition.
3. System writes cancellation timestamp and optional reason.
4. Inventory is restored exactly once.
5. Customer receives status notification.
6. Operational event is written.

### 6. Refund flow

Current minimum behavior:

1. Only completed orders can become `refunded`.
2. Staff updates the order to `refunded`.
3. System creates a refund journal entry.
4. No automatic inventory restock happens at refund time.

Recommended rebuild formalization:

1. Customer or staff creates a refund request.
2. Staff reviews eligibility and chooses full or partial refund.
3. If returned goods are received and approved, inventory may be re-added through a separate return/inspection step.
4. Financial refund and physical return remain separate workflows.

### 7. Service booking flow

1. Customer selects shop, service, date, time, optional notes, and service location.
2. System validates required fields, date format, time format, and business hours.
3. System blocks past dates.
4. System verifies the selected service is available.
5. System checks for duplicate active booking by same customer, shop, service, date, and time.
6. System checks slot capacity at shop/time; current rule is max 5 active bookings per slot.
7. If home service is selected, home address is required.
8. If the shop supports home service, home-service fee is added to estimated cost.
9. Booking is created as `pending`.
10. Staff recipients are notified.
11. CRM and HR work items are created.

### 8. Booking approval and execution flow

1. Staff reviews pending bookings.
2. Booking moves to `approved`.
3. Staff may then move it to `scheduled` or directly `in_progress`.
4. During execution it can become `completed` or `no_show`.
5. On completion:
   - service history is created once
   - service-related supplies are consumed if configured
   - inventory transactions are recorded
   - low-stock notifications may fire
   - service accounting entry and paid invoice are created
   - customer notification and CRM/HR updates are triggered

### 9. Procurement and replenishment flow

1. Staff identifies low stock or a business need for replenishment.
2. Staff may create either:
   - a supply request for review
   - a procurement purchase order directly, depending on role
3. Manager/admin approves the supply request or purchase order.
4. Upon PO receipt, stock is increased and inventory transaction is written.
5. Purchase order status becomes `received`.

### 10. Supply request approval flow

1. Request starts as `pending`.
2. Reviewer approves or declines.
3. On approval:
   - stock is increased immediately
   - request is marked `approved`
   - reviewer and timestamp are saved
   - audit is written
4. On decline:
   - request is marked `declined`
   - reviewer and timestamp are saved
   - audit is written

### 11. Notification flow

1. Domain action succeeds first.
2. System creates in-app notifications for the relevant audience.
3. Notifications are read through polling in the current build.
4. Recipient routing uses direct recipient, shop owner, tenant, or admin fallback.
5. Notifications can be marked read independently of the underlying business event.

### 12. Real-world scenarios

Customer buys parts for delivery:

1. Customer adds brake pads to cart.
2. Stock is available at add time.
3. Another customer checks out first and stock changes.
4. At checkout, the system re-checks locked stock.
5. If enough stock remains, order succeeds.
6. If not, checkout fails with a stock conflict and the customer must adjust the cart.

Customer books home service:

1. Customer chooses a shop and service.
2. Customer selects `home_service`.
3. System requires address and checks whether that shop/service supports home service.
4. Home-service fee is added to estimate.
5. Booking goes to `pending` for staff review.

Manager cancels an order after checkout:

1. Order is still `pending` or `processing`.
2. Staff cancels it.
3. Inventory returns to stock exactly once.
4. Customer is notified.
5. If finance records already exist, cancellation handling must mark the financial documents appropriately.

Technician completes a booking:

1. Booking reaches `in_progress`.
2. Staff marks it `completed`.
3. Service history is created.
4. Supplies are consumed if a recipe exists.
5. Revenue is booked as service revenue.
6. Customer sees the completed status and timeline entry.

## Business Rules and Validations

### Authentication and session rules

- login attempts are rate-limited
- CSRF required on state-changing requests
- inactive sessions expire
- staff and customer auth realms are separate
- active status is required to authenticate

### Customer registration rules

- email must be unique
- password and confirmation must match
- minimum profile creation is allowed; richer details can be added later

### Cart rules

- only active products can be added
- quantity must be positive
- quantity cannot exceed current stock
- duplicate add clicks should be ignored safely
- cart belongs only to the logged-in customer

### Checkout rules

- cart cannot be empty
- payment method must be from allowlist
- shipping fee must be within allowed bounds
- delivery address length is capped
- notes length is capped
- subtotal must be based on locked current prices
- order total must be greater than zero
- stock deduction, order creation, and cart clearing must be one transaction

### Order rules

- only valid status transitions are allowed
- cancellation restores stock exactly once
- completion books revenue
- refund books refund accounting
- status change notifications are non-blocking
- customer cannot directly edit order lifecycle

### Booking rules

- booking date must be real and not in the past
- booking time must fall within business hours
- service must exist and be available
- same customer cannot create duplicate active booking for the same slot
- each shop/time slot has a capacity cap of 5 active bookings
- home service requires address
- only customers can cancel their own bookings
- only staff with service permissions can approve or complete bookings

### Inventory rules

- every stock change should have a transaction record
- low stock should trigger alerts once, not spam repeatedly
- stock must never go below zero through checkout flow
- manual adjustments require reason and audit trail

### Procurement rules

- PO totals are derived from items, not typed manually
- only approved POs can be received
- receiving a PO adds stock
- supply request approval also adds stock

### Finance rules

- invoice and journal sync are side effects of successful business events
- order checkout creates draft financial records
- order completion recognizes revenue
- service completion recognizes service revenue and marks service invoice paid
- payments must not be inferred from status alone; payment records should be explicit

### Notification rules

- notification creation must never break the underlying order or booking transaction
- recipients should resolve deterministically
- customer notifications and staff notifications are separate recipient scopes

### Review rules

Current state is inconsistent, so the rebuild must decide explicitly:

- Option A: keep reviews disabled and remove all public endpoints
- Option B: re-enable them with moderation using `pending`, `approved`, `rejected`

Do not keep the current half-retired behavior.

### Delivery, rider, and return rules

- do not require riders for orders unless the business turns delivery tracking on
- do not auto-restock on refund unless a return has been received and passed inspection
- pickup orders and delivery orders should share the same commercial order object

### Edge cases

- concurrent checkout against the same stock
- repeated booking submit from double click or slow network
- cancellation after stock already restored
- booking completion when service history already exists
- service completion when supply requirements are missing
- finance tables missing in older installs
- customer account exists but user-linked notification recipient does not
- deleting staff with active assignments
- role changes while a session is still active

## Status Mappings and Transitions

### Order status

| Status | Meaning | Allowed next states |
| --- | --- | --- |
| `pending` | order created, not yet acted on | `confirmed`, `processing`, `cancelled` |
| `confirmed` | acknowledged by staff | `processing`, `ready_for_pickup`, `cancelled` |
| `processing` | being prepared/fulfilled | `ready_for_pickup`, `completed`, `cancelled` |
| `ready_for_pickup` | ready for handoff | `completed`, `cancelled` |
| `completed` | successfully handed over | `refunded` |
| `cancelled` | terminated before successful completion | terminal |
| `refunded` | refunded after completion | terminal |

Side effects:

- `confirmed`: set approval timestamp
- `ready_for_pickup`: set shipped/handoff timestamp if tracked
- `completed`: recognize revenue, close invoice if applicable
- `cancelled`: restore stock once
- `refunded`: create refund accounting entry

### Payment status

Recommended explicit statuses:

- `pending`
- `authorized`
- `paid`
- `failed`
- `partially_refunded`
- `refunded`

Current parity rule:

- checkout creates order with `payment_status = pending`
- current build does not contain real gateway capture logic

### Booking status

| Status | Meaning | Allowed next states |
| --- | --- | --- |
| `pending` | submitted by customer | `approved`, `cancelled` |
| `approved` | accepted by staff | `scheduled`, `in_progress`, `cancelled` |
| `scheduled` | planned for execution | `in_progress`, `cancelled` |
| `in_progress` | work is being done | `completed`, `no_show` |
| `completed` | work finished | terminal |
| `cancelled` | cancelled before work completion | terminal |
| `no_show` | customer did not present | terminal |

Side effects:

- `approved`: set approval fields
- `completed`: create service history, consume supplies if configured, create accounting entry

### Procurement status

- `pending`
- `approved`
- `received`
- optional `cancelled`

Rules:

- only `approved` can move to `received`
- receiving increases stock

### Supply request status

- `pending`
- `approved`
- `declined`

### Invoice status

Support:

- `draft`
- `sent`
- `unpaid`
- `paid`
- `overdue`
- `void`

Current parity:

- order invoice starts `draft`
- service invoice is inserted as `paid` on completion

### Leave request status

- `pending`
- `approved`
- `declined`

### HR work item status

- `queued`
- `assigned`
- `in_progress`
- `active`
- `done`
- `completed`

Normalization rule:

- reports should map `assigned`, `in_progress`, and `active` to active workload
- reports should map `done` and `completed` to completed workload

### Delivery task status

Recommended new support object, separate from order status:

- `unassigned`
- `assigned`
- `picked_up`
- `delivered`
- `failed`
- `cancelled`

## API / Backend Logic Needed

### Architecture rules

- one application service per module
- repositories/data mappers per aggregate
- transactional command handlers for any state change
- query services for dashboards and searches
- outbox/event publishing for notifications and cross-module side effects

### Required backend services

- `AuthService`
- `SessionService`
- `RbacService`
- `CustomerService`
- `CatalogService`
- `CartService`
- `CheckoutService`
- `OrderService`
- `BookingService`
- `InventoryService`
- `ProcurementService`
- `SupplyRequestService`
- `AccountingService`
- `PaymentService`
- `RefundService`
- `NotificationService`
- `ActivityTimelineService`
- `OperationsIntegrationService`
- `CrmService`
- `HrService`
- `ReportingService`
- `AuditService`

### Transaction boundaries

Use database transactions for:

- checkout
- order status change
- booking creation
- booking status completion
- supply request approval
- PO receipt
- refund approval
- manual stock adjustment
- staff creation and role assignment

### API groups

Identity:

- `POST /auth/login`
- `POST /auth/logout`
- `POST /auth/register/customer`
- `POST /auth/register/owner-bootstrap`
- `POST /auth/password/request-reset`
- `POST /auth/password/reset`

Customer:

- `GET /customer/dashboard`
- `GET /customer/profile`
- `PATCH /customer/profile`
- `GET /customer/activity`

Catalog:

- `GET /shops`
- `GET /shops/{id}`
- `GET /services`
- `GET /shops/{id}/services`
- `GET /products`
- `GET /search`

Cart and checkout:

- `GET /cart`
- `POST /cart/items`
- `PATCH /cart/items/{productId}`
- `DELETE /cart/items/{productId}`
- `POST /checkout`

Orders:

- `GET /orders`
- `GET /orders/{id}`
- `POST /orders/{id}/status`
- `POST /orders/{id}/refunds`
- `POST /orders/{id}/notes`

Bookings:

- `GET /booking/service-types`
- `GET /booking/services`
- `GET /booking/shops/{shopId}/services`
- `POST /bookings`
- `GET /bookings`
- `GET /bookings/{id}`
- `POST /bookings/{id}/status`

Inventory and procurement:

- `GET /inventory/items`
- `POST /inventory/adjustments`
- `GET /inventory/alerts`
- `POST /supply-requests`
- `POST /supply-requests/{id}/approve`
- `POST /supply-requests/{id}/decline`
- `POST /purchase-orders`
- `POST /purchase-orders/{id}/approve`
- `POST /purchase-orders/{id}/receive`

Finance:

- `GET /invoices`
- `GET /invoices/{id}`
- `POST /invoices`
- `POST /invoices/{id}/payments`
- `POST /journal-entries`

Notifications:

- `GET /notifications`
- `POST /notifications/{id}/read`

RBAC and staff:

- `GET /rbac/state`
- `GET /rbac/modules`
- `GET /rbac/roles`
- `POST /rbac/roles`
- `PUT /rbac/roles/{id}/permissions`
- `POST /staff`
- `POST /staff/{id}/roles`
- `DELETE /staff/{id}`

Reports:

- `GET /reports/operations-summary`
- `GET /reports/accounting`
- `GET /reports/crm`
- `GET /reports/hr`
- `GET /dss/recommendations`

### Background jobs and async workers

- low-stock scan
- notification delivery fan-out
- booking reminders
- overdue invoice reminders
- daily operations summary snapshot
- stale work-item escalation
- password reset cleanup
- audit/outbox retry processing

## Frontend Behavior Per Module

### Page-to-page flow: customer channel

1. Unified login or registration
2. Customer dashboard
3. From dashboard:
   - shop parts catalog
   - service booking form
   - unified order/booking history
   - profile and notifications
4. Parts catalog to cart to checkout to confirmation to history
5. Service booking form to booking submitted state to unified history

### Page-to-page flow: staff channel

1. Staff login
2. Permission-based landing page
3. From dashboard:
   - orders
   - bookings
   - inventory
   - procurement
   - accounting
   - CRM
   - HR
   - reports
   - settings/RBAC

### Customer dashboard

Must show:

- open orders
- upcoming bookings
- recent notifications
- quick actions for shopping and booking
- recent activity timeline

### Parts catalog page

Must support:

- filter/search
- stock visibility
- add to cart
- image fallback
- disabled add button when stock is zero

### Cart and checkout page

Must support:

- quantity changes
- subtotal, tax, shipping, total
- delivery address
- payment method selection
- notes
- stock conflict handling when checkout fails

### Unified customer history page

Must show both:

- service bookings
- product orders

Must support:

- status badges
- allowed actions only
- customer-side booking cancellation when permitted
- notification-driven updates

### Staff order module

Must support:

- filters by status/date/customer
- order detail with items, customer, shop, payment info, notes
- allowed status actions only
- cancellation reason capture
- audit visibility

### Staff booking module

Must support:

- pending queue
- status transitions
- service location display
- home-service address display
- technician or assignee visibility
- completion actions

### Inventory module

Must support:

- stock list
- thresholds
- stock movement history
- low-stock alerts
- supply request creation and approval

### Procurement module

Must support:

- PO list
- PO creation from selected supplies
- approval workflow
- receiving workflow

### Accounting module

Must support:

- invoice list/detail
- payment recording
- journal entry visibility
- revenue and expense summary

### CRM module

Must support:

- leads list
- lead status
- interactions timeline
- auto-created leads from orders/bookings

### HR module

Must support:

- employee list
- leave approvals
- operational work queue
- workload visibility by employee

### Notifications UX

Must support:

- unread count
- list view
- click-through to related entity
- mark-as-read
- polling fallback
- real-time delivery later without changing business logic

## Recommended Rebuild Order

### Phase 1. Foundations

- define domain model
- design database schema
- implement tenants, accounts, users, customers, employees
- implement RBAC
- implement audit and outbox

### Phase 2. Authentication and onboarding

- unified login
- customer registration
- owner bootstrap
- staff creation
- password reset
- session security

### Phase 3. Catalog and shop directory

- shops
- products
- services
- shop-specific service offerings
- search

### Phase 4. Inventory and procurement foundations

- stock master
- transaction ledger
- low-stock alerts
- supply requests
- purchase orders and receiving

### Phase 5. Customer commerce

- cart
- checkout
- orders
- order detail
- order status management

### Phase 6. Service booking and execution

- booking creation
- booking lifecycle
- service history
- service supply usage

### Phase 7. Notifications, timeline, CRM, HR

- app notifications
- customer timeline
- business events
- CRM auto-upsert
- HR work queue assignment

### Phase 8. Accounting and payment formalization

- invoices
- payments
- journal sync
- refund requests
- return handling

### Phase 9. Reporting and DSS

- operations summary
- finance snapshot
- CRM snapshot
- HR snapshot
- DSS recommendations

### Phase 10. Delivery/rider and optional communication extensions

- fulfillment task object
- optional rider assignment
- optional internal notes and conversation threads
- only after parity is achieved

## Final Rebuild Guidance

The new platform should not be a code translation of the current repository. It should be a clean reimplementation of the actual business behavior:

- preserve domain behavior
- remove legacy architectural duplication
- make workflows explicit
- keep side effects event-driven
- formalize gaps like refunds, delivery tasks, and status history
- enforce permissions and validations uniformly

If you rebuild in this order and keep these domain rules intact, you will preserve what the current platform does in the real world while ending up with a system that is easier to scale, maintain, test, and extend.
