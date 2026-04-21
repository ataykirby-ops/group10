# RBAC View-Manage-Approve Warning Enforcement Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Enforce canonical `can view`, `can manage`, and `can approve` behavior across admin flows, and replace blocked manage/approve controls with natural warning messages instead of leaving controls clickable or only visually disabled.

**Architecture:** Apply enforcement in three layers: (1) backend guards as source-of-truth (`*.view` for read routes, `*.manage` for mutation routes, `*.approve` for approval routes), (2) shared PHP helper utilities to emit consistent gate attributes and warning copy, and (3) client-side RBAC gate support for a new `replace` mode that swaps blocked controls with warning text. Roll out UI attributes in batches (admin MVC views first, legacy admin pages second), then verify with lightweight regression scripts.

**Tech Stack:** PHP 7.4+, existing RBAC helpers/services, vanilla JS in `assets/js/rbac-client.js`, Vite (`pnpm build`), repository script-style regression tests in `scripts/*.php` and `scripts/*.js`.

---

### Task 1: Add Client Replace-Mode Permission Gate

**Files:**
- Create: `scripts/test_rbac_permission_replace_mode.js`
- Modify: `assets/js/rbac-client.js`
- Test: `scripts/test_rbac_permission_replace_mode.js`

**Step 1: Write the failing test**

```js
const assert = require('node:assert/strict');

function createFakeElement(tagName, attrs = {}) {
  const node = {
    tagName: String(tagName || 'div').toUpperCase(),
    attrs: { ...attrs },
    style: { display: '' },
    dataset: {},
    classList: {
      _set: new Set(),
      add(v) { this._set.add(v); },
      remove(v) { this._set.delete(v); },
      contains(v) { return this._set.has(v); },
    },
    children: [],
    parentNode: null,
    getAttribute(name) { return this.attrs[name] ?? null; },
    setAttribute(name, value) { this.attrs[name] = String(value); },
    removeAttribute(name) { delete this.attrs[name]; },
    insertAdjacentElement(_pos, el) {
      el.parentNode = this.parentNode;
      if (this.parentNode) {
        this.parentNode.children.push(el);
      }
    },
    addEventListener() {},
    removeEventListener() {},
  };
  return node;
}

async function main() {
  let domReadyHandler = null;

  const host = { children: [] };
  const gatedBtn = createFakeElement('button', {
    'data-permission': 'crm.manage',
    'data-permission-mode': 'replace',
    'data-permission-message': 'You can view CRM, but you need Manage access to modify leads.',
  });
  gatedBtn.parentNode = host;

  global.window = {
    APP_SESSION_ROLE: 'staff',
    APP_BASE_URL: 'http://localhost/jc',
  };

  global.document = {
    head: { appendChild() {} },
    getElementById() { return null; },
    createElement(tag) {
      return createFakeElement(tag, {});
    },
    querySelectorAll(selector) {
      if (selector.includes('[data-permission]')) {
        return [gatedBtn];
      }
      return [];
    },
    addEventListener(event, handler) {
      if (event === 'DOMContentLoaded') {
        domReadyHandler = handler;
      }
    },
  };

  global.fetch = async () => ({
    ok: true,
    async json() {
      return {
        isOwner: false,
        isRbacActive: true,
        permissions: ['crm.view'],
      };
    },
  });

  global.setInterval = () => 1;
  global.clearInterval = () => {};

  require('../assets/js/rbac-client.js');
  await domReadyHandler();
  await new Promise((resolve) => setImmediate(resolve));

  assert.equal(gatedBtn.style.display, 'none', 'Blocked replace-mode control must be hidden');
  const helperExists = host.children.some((el) => {
    return (el.textContent || '').includes('need Manage access');
  });
  assert.equal(helperExists, true, 'Blocked replace-mode control must render warning helper text');

  console.log('RBAC replace-mode client test passed.');
}

main().catch((error) => {
  console.error(error.message || error);
  process.exit(1);
});
```

**Step 2: Run test to verify it fails**

Run: `node scripts/test_rbac_permission_replace_mode.js`  
Expected: FAIL because `replace` mode is not implemented in `evaluatePermissionGate` yet.

**Step 3: Write minimal implementation**

```js
// assets/js/rbac-client.js (minimal shape)
function clearPermissionReplaceState(element) {
  const replacementId = element.dataset.rbacReplacementId;
  if (!replacementId) {
    return;
  }
  const replacement = document.getElementById(replacementId);
  if (replacement && replacement.parentNode) {
    replacement.parentNode.removeChild(replacement);
  }
  element.dataset.rbacReplacementId = '';
}

function applyReplacePermissionState(element, message) {
  clearPermissionDisableState(element);

  element.style.display = 'none';

  if (!element.dataset.rbacReplacementId) {
    const replacement = document.createElement('div');
    const replacementId = 'rbac-replace-' + Math.random().toString(36).slice(2, 10);
    replacement.id = replacementId;
    replacement.className = RBAC_HELPER_CLASS;
    replacement.textContent = message;
    element.insertAdjacentElement('afterend', replacement);
    element.dataset.rbacReplacementId = replacementId;
  }
}

// in evaluatePermissionGate(...)
if (allowed) {
  element.style.display = '';
  clearPermissionDisableState(element);
  clearPermissionReplaceState(element);
  return;
}

if (mode === 'replace') {
  applyReplacePermissionState(element, denyMessage);
  return;
}
```

**Step 4: Run test to verify it passes**

Run: `node scripts/test_rbac_permission_replace_mode.js`  
Expected: PASS with `RBAC replace-mode client test passed.`

**Step 5: Commit**

```bash
git add scripts/test_rbac_permission_replace_mode.js assets/js/rbac-client.js
git commit -m "feat(rbac): add replace mode for blocked manage/approve controls"
```

---

### Task 2: Add Shared PHP Warning Message and Gate Attribute Helpers

**Files:**
- Create: `scripts/test_rbac_warning_helpers.php`
- Modify: `includes/rbac.php`
- Test: `scripts/test_rbac_warning_helpers.php`

**Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/rbac.php';

$manage = rbac_permission_warning_message('crm.manage');
$approve = rbac_permission_warning_message('hr.approve');
$view = rbac_permission_warning_message('crm.view');

if (strpos($manage, 'Manage') === false) {
    fwrite(STDERR, "Expected manage warning to mention Manage access.\n");
    exit(1);
}

if (strpos($approve, 'Approve') === false) {
    fwrite(STDERR, "Expected approve warning to mention Approve access.\n");
    exit(1);
}

if (strpos($view, 'view') === false && strpos($view, 'View') === false) {
    fwrite(STDERR, "Expected view warning to mention viewing access.\n");
    exit(1);
}

$attrs = rbac_gate_attrs('crm.manage', 'replace', 'Custom warning');
if (strpos($attrs, 'data-permission="crm.manage"') === false) {
    fwrite(STDERR, "Expected permission key in emitted attributes.\n");
    exit(1);
}
if (strpos($attrs, 'data-permission-mode="replace"') === false) {
    fwrite(STDERR, "Expected replace mode in emitted attributes.\n");
    exit(1);
}
if (strpos($attrs, 'data-permission-message="Custom warning"') === false) {
    fwrite(STDERR, "Expected custom message in emitted attributes.\n");
    exit(1);
}

fwrite(STDOUT, "RBAC warning helper test passed.\n");
```

**Step 2: Run test to verify it fails**

Run: `C:\xampp\php\php.exe scripts/test_rbac_warning_helpers.php`  
Expected: FAIL because helper functions do not exist yet.

**Step 3: Write minimal implementation**

```php
// includes/rbac.php
if (!function_exists('rbac_permission_warning_message')) {
    function rbac_permission_warning_message(string $permissionKey): string
    {
        $permissionKey = trim(strtolower($permissionKey));
        $action = '';
        $dot = strrpos($permissionKey, '.');
        if ($dot !== false) {
            $action = substr($permissionKey, $dot + 1);
        }

        if ($action === 'approve') {
            return 'You can view this section, but you need Approve access to complete this action.';
        }

        if ($action === 'manage') {
            return 'You can view this section, but you need Manage access to complete this action.';
        }

        return 'You do not have access to view this section.';
    }
}

if (!function_exists('rbac_gate_attrs')) {
    function rbac_gate_attrs(string $permissionKey, string $mode = 'replace', ?string $message = null): string
    {
        $permissionKey = trim($permissionKey);
        if ($permissionKey === '') {
            return '';
        }

        $safeKey = htmlspecialchars($permissionKey, ENT_QUOTES, 'UTF-8');
        $safeMode = htmlspecialchars($mode, ENT_QUOTES, 'UTF-8');
        $safeMessage = htmlspecialchars($message ?? rbac_permission_warning_message($permissionKey), ENT_QUOTES, 'UTF-8');

        return sprintf(
            ' data-permission="%s" data-permission-mode="%s" data-permission-message="%s"',
            $safeKey,
            $safeMode,
            $safeMessage
        );
    }
}
```

**Step 4: Run test to verify it passes**

Run: `C:\xampp\php\php.exe scripts/test_rbac_warning_helpers.php`  
Expected: PASS with `RBAC warning helper test passed.`

**Step 5: Commit**

```bash
git add scripts/test_rbac_warning_helpers.php includes/rbac.php
git commit -m "feat(rbac): add shared warning copy and gate attribute helpers"
```

---

### Task 3: Enforce Manage/Approve on Mutation Backends

**Files:**
- Create: `scripts/test_manage_approve_backend_guards.php`
- Modify: `app/Controllers/CrmController.php`
- Modify: `app/Controllers/Api/BookingController.php`
- Modify: `app/Controllers/Api/OrderController.php`
- Modify: `app/Controllers/RbacController.php`
- Modify: `app/Controllers/Api/RbacController.php`
- Modify: `legacy_modules/modules/admin_employee_actions.php`
- Modify: `legacy_modules/modules/accounting_actions.php`
- Modify: `legacy_modules/modules/crm_actions.php`
- Modify: `legacy_modules/modules/hr_actions.php`
- Modify: `legacy_modules/modules/inventory_actions.php`
- Modify: `legacy_modules/modules/procurement_actions.php`
- Test: `scripts/test_manage_approve_backend_guards.php`

**Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$checks = [
    [
        'path' => $root . '/app/Controllers/CrmController.php',
        'needles' => ['crm.manage'],
        'label' => 'CRM mutations require crm.manage',
    ],
    [
        'path' => $root . '/app/Controllers/Api/BookingController.php',
        'needles' => ['services.manage'],
        'label' => 'Booking status updates require services.manage',
    ],
    [
        'path' => $root . '/app/Controllers/Api/OrderController.php',
        'needles' => ['orders.manage'],
        'label' => 'Order status updates require orders.manage',
    ],
    [
        'path' => $root . '/legacy_modules/modules/hr_actions.php',
        'needles' => ['hr.approve'],
        'label' => 'HR leave decisions require hr.approve',
    ],
    [
        'path' => $root . '/legacy_modules/modules/procurement_actions.php',
        'needles' => ['procurement.manage', 'procurement.approve'],
        'label' => 'Procurement mutations require manage/approve split',
    ],
    [
        'path' => $root . '/legacy_modules/modules/inventory_actions.php',
        'needles' => ['inventory.approve'],
        'label' => 'Inventory request decisions require inventory.approve',
    ],
    [
        'path' => $root . '/legacy_modules/modules/accounting_actions.php',
        'needles' => ['accounting.manage'],
        'label' => 'Accounting mutations require accounting.manage',
    ],
    [
        'path' => $root . '/legacy_modules/modules/admin_employee_actions.php',
        'needles' => ['hr.manage'],
        'label' => 'Employee create/delete require hr.manage',
    ],
    [
        'path' => $root . '/app/Controllers/Api/RbacController.php',
        'needles' => ['settings.manage'],
        'label' => 'RBAC mutation APIs require settings.manage',
    ],
];

$failures = [];
foreach ($checks as $check) {
    $contents = @file_get_contents($check['path']);
    if ($contents === false) {
        $failures[] = $check['label'] . ' (missing file)';
        continue;
    }
    foreach ($check['needles'] as $needle) {
        if (strpos($contents, $needle) === false) {
            $failures[] = $check['label'] . ' missing `' . $needle . '`';
        }
    }
}

if ($failures !== []) {
    fwrite(STDERR, "Backend guard coverage failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "Backend manage/approve guard coverage passed.\n");
```

**Step 2: Run test to verify it fails**

Run: `C:\xampp\php\php.exe scripts/test_manage_approve_backend_guards.php`  
Expected: FAIL on current files still using `*.view` and/or `*.update` on mutations.

**Step 3: Write minimal implementation**

```php
// Example backend guard split (pattern to apply per file)
private function guardView(): void {
    require_manager_or_above('crm.view');
}

private function guardManage(): void {
    require_permission_key('crm.manage');
}

public function leads() {
    $this->guardView();
    // ...
}

public function createLead() {
    $this->guardManage();
    // ...
}

public function deleteLead() {
    $this->guardManage();
    // ...
}
```

```php
// Booking / Order API canonical update
RbacGuard::requirePermission('services.manage');
RbacGuard::requirePermission('orders.manage');
```

```php
// Legacy module actions
require_permission_key('hr.approve');
require_permission_key('inventory.approve');
require_permission_key('procurement.manage');
require_permission_key('procurement.approve');
require_permission_key('accounting.manage');
require_permission_key('hr.manage');
```

**Step 4: Run test to verify it passes**

Run: `C:\xampp\php\php.exe scripts/test_manage_approve_backend_guards.php`  
Expected: PASS with `Backend manage/approve guard coverage passed.`

**Step 5: Commit**

```bash
git add scripts/test_manage_approve_backend_guards.php app/Controllers/CrmController.php app/Controllers/Api/BookingController.php app/Controllers/Api/OrderController.php app/Controllers/RbacController.php app/Controllers/Api/RbacController.php legacy_modules/modules/admin_employee_actions.php legacy_modules/modules/accounting_actions.php legacy_modules/modules/crm_actions.php legacy_modules/modules/hr_actions.php legacy_modules/modules/inventory_actions.php legacy_modules/modules/procurement_actions.php
git commit -m "fix(rbac): enforce canonical manage and approve guards on mutations"
```

---

### Task 4: Gate Admin MVC Action Controls with Replace Warnings

**Files:**
- Create: `scripts/test_admin_manage_approve_ui_gates.php`
- Modify: `views/admin/bookings.php`
- Modify: `views/admin/crm_leads.php`
- Modify: `views/admin/crm_interactions.php`
- Modify: `views/admin/hr_employees.php`
- Modify: `views/admin/hr_leaves.php`
- Modify: `views/admin/procurement_orders.php`
- Modify: `views/admin/accounting_invoices.php`
- Modify: `views/admin/reviews_moderation.php`
- Modify: `views/admin/settings_roles.php`
- Test: `scripts/test_admin_manage_approve_ui_gates.php`

**Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$checks = [
    ['views/admin/bookings.php', ['services.manage', 'data-permission-mode="replace"']],
    ['views/admin/crm_leads.php', ['crm.manage', 'data-permission-mode="replace"']],
    ['views/admin/crm_interactions.php', ['crm.manage', 'data-permission-mode="replace"']],
    ['views/admin/hr_employees.php', ['hr.manage', 'data-permission-mode="replace"']],
    ['views/admin/hr_leaves.php', ['hr.approve', 'data-permission-mode="replace"']],
    ['views/admin/procurement_orders.php', ['procurement.manage', 'procurement.approve', 'data-permission-mode="replace"']],
    ['views/admin/accounting_invoices.php', ['accounting.manage', 'data-permission-mode="replace"']],
    ['views/admin/reviews_moderation.php', ['reviews.approve', 'data-permission-mode="replace"']],
    ['views/admin/settings_roles.php', ['settings.manage', 'data-permission-mode="replace"']],
];

$failures = [];
foreach ($checks as [$path, $needles]) {
    $full = $root . '/' . $path;
    $contents = @file_get_contents($full);
    if ($contents === false) {
        $failures[] = $path . ' missing';
        continue;
    }
    foreach ($needles as $needle) {
        if (strpos($contents, $needle) === false) {
            $failures[] = $path . ' missing `' . $needle . '`';
        }
    }
}

if ($failures) {
    fwrite(STDERR, "Admin UI gate coverage failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "Admin UI manage/approve gate coverage passed.\n");
```

**Step 2: Run test to verify it fails**

Run: `C:\xampp\php\php.exe scripts/test_admin_manage_approve_ui_gates.php`  
Expected: FAIL because these controls currently have missing/partial gate attributes.

**Step 3: Write minimal implementation**

```php
<!-- Example: convert any manage action control -->
<button
    type="submit"
    class="btn btn-primary"
    <?php echo rbac_gate_attrs('crm.manage', 'replace', 'You can view CRM, but you need Manage access to create or edit leads.'); ?>
>
    Create Lead
</button>
```

```php
<!-- Example: convert approval control -->
<button
    type="submit"
    class="btn btn-success btn-sm"
    <?php echo rbac_gate_attrs('hr.approve', 'replace', 'You can view leave requests, but you need Approve access to decide this request.'); ?>
>
    Approve
</button>
```

**Step 4: Run test to verify it passes**

Run: `C:\xampp\php\php.exe scripts/test_admin_manage_approve_ui_gates.php`  
Expected: PASS with `Admin UI manage/approve gate coverage passed.`

**Step 5: Commit**

```bash
git add scripts/test_admin_manage_approve_ui_gates.php views/admin/bookings.php views/admin/crm_leads.php views/admin/crm_interactions.php views/admin/hr_employees.php views/admin/hr_leaves.php views/admin/procurement_orders.php views/admin/accounting_invoices.php views/admin/reviews_moderation.php views/admin/settings_roles.php
git commit -m "feat(rbac-ui): replace blocked admin manage approve actions with warning messages"
```

---

### Task 5: Gate Legacy Admin Pages with Replace Warnings

**Files:**
- Create: `scripts/test_legacy_admin_manage_approve_ui_gates.php`
- Modify: `legacy_modules/admin_employees.php`
- Modify: `legacy_modules/crm_leads.php`
- Modify: `legacy_modules/hr_leaves.php`
- Modify: `legacy_modules/inventory_requests.php`
- Modify: `legacy_modules/invoices.php`
- Modify: `legacy_modules/procurement_orders.php`
- Test: `scripts/test_legacy_admin_manage_approve_ui_gates.php`

**Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$checks = [
    ['legacy_modules/admin_employees.php', ['hr.manage', 'data-permission-mode="replace"']],
    ['legacy_modules/crm_leads.php', ['crm.manage', 'data-permission-mode="replace"']],
    ['legacy_modules/hr_leaves.php', ['hr.approve', 'data-permission-mode="replace"']],
    ['legacy_modules/inventory_requests.php', ['inventory.approve', 'data-permission-mode="replace"']],
    ['legacy_modules/invoices.php', ['accounting.manage', 'data-permission-mode="replace"']],
    ['legacy_modules/procurement_orders.php', ['procurement.manage', 'procurement.approve', 'data-permission-mode="replace"']],
];

$failures = [];
foreach ($checks as [$path, $needles]) {
    $full = $root . '/' . $path;
    $contents = @file_get_contents($full);
    if ($contents === false) {
        $failures[] = $path . ' missing';
        continue;
    }
    foreach ($needles as $needle) {
        if (strpos($contents, $needle) === false) {
            $failures[] = $path . ' missing `' . $needle . '`';
        }
    }
}

if ($failures) {
    fwrite(STDERR, "Legacy admin UI gate coverage failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "Legacy admin UI manage/approve gate coverage passed.\n");
```

**Step 2: Run test to verify it fails**

Run: `C:\xampp\php\php.exe scripts/test_legacy_admin_manage_approve_ui_gates.php`  
Expected: FAIL because legacy admin pages currently have no canonical gate attributes.

**Step 3: Write minimal implementation**

```php
<!-- Example legacy module button conversion -->
<button
    type="submit"
    <?php echo rbac_gate_attrs('inventory.approve', 'replace', 'You can view stock requests, but you need Approve access to decide this request.'); ?>
>
    Approve
</button>
```

**Step 4: Run test to verify it passes**

Run: `C:\xampp\php\php.exe scripts/test_legacy_admin_manage_approve_ui_gates.php`  
Expected: PASS with `Legacy admin UI manage/approve gate coverage passed.`

**Step 5: Commit**

```bash
git add scripts/test_legacy_admin_manage_approve_ui_gates.php legacy_modules/admin_employees.php legacy_modules/crm_leads.php legacy_modules/hr_leaves.php legacy_modules/inventory_requests.php legacy_modules/invoices.php legacy_modules/procurement_orders.php
git commit -m "feat(rbac-ui): enforce replace warning gates in legacy admin pages"
```

---

### Task 6: Align View Access and Settings Navigation

**Files:**
- Create: `scripts/test_rbac_view_access_alignment.php`
- Modify: `includes/sidebar.php`
- Modify: `includes/admin_auth.php`
- Modify: `app/Controllers/RbacController.php`
- Modify: `config/rbac_access_mappings.php`
- Test: `scripts/test_rbac_view_access_alignment.php`

**Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$checks = [
    [
        'path' => $root . '/app/Controllers/RbacController.php',
        'needles' => ['settings.view'],
        'label' => 'Settings page route enforces settings.view',
    ],
    [
        'path' => $root . '/includes/sidebar.php',
        'needles' => ['settings.view', 'services.view'],
        'label' => 'Sidebar gates settings/bookings with canonical view keys',
    ],
    [
        'path' => $root . '/config/rbac_access_mappings.php',
        'needles' => ['/admin/bookings', 'services.view'],
        'label' => 'Route to permission mapping remains canonical',
    ],
];

$failures = [];
foreach ($checks as $check) {
    $contents = @file_get_contents($check['path']);
    if ($contents === false) {
        $failures[] = $check['label'] . ' (missing file)';
        continue;
    }
    foreach ($check['needles'] as $needle) {
        if (strpos($contents, $needle) === false) {
            $failures[] = $check['label'] . ' missing `' . $needle . '`';
        }
    }
}

if ($failures) {
    fwrite(STDERR, "View alignment checks failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "View access alignment checks passed.\n");
```

**Step 2: Run test to verify it fails**

Run: `C:\xampp\php\php.exe scripts/test_rbac_view_access_alignment.php`  
Expected: FAIL because settings and sidebar behavior are still tied to role-style checks in places.

**Step 3: Write minimal implementation**

```php
// app/Controllers/RbacController.php
require_manager_or_above('settings.view');
```

```php
// includes/sidebar.php (pattern)
$canViewSettings = function_exists('has_permission_key') ? has_permission_key('settings.view') : $isManagerLikeRole;
if ($canViewSettings) {
    // render Access Control nav item with settings.view gate attrs
}
```

```php
// bookings nav key alignment
$permissionAttr('services.view');
```

**Step 4: Run test to verify it passes**

Run: `C:\xampp\php\php.exe scripts/test_rbac_view_access_alignment.php`  
Expected: PASS with `View access alignment checks passed.`

**Step 5: Commit**

```bash
git add scripts/test_rbac_view_access_alignment.php includes/sidebar.php includes/admin_auth.php app/Controllers/RbacController.php config/rbac_access_mappings.php
git commit -m "fix(rbac): align view access mapping and settings navigation"
```

---

### Task 7: Full Regression, Build, and Release Verification

**Files:**
- Modify: `scripts/test_rbac_flexible_flow.php`
- Modify: `scripts/test_rbac_client_guard.js` (if needed for updated state contract)
- Test: `scripts/test_rbac_flexible_flow.php`
- Test: `scripts/test_rbac_warning_helpers.php`
- Test: `scripts/test_manage_approve_backend_guards.php`
- Test: `scripts/test_admin_manage_approve_ui_gates.php`
- Test: `scripts/test_legacy_admin_manage_approve_ui_gates.php`
- Test: `scripts/test_rbac_view_access_alignment.php`
- Test: `scripts/test_rbac_client_guard.js`
- Test: `scripts/test_rbac_permission_replace_mode.js`

**Step 1: Write the failing test update (if needed)**

```php
// scripts/test_rbac_flexible_flow.php
// add new needles to ensure canonical helper + replace-mode usage are persisted
'function rbac_permission_warning_message',
'function rbac_gate_attrs',
'data-permission-mode="replace"',
```

**Step 2: Run tests to verify at least one fails before final fixes**

Run:
- `C:\xampp\php\php.exe scripts/test_rbac_flexible_flow.php`
- `C:\xampp\php\php.exe scripts/test_rbac_warning_helpers.php`
- `C:\xampp\php\php.exe scripts/test_manage_approve_backend_guards.php`
- `C:\xampp\php\php.exe scripts/test_admin_manage_approve_ui_gates.php`
- `C:\xampp\php\php.exe scripts/test_legacy_admin_manage_approve_ui_gates.php`
- `C:\xampp\php\php.exe scripts/test_rbac_view_access_alignment.php`
- `node scripts/test_rbac_client_guard.js`
- `node scripts/test_rbac_permission_replace_mode.js`

Expected: one or more FAIL until all prior tasks are complete.

**Step 3: Write minimal final implementation adjustments**

```text
Make only targeted fixes needed to satisfy the failing regression(s):
- warning copy mismatches
- missing data-permission attributes in any remaining admin action control
- missing canonical manage/approve key in remaining mutation guard
```

**Step 4: Run full verification and build**

Run:
- `C:\xampp\php\php.exe scripts/test_rbac_flexible_flow.php`
- `C:\xampp\php\php.exe scripts/test_rbac_warning_helpers.php`
- `C:\xampp\php\php.exe scripts/test_manage_approve_backend_guards.php`
- `C:\xampp\php\php.exe scripts/test_admin_manage_approve_ui_gates.php`
- `C:\xampp\php\php.exe scripts/test_legacy_admin_manage_approve_ui_gates.php`
- `C:\xampp\php\php.exe scripts/test_rbac_view_access_alignment.php`
- `node scripts/test_rbac_client_guard.js`
- `node scripts/test_rbac_permission_replace_mode.js`
- `pnpm build`

Expected:
- All script tests PASS.
- Vite build succeeds and updates `public/build/.vite/manifest.json`.

**Step 5: Commit**

```bash
git add scripts/test_rbac_flexible_flow.php scripts/test_rbac_client_guard.js public/build/.vite/manifest.json public/build/assets/*
git commit -m "test(build): verify canonical view manage approve enforcement and warning replacement"
```

---

## Execution Notes

- Keep changes DRY and incremental. Prefer helper-driven attributes (`rbac_gate_attrs`) instead of one-off inline strings.
- Treat backend authorization as mandatory source-of-truth. UI replacement warnings are UX enhancements, not security controls.
- Use canonical keys (`*.view`, `*.manage`, `*.approve`) in new code; alias handling remains compatibility-only.
- Relevant skills: `@agent/skills/writing-plans`, `@superpowers:executing-plans`, `@superpowers:subagent-driven-development`.
