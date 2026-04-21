# RBAC Implementation Guide

This document extracts the current RBAC behavior from PlyPrecision and rewrites it as a reusable implementation guide.

The important design choice in this system is that RBAC is not just a permission table. It is a layered model with:

- manufacturer-scoped roles
- canonical permission keys
- legacy permission normalization at the boundaries
- route-level module restrictions
- approval-specific gates
- client/server fallback behavior while permissions hydrate

If you reimplement this elsewhere, keep the layers separate. Do not collapse routing, authorization, and UI copy into one rule set.

## 1. Core Model

### 1.1 Canonical permission shape

The canonical permission model has three actions:

- `view`
- `manage`
- `approve`

The canonical permission key format is:

```text
module.action
```

Examples:

- `orders.view`
- `inventory.manage`
- `refunds.approve`

### 1.2 Invariants

The permission model enforces these rules:

- `manage` implies `view`
- `approve` implies `view`
- `approve` does not imply `manage`

That means approve-only is a valid state.

### 1.3 Database entities

The current RBAC tables are:

- `rbac_modules` - registered modules and module ordering
- `rbac_permissions` - canonical permission rows, one per `module.action`
- `rbac_roles` - manufacturer-scoped roles
- `rbac_role_permissions` - role to permission assignments
- `rbac_user_roles` - staff access to role assignments
- `rbac_audit_log` - audit trail for role and permission changes

## 2. Roles and Scope

### 2.1 Ownership model

Owner access is a hard bypass. Owners are not treated as regular RBAC staff for permission checking. They can access everything, even if the role tables are empty or incomplete.

### 2.2 Manufacturer-scoped roles

Roles are scoped to a manufacturer, not global. A custom role belongs to exactly one manufacturer and can be cloned, edited, assigned, or removed only within that scope.

### 2.3 Seeded system roles

The system seeds a default role set for each manufacturer. These are the current built-in templates:

| Role | Intent | Notable access |
| --- | --- | --- |
| Owner | Full access | All modules, all actions |
| HR Manager | HR and workforce leadership | HR, workforce, users, hiring, finance, analytics, messages |
| Production Manager | Operations and floor leadership | Production, inventory, BOM, products, orders, analytics, messages |
| Sales Agent | Sales and customer coordination | Orders, quotes, inquiries, partnerships, marketplace, shop, messages |
| QC Supervisor | Production quality oversight | Production, inventory, BOM, products, messages |
| Logistics Coordinator | Delivery and fulfillment coordination | Delivery, orders, inventory, analytics, messages |
| Viewer | Read-only access | Dashboard, messages, products, orders, inventory |

### 2.4 Legacy system-role labels

The code still recognizes several `system_role` strings for routing and fallback behavior. These are not the same thing as RBAC roles; they are compatibility labels.

Examples currently recognized in the code:

- `HR_MANAGER`
- `RECRUITMENT_OFFICER`
- `ONBOARDING_SPECIALIST`
- `PRODUCTION_MANAGER`
- `QC Supervisor`
- `Production Floor`
- `Production_Floor`
- `SALES_B2B`
- `BUSINESS_MANAGER`
- `Logistics Coordinator`

Treat these as routing hints and pre-RBAC compatibility, not as your primary authorization source.

## 3. Permission Semantics

### 3.1 Canonical actions

The current system uses three canonical actions:

- `view` - read-only access
- `manage` - create/update/delete style operational access
- `approve` - privileged approval/review access

### 3.2 Legacy action normalization

Legacy actions are still accepted at entry points and normalized to canonical actions:

- `nav`, `view`, `search`, `export`, `print` -> `view`
- `create`, `update`, `delete`, `manage` -> `manage`
- `approve` -> `approve`

The compatibility helpers also map canonical permissions back to representative legacy actions when a legacy contract is needed. That conversion is lossy by design.

### 3.3 Boundary rule

Normalize permissions at the boundary, not in every feature.

In practice, that means:

- normalize inbound keys before checking them
- store and compare canonical keys internally
- only emit legacy-style actions when talking to older contracts

## 4. Module-Based Access

### 4.1 Module permissions

Most UI and API checks are module-based, such as:

