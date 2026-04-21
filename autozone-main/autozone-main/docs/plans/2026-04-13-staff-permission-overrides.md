# Staff Permission Overrides Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add tenant-aware staff-specific permission overrides on top of reusable roles and job-title bundles so access can be controlled by both templates and individual exceptions.

**Architecture:** Keep roles and job titles as reusable RBAC templates, then add a dedicated direct-override layer for individual staff. Centralize effective permission resolution in `RbacService` so route guards, sidebar visibility, and future staff permission editors all read the same merged access model.

**Tech Stack:** PHP 7.4+/8.x, MySQL, PDO, MVC controllers, legacy PHP helpers, XAMPP PHP CLI

---

### Task 1: Add a failing regression for staff-specific override logic

**Files:**
- Modify: `C:\xampp\htdocs\jc\scripts\test_rbac_flexible_flow.php`

**Step 1: Extend the regression script**

Add checks for:

- a migration that creates a direct staff permission override table
- canonical schema support for that table
- RBAC service methods for direct override save/read
- API controller support for reading and updating staff permission overrides

**Step 2: Run the regression to verify it fails**

Run: `C:\xampp\php\php.exe C:\xampp\htdocs\jc\scripts\test_rbac_flexible_flow.php`

Expected: FAIL because override storage and staff-override APIs do not exist yet.

### Task 2: Add the override data model

**Files:**
- Create: `C:\xampp\htdocs\jc\database\migrations\20260413000000_add_staff_permission_overrides.sql`
- Modify: `C:\xampp\htdocs\jc\database\database.sql`

**Step 1: Add the migration**

Create a migration that:

- creates `rbac_user_permission_overrides`
- stores `tenant_id`, `staff_id`, `permission_id`, `effect`
- adds unique protection for one override per staff/permission
- adds foreign keys to tenants, employees, permissions, and assigning user

**Step 2: Update canonical schema**

Reflect the new table in `database.sql`.

**Step 3: Re-run the regression**

Expected: schema-related failures move to green while service/API failures remain.

### Task 3: Extend the RBAC service to merge role access with direct overrides

**Files:**
- Modify: `C:\xampp\htdocs\jc\app\Services\RbacService.php`

**Step 1: Add failing method expectations**

The service should expose helpers for:

- reading staff direct permission overrides
- saving a full override set
- computing effective permissions from roles plus overrides

**Step 2: Implement the minimal service changes**

Add methods such as:

- `getRoleBasedPermissionsForStaffId(...)`
- `getStaffPermissionOverrides(...)`
- `saveStaffPermissionOverrides(...)`
- any helper needed to merge `allow` and `deny`

Update existing effective permission resolution so:

- role-based permissions are the baseline
- denied permissions are removed
- allowed permissions are added

**Step 3: Ensure compatibility**

Keep owner/admin shortcuts working.

Keep job-title sync and manual role assignment logic intact.

### Task 4: Add API support for staff permission override logic

**Files:**
- Modify: `C:\xampp\htdocs\jc\app\Controllers\Api\RbacController.php`
- Modify: `C:\xampp\htdocs\jc\routes\web.php`

**Step 1: Add read/update endpoints**

Add API actions for:

- `staffPermissionOverrides`
- `updateStaffPermissionOverrides`

They should:

- validate tenant ownership/manager access
- fetch the staff member in the tenant
- return role-based, direct allow, direct deny, and final effective permissions
- save a complete allow/deny set in one request

**Step 2: Optionally accept overrides during create staff**

Support payload keys for direct overrides during `create_staff` so the logic is ready for later UI wiring.

**Step 3: Re-run the regression**

Expected: controller-related failures go green.

### Task 5: Verify permission checks use the merged model

**Files:**
- Modify: `C:\xampp\htdocs\jc\app\Services\RbacService.php`
- Verify: `C:\xampp\htdocs\jc\app\Middleware\RbacGuard.php`
- Verify: `C:\xampp\htdocs\jc\includes\rbac.php`
- Verify: `C:\xampp\htdocs\jc\app\Controllers\AuthController.php`

**Step 1: Confirm merged checks**

Make sure:

- `userHasPermissionByUserId`
- landing-route resolution
- middleware checks
- helper checks

all consume the merged effective permission set.

**Step 2: Keep direct overrides higher-priority than role templates**

Direct denies must beat role grants.

Direct allows must add capability even if no role grants it.

### Task 6: Verify the implementation

**Files:**
- Test: `C:\xampp\htdocs\jc\scripts\test_rbac_flexible_flow.php`
- Test: touched PHP files

**Step 1: Run the regression**

Run: `C:\xampp\php\php.exe C:\xampp\htdocs\jc\scripts\test_rbac_flexible_flow.php`

Expected: PASS

**Step 2: Lint touched PHP files**

Run `C:\xampp\php\php.exe -l` for:

- `app/Services/RbacService.php`
- `app/Controllers/Api/RbacController.php`
- `routes/web.php`
- any additional touched PHP files

**Step 3: Record residual risk**

If the direct-override UI is not added in this task, note that the logic is in place and the current Access Control screen can be wired to it in a follow-up without changing the permission model.
