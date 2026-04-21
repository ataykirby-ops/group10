# Flexible RBAC Workspace Design

**Date:** 2026-04-12

## Goal

Refactor RBAC so roles, job titles, and staff access work as one flexible system instead of three disconnected processes. Admins should be able to create reusable roles, compose job titles from multiple roles, and apply those bundles to staff while still keeping staff-specific overrides.

## Root Cause Summary

- The app currently mixes legacy system-role checks (`admin`, `manager`, `staff`) with newer RBAC permission checks.
- Staff creation, job title setup, role assignment, and post-login landing logic are split across separate screens and assumptions.
- A user can exist without a complete RBAC context, which creates broken or inconsistent navigation and authorization outcomes.
- The current job title model only supports one default role, which is too rigid for real staffing patterns.

## Approved Direction

**Flexible RBAC Builder**

- Roles remain the source of permissions.
- Job titles become reusable bundles of multiple roles.
- Staff keep explicit effective role assignments.
- Choosing a job title can both auto-apply its linked roles and remain editable before save.
- Updating a job title can affect future staff selections and can also be pushed to existing staff on demand.

## Core Model

### Roles

- A role is a named permission set.
- Roles can be system-defined or tenant-defined.
- Roles remain reusable across many job titles and staff members.

### Job Titles

- A job title is a reusable staffing template such as `Service Advisor`, `Inventory Clerk`, or `Operations Lead`.
- A job title can link to multiple roles.
- Job titles do not replace roles; they organize and precompose them.

### Staff Access

- Each staff member stores a chosen job title plus effective role assignments.
- Effective role assignments can come from:
  - linked job-title roles
  - manually added staff-specific roles
- The UI must distinguish between title-derived roles and manual roles.

## Sync Rules

### During staff create/edit

- Selecting a job title immediately preloads its linked roles.
- The preloaded roles are editable before save.
- Admins can add or remove role assignments before saving the staff record.

### After a job title changes

- Job-title updates always affect future staff selections.
- Admins can optionally apply the updated role bundle to existing staff with that title.
- Bulk sync updates only title-derived assignments.
- Manually assigned staff roles must remain intact unless the admin explicitly removes them.

## UX Direction

## One RBAC workspace

- Replace the current fragmented feel with one connected admin workspace:
  - `Roles`
  - `Job Titles`
  - `Staff Access`
  - `Activity`
- Each section should contain clear forward links:
  - create role -> attach it to a job title
  - create job title -> use it while creating staff
  - update job title -> review impacted staff and optionally sync them

### Roles section

- Create, describe, and duplicate roles.
- Edit permission sets in place.
- Show where each role is used by job titles and staff.

### Job Titles section

- Create titles without forcing staff creation.
- Attach multiple roles to each title.
- Show linked roles as chips or badges.
- Provide `Save` and `Save + Apply to Existing Staff` actions.

### Staff Access section

- Create and edit staff in one form.
- Show:
  - system access level
  - selected job title
  - title-derived roles
  - manual extra roles
- Make role provenance obvious so admins know why someone has access.

## Technical Direction

### Data model

- Replace the single `default_role_id` job-title relationship with a many-to-many `job_title_roles` table.
- Track staff role provenance so the system can distinguish:
  - roles inherited from a job title
  - roles assigned manually
- Preserve existing RBAC role/permission tables as the permission source of truth.

### Authorization

- Centralize effective permission resolution in the RBAC service.
- Stop relying on mixed legacy gate logic for pages that should respect RBAC permissions.
- Keep legacy system roles only where needed for compatibility, but make them feed a consistent effective-access model.

### Landing/navigation

- Resolve the post-login landing page from effective permissions instead of brittle role guesses.
- Keep sidebar visibility and route access driven by the same permission model.

## Constraints

- Preserve existing tenant-aware RBAC tables and APIs where possible.
- Avoid breaking existing legacy modules that still depend on the old session shape.
- Keep owner/admin access working during the transition.
- Make the new UX incremental inside the existing PHP app rather than requiring a front-end rewrite.

## Verification

- Add regression coverage for job-title multi-role behavior and title-to-staff sync behavior.
- Verify staff creation/edit flows with and without job titles.
- Verify that title-derived and manual role assignments are preserved correctly.
- Verify that landing-page resolution and sidebar visibility match effective permissions.
- Run PHP syntax checks on touched files.