- `products.view`
- `orders.manage`
- `delivery.approve`
- `refunds.view`

### 4.2 Dashboard permissions are special

The three pillar dashboards each have their own permission family:

- `dashboard_hr.*`
- `dashboard_production.*`
- `dashboard_sales.*`

These are used for landing-page routing and shell access. They are not the same as the underlying business module permissions.

### 4.3 Landing-route precedence

When choosing the correct first route for a user, the current system uses first-match precedence.

Priority is roughly:

1. HR dashboard access
2. Production dashboard access
3. Sales dashboard access
4. Product access
5. Order access
6. Quote access
7. Inquiry access
8. Partnership access
9. Delivery access
10. Inventory access
11. Production access
12. BOM access
13. Shop access
14. Analytics access
15. Workforce / HR / users access
16. Hiring access
17. Finance access
18. Messages access
19. Settings access
20. No-access fallback

Important detail: generic `dashboard.view` is not treated as a staff landing route. It exists as a general baseline permission, but staff landing is driven by the pillar/dashboard-specific permissions above.

### 4.4 Route guards can accept OR conditions

Some routes are protected by a single permission, while others accept any one of several permissions.

Examples of OR-gated routes:

- `shop.view` or `products.view`
- `workforce.view` or `hr.view` or `users.view`
- `hiring.view` or `dashboard_hr.view`
- `hr.view` or `dashboard_hr.view`

Use OR gates for pages that can be reached from more than one business function.

## 5. Access Levels

### 5.1 View

Use `view` for reading, listing, and opening a page.

Typical examples:

- list pages
- detail pages
- dashboards
- read-only reports

### 5.2 Manage

Use `manage` for operational edits and submissions.

Typical examples:

- create
- update
- delete
- scheduling
- transfers
- configuration changes

### 5.3 Approve

Use `approve` for privileged decisions, reviews, and sign-off actions.

Approval is intentionally distinct from management. A person may be allowed to manage a module without being allowed to approve it.

## 6. Approval Flows

### 6.1 Refunds

Refund review is the clearest approval flow in the current system.

Server-side behavior for `PATCH /api/refunds/[id]`:

- `approve` and `reject` require `refunds.approve`
- `request_info`, `mark_return_received`, and `complete` require either `refunds.manage` or `refunds.approve`
- distributor-only actions such as canceling or adding tracking are checked separately from manufacturer RBAC

UI behavior on refund detail pages:

- `refunds.approve` controls approval actions
- `refunds.manage` controls operational follow-up actions
- owners bypass both checks

### 6.2 BOM materials

The BOM materials UI treats approval as separate from manage.

It passes both:

- `canManage = bom.manage`
- `canApprove = bom.approve`

That is the right pattern whenever a module has both operational edits and a higher-trust sign-off.

### 6.3 HR requisitions

Not every approval flow in the codebase is RBAC-key driven yet.

The requisition approval path still uses legacy `system_role` gating:

- create/classification actions are allowed for `HR_MANAGER`, `RECRUITMENT_OFFICER`, or owner
- approve/reject is restricted to `HR_MANAGER` or owner

If you are reusing the model elsewhere, this is the main example of a legacy authorization exception that has not been fully converted to canonical permission keys.

### 6.4 Dashboard approval controls

The pillar dashboards also expose approval-oriented controls:

- `dashboard_hr.approve`
- `dashboard_production.approve`
- `dashboard_sales.approve`

These are separate from the underlying business permissions and are used for shell-level control of the dashboard experience.

## 7. Conditional Behavior

### 7.1 Permission hydration

The client permission provider has to handle three states:

- owner - loaded immediately
- staff with trusted server seed - loaded immediately
- staff with no trusted seed - fetch permissions on mount

Empty or ambiguous server-seeded permission arrays are not trusted if role assignment exists. The client revalidates those cases to avoid false no-access flashes.

### 7.2 RBAC active vs RBAC enforced

Two separate flags matter:

- `isRbacActive` - the user has assigned roles or is owner, and permissions are considered authoritative
- `isRbacEnforced` - non-owner staff must obey RBAC rather than legacy role heuristics

Do not derive `isRbacActive` from the permission count alone. Role assignment presence is the important signal.

