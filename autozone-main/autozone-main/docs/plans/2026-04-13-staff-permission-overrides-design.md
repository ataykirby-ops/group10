# Staff Permission Overrides Design

**Date:** 2026-04-13

## Goal

Extend the flexible RBAC model so access can come from both reusable templates and per-person exceptions. Roles and job titles stay reusable, while individual staff can also receive direct permission `allow` or `deny` overrides.

## User Requirement

The approved behavior is:

- reusable `roles`
- reusable `job titles` composed from multiple roles
- manual staff role assignments
- staff-specific permission control
- support for both template-driven and direct-per-person access logic

The user explicitly wants the logic, not a new layout.

## Root Problem

The current system can combine:

- job-title-derived roles
- manual staff roles

but it cannot express:

- “this person may create inventory even if their role doesn’t include it”
- “this person must not delete orders even if their role would normally allow it”

That means the system is still too rigid for real-world exceptions unless admins mutate reusable roles for one person, which breaks reuse.

## Approved Direction

**Template RBAC + Staff Overrides**

- Roles remain the source of reusable permission bundles.
- Job titles remain reusable bundles of multiple roles.
- Staff may still receive manual roles.
- Staff may also receive direct permission overrides.

Effective access is resolved in this order:

1. job-title roles
2. manual staff roles
3. direct staff permission overrides

Direct overrides must support:

- `allow`: add a permission even if no role grants it
- `deny`: remove a permission even if a role grants it

## Data Model

Add a new table for direct permission overrides, scoped to tenant + staff + permission.

Suggested shape:

- `id`
- `tenant_id`
- `staff_id`
- `permission_id`
- `effect` with values `allow` or `deny`
- `created_by`
- `notes`
- timestamps

Constraints:

- one active override per `staff_id + permission_id`
- tenant-aware foreign keys
- cascade delete with staff where appropriate

This keeps direct overrides independent from reusable roles and job titles.

## Effective Permission Resolution

### Role-based baseline

Collect permissions from:

- all title-derived roles
- all manual staff roles

### Override application

Then apply direct overrides:

- remove any denied permissions from the role baseline
- add any allowed permissions to the final set

This lets direct user logic coexist with template logic without cloning roles.

## API Direction

Add API support for:

- reading a staff member’s effective permission breakdown
- reading direct override lists by `allow` and `deny`
- saving a complete staff override set
- optionally accepting override payloads during `create_staff`

The API should return the breakdown clearly:

- role-based permissions
- direct allows
- direct denies
- final effective permissions

## Service Direction

The RBAC service becomes the single source of truth for:

- role-derived permissions
- direct staff overrides
- final effective permission checks
- landing-route resolution

This is important because sidebar visibility, middleware, helper checks, and login redirect already depend on the service layer.

## UX Impact

No visual redesign is required for this change.

The current Access Control workspace can keep its existing structure. The new logic simply enables a future or incremental UI where staff-specific CRUD checkboxes write to direct overrides instead of mutating reusable roles.

That means the mockup’s behavior is supported logically even if the page keeps the present layout.

## Rules

- Reusable roles must never be silently mutated just to satisfy one person’s exception.
- Job title sync should affect title-derived roles only.
- Direct user overrides must survive job-title sync operations.
- Manual staff roles and direct staff overrides are separate concepts and must not overwrite each other.

## Verification

Add regression coverage for:

- schema support for staff permission override storage
- service methods for direct override read/write
- effective permission merging of role-based permissions plus direct allow/deny
- API support for reading and updating staff override logic

Also re-run PHP lint on touched files after implementation.
