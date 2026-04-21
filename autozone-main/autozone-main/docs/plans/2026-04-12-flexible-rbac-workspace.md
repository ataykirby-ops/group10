# Flexible RBAC Workspace Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Refactor RBAC into a flexible workspace where roles are reusable permission sets, job titles bundle multiple roles, and staff access can preload from titles while remaining editable.

**Architecture:** Extend the existing multi-tenant RBAC schema with job-title-to-role and staff-role-source relationships, then centralize effective-access resolution in the service layer. Update the RBAC admin workspace so roles, job titles, and staff access flow together, and align login/navigation/authorization with the same effective permission model.

**Tech Stack:** PHP 7.4+/8.x, MySQL, PDO, MVC controllers/views, legacy PHP modules, lightweight JavaScript, XAMPP PHP CLI

---

### Task 1: Add regression coverage for the new RBAC relationships

**Files:**
- Create: `C:\xampp\htdocs\jc\scripts\test_rbac_flexible_flow.php`
- Test: `C:\xampp\htdocs\jc\app\Services\RbacService.php`
- Test: `C:\xampp\htdocs\jc\app\Controllers\Api\RbacController.php`

**Step 1: Write the failing test**

Create a CLI regression script that checks for the code-level capabilities needed by the new flow:
- multi-role job title lookup
- role provenance support for staff assignments
- sync support for title-derived roles
- effective landing-page resolution support

**Step 2: Run test to verify it fails**

Run: `C:\xampp\php\php.exe C:\xampp\htdocs\jc\scripts\test_rbac_flexible_flow.php`

Expected: FAIL because the current code still assumes one job-title default role and lacks provenance/sync helpers.

**Step 3: Keep the failing output as the implementation checklist**

Use the failures to drive the schema/service/controller changes below.

### Task 2: Introduce the flexible RBAC data model

**Files:**
- Modify: `C:\xampp\htdocs\jc\database\database.sql`
- Create: `C:\xampp\htdocs\jc\database\migrations\20260412000000_add_job_title_role_bundles_and_staff_role_sources.sql`

**Step 1: Write the failing schema expectation**

Define the target schema additions:
- `rbac_job_title_roles` join table
- provenance fields for staff role assignments or equivalent source tracking

**Step 2: Add the migration**

Create a migration that:
- adds a many-to-many job-title-role link
- adds source metadata for title-derived versus manual staff role assignments
- preserves compatibility with current tenant RBAC records

**Step 3: Update the canonical schema dump**

Reflect the new structures in `database.sql` so rebuilds and local verification stay aligned.

### Task 3: Extend the RBAC service for effective access and sync

**Files:**
- Modify: `C:\xampp\htdocs\jc\app\Services\RbacService.php`

**Step 1: Write the failing behavior checks**

Cover service methods for:
- fetching job titles with multiple linked roles
- getting staff effective roles grouped by source
- applying job-title bundles to staff
- syncing updated job-title bundles to existing staff

**Step 2: Implement the minimal service methods**

Add helpers to:
- read/write job-title role bundles
- assign staff roles with provenance
- preserve manual roles during sync
- compute effective permission sets consistently

**Step 3: Run the regression script again**

Expected: some failures remain in controller/UI paths, but service-level checks move closer to green.

### Task 4: Update the RBAC API for flexible job-title and staff flows

**Files:**
- Modify: `C:\xampp\htdocs\jc\app\Controllers\Api\RbacController.php`

**Step 1: Write the failing API expectations**

Define the target payload behavior:
- create/update job title with multiple `role_ids`
- create/edit staff with selected job title plus editable manual roles
- optional `apply_to_existing_staff` sync path

**Step 2: Implement minimal controller changes**

Update the API to:
- accept multiple roles per title
- return title-linked roles and staff effective-role breakdowns
- support bulk syncing existing staff when requested

**Step 3: Re-run the regression script**

Expected: API-related failures pass while UI/auth mismatches remain.

### Task 5: Fix authorization and landing-page consistency

**Files:**
- Modify: `C:\xampp\htdocs\jc\app\Controllers\AuthController.php`
- Modify: `C:\xampp\htdocs\jc\app\Middleware\RbacGuard.php`
- Modify: `C:\xampp\htdocs\jc\includes\rbac.php`
- Modify: `C:\xampp\htdocs\jc\includes\admin_auth.php`
- Modify: `C:\xampp\htdocs\jc\config\rbac_access_mappings.php`
- Modify: `C:\xampp\htdocs\jc\assets\js\rbac-client.js`

**Step 1: Write the failing consistency checks**

Verify that:
- landing routes resolve from effective permissions
- route guards and sidebar gates use the same permission model
- admin/staff access no longer depends on mismatched legacy-only checks

**Step 2: Implement the minimal consistency fix**

Unify effective permission resolution so:
- login redirect
- middleware
- helper functions
- client-side visibility

all read from the same RBAC access model.

**Step 3: Run the regression script again**

Expected: landing and gating checks pass.

### Task 6: Rebuild the RBAC admin workspace UX

**Files:**
- Modify: `C:\xampp\htdocs\jc\views\admin\settings_roles.php`
- Modify: `C:\xampp\htdocs\jc\app\Controllers\RbacController.php`

**Step 1: Write the failing UX/behavior checklist**

Capture the new workspace requirements:
- roles stay independent
- job titles can bundle many roles
- staff forms preload title roles and remain editable
- job-title edits support save-only and save-and-apply flows

**Step 2: Implement the minimal UI changes**

Update the RBAC page to show a connected workspace with:
- roles management
- job title bundle management
- staff access editing with title-derived versus manual roles
- explicit sync action for existing staff

**Step 3: Keep the workflow understandable**

Add labels, badges, and helper copy so admins can tell:
- where access came from
- what will be synced
- what stays manual

### Task 7: Verify the full flow

**Files:**
- Test: `C:\xampp\htdocs\jc\scripts\test_rbac_flexible_flow.php`
- Test: touched controllers, services, views, and migration files

**Step 1: Run the regression script**

Run: `C:\xampp\php\php.exe C:\xampp\htdocs\jc\scripts\test_rbac_flexible_flow.php`

Expected: PASS

**Step 2: Run PHP syntax checks**

Run `C:\xampp\php\php.exe -l` for every touched PHP file.

**Step 3: Verify the happy paths manually**

Confirm:
- create role
- create job title with multiple roles
- create staff from a job title with editable roles
- update job title and apply changes to existing staff
- log in as affected staff and confirm landing/navigation match permissions

**Step 4: Record residual risks**

Document any legacy modules that still require a follow-up move away from coarse system-role gates.