### 7.3 Legacy fallback window

Before RBAC is active for a non-owner, the code falls back to legacy `system_role` checks.

Once RBAC is active or enforced, canonical permission checks become the source of truth for access.

### 7.4 Revocation handling

If a staff access record is marked revoked, the client context immediately treats the user as denied and stops granting access.

### 7.5 Live sync

Permission state is kept fresh with multiple signals:

- realtime updates on `rbac_user_roles`
- realtime updates on `rbac_role_permissions`
- local `rbac-admin-sync` events
- visibility polling fallback

The key design goal is that permission changes should propagate without a manual reload.

## 8. Enforcement Layers

### 8.1 Client UI

Use these patterns for UI gating:

- `usePermissions()` for raw permission checks
- `PermissionGate` for declarative conditional rendering
- `useHasAccess()` for legacy and module-shell compatibility checks

### 8.2 Route-level enforcement

Route guards should:

1. wait for permission hydration
2. check the required permission for the current path
3. redirect to the best landing route if access is denied
4. fall back to `/no-access` only when no better landing route exists

### 8.3 Server-side enforcement

Use `requirePermission`, `requireAnyPermission`, or `requireAllPermissions` in API routes and server actions.

Owners bypass the guard. Non-owners without assigned roles should receive a clear 403.

## 9. High-Risk Modules and Audit

Permission updates on the following modules are flagged as high risk in audit metadata:

- `messages`
- `users`
- `workforce`

When permissions change for these modules, the audit log should include the affected module list.

Role permission updates also enforce dashboard exclusivity server-side:

- only one dashboard family can be assigned per role
- do not allow a role to carry multiple dashboard_* permissions at once

## 10. Implementation Recipe

If you were re-creating this system in another application, implement it in this order:

1. Define modules and canonical actions.
2. Seed one permission row per `module.action` combination.
3. Model manufacturer-scoped roles and role-permission joins.
4. Add legacy action normalization at the API/client boundaries.
5. Implement owner bypass.
6. Implement server permission checks on every protected route/action.
7. Add a client permission provider with hydration, refresh, and live sync.
8. Add route landing precedence and no-access fallback.
9. Split `view`, `manage`, and `approve` in the UI copy and action buttons.
10. Add audit logging and cache invalidation for role mutations.

## 11. Portability Notes

These are the most important details to preserve when porting the model:

- Keep `approve` separate from `manage`.
- Keep owner as a true bypass path.
- Normalize legacy permission strings only at the boundary.
- Use landing-route precedence instead of a single generic redirect rule.
- Treat route access, feature access, and approval authority as different questions.
- Preserve the legacy `system_role` fallback only as a compatibility layer.

## 12. Current Code Caveats

- `refunds.*` is consumed by route and UI checks; make sure the target system includes it explicitly in the module catalog.
- Some flows, especially HR requisition approval, still rely on legacy role strings instead of canonical permission keys.
- Dashboard permissions are used both for route selection and for pillar shell controls, so they should remain a distinct permission family.

## 13. Source References

Useful source files in the current codebase:

- [src/lib/rbac/constants.ts](../src/lib/rbac/constants.ts)
- [src/types/rbac.ts](../src/types/rbac.ts)
- [src/lib/rbac/normalize-permission-key.ts](../src/lib/rbac/normalize-permission-key.ts)
- [src/lib/rbac/canonical-permissions.ts](../src/lib/rbac/canonical-permissions.ts)
- [src/lib/rbac/permission-context.tsx](../src/lib/rbac/permission-context.tsx)
- [src/lib/contexts/staff-access-context.tsx](../src/lib/contexts/staff-access-context.tsx)
- [src/lib/rbac/landing-route.ts](../src/lib/rbac/landing-route.ts)
- [src/lib/rbac/require-permission.ts](../src/lib/rbac/require-permission.ts)
- [src/lib/actions/rbac-actions.ts](../src/lib/actions/rbac-actions.ts)
- [src/app/api/refunds/[id]/route.ts](../src/app/api/refunds/[id]/route.ts)
- [src/lib/actions/hr-requisition.ts](../src/lib/actions/hr-requisition.ts)