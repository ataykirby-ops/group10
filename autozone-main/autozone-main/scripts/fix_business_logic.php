<?php
/**
 * Migration: Create missing RBAC database functions and seed essential data.
 * 
 * Run: C:\xampp\php\php.exe scripts/fix_business_logic.php
 */

require_once __DIR__ . '/../config/app.php';

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$errors = [];
$successes = [];

// ─── 1. Create rbac_has_permission function ────────────────────────────
try {
    $pdo->exec("DROP FUNCTION IF EXISTS rbac_has_permission");
    $pdo->exec("
        CREATE FUNCTION rbac_has_permission(p_staff_id INT, p_permission_key VARCHAR(100))
        RETURNS TINYINT(1)
        DETERMINISTIC
        READS SQL DATA
        BEGIN
            DECLARE has_perm INT DEFAULT 0;

            SELECT COUNT(*) INTO has_perm
            FROM rbac_user_roles ur
            JOIN rbac_role_permissions rp ON rp.role_id = ur.role_id
            JOIN rbac_permissions p ON p.id = rp.permission_id
            WHERE ur.staff_id = p_staff_id
              AND p.permission_key = p_permission_key
            LIMIT 1;

            RETURN IF(has_perm > 0, 1, 0);
        END
    ");
    $successes[] = 'Created function: rbac_has_permission';
} catch (PDOException $e) {
    $errors[] = 'rbac_has_permission: ' . $e->getMessage();
}

// ─── 2. Create rbac_user_has_roles function ────────────────────────────
try {
    $pdo->exec("DROP FUNCTION IF EXISTS rbac_user_has_roles");
    $pdo->exec("
        CREATE FUNCTION rbac_user_has_roles(p_staff_id INT)
        RETURNS TINYINT(1)
        DETERMINISTIC
        READS SQL DATA
        BEGIN
            DECLARE role_count INT DEFAULT 0;

            SELECT COUNT(*) INTO role_count
            FROM rbac_user_roles
            WHERE staff_id = p_staff_id
            LIMIT 1;

            RETURN IF(role_count > 0, 1, 0);
        END
    ");
    $successes[] = 'Created function: rbac_user_has_roles';
} catch (PDOException $e) {
    $errors[] = 'rbac_user_has_roles: ' . $e->getMessage();
}

// ─── 3. Seed shop_services (link shops to auto_services) ───────────────
try {
    $existingCount = (int) $pdo->query('SELECT COUNT(*) FROM shop_services')->fetchColumn();
    if ($existingCount === 0) {
        $shops = $pdo->query('SELECT id FROM shops WHERE status = "active"')->fetchAll(PDO::FETCH_COLUMN);
        $services = $pdo->query('SELECT id, price FROM auto_services WHERE status = "available"')->fetchAll();

        $insertStmt = $pdo->prepare(
            'INSERT IGNORE INTO shop_services (shop_id, service_id, is_available, custom_price, supports_home_service, home_service_fee)
             VALUES (:shop_id, :service_id, 1, :custom_price, :supports_home, :home_fee)'
        );

        $count = 0;
        foreach ($shops as $shopId) {
            foreach ($services as $svc) {
                $supportsHome = rand(0, 1);
                $insertStmt->execute([
                    ':shop_id' => $shopId,
                    ':service_id' => $svc['id'],
                    ':custom_price' => $svc['price'],
                    ':supports_home' => $supportsHome,
                    ':home_fee' => $supportsHome ? round($svc['price'] * 0.15, 2) : 0,
                ]);
                $count++;
            }
        }
        $successes[] = "Seeded shop_services: $count links";
    } else {
        $successes[] = "shop_services already has $existingCount rows, skipping seed";
    }
} catch (PDOException $e) {
    $errors[] = 'shop_services seed: ' . $e->getMessage();
}

// ─── 4. Seed missing employee records for admin users ──────────────────
try {
    // Find users that are staff/manager/admin but have no employee record
    $usersWithoutEmployee = $pdo->query("
        SELECT u.id, u.full_name, u.email, u.role, u.tenant_id
        FROM users u
        LEFT JOIN employees e ON e.user_id = u.id
        WHERE e.id IS NULL AND u.role IN ('admin', 'manager', 'staff', 'owner')
    ")->fetchAll();

    $empStmt = $pdo->prepare("
        INSERT INTO employees (user_id, tenant_id, first_name, last_name, job_title, role, status)
        VALUES (:user_id, :tenant_id, :first_name, :last_name, :job_title, :role, 'active')
    ");

    $empCount = 0;
    foreach ($usersWithoutEmployee as $user) {
        $nameParts = explode(' ', trim($user['full_name']), 2);
        $firstName = $nameParts[0];
        $lastName = $nameParts[1] ?? '';

        $roleTitles = [
            'admin' => 'System Administrator',
            'owner' => 'Owner',
            'manager' => 'Operations Manager',
            'staff' => 'Front Desk Staff',
        ];

        $empStmt->execute([
            ':user_id' => $user['id'],
            ':tenant_id' => $user['tenant_id'],
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':job_title' => $roleTitles[$user['role']] ?? 'Staff',
            ':role' => $user['role'],
        ]);
        $empCount++;
    }

    if ($empCount > 0) {
        $successes[] = "Created $empCount missing employee records";
    } else {
        $successes[] = 'All users already have employee records';
    }
} catch (PDOException $e) {
    $errors[] = 'employee seed: ' . $e->getMessage();
}

// ─── 5. Ensure RBAC roles and permissions exist ────────────────────────
try {
    $roleCount = (int) $pdo->query('SELECT COUNT(*) FROM rbac_roles WHERE tenant_id = 1')->fetchColumn();
    if ($roleCount === 0) {
        // Create default roles
        $roles = [
            ['Manager', 'Full access to all modules', 1],
            ['Staff', 'Basic operational access', 0],
            ['Inventory Clerk', 'Inventory management access', 0],
            ['Accountant', 'Accounting and finance access', 0],
        ];

        $roleStmt = $pdo->prepare(
            'INSERT INTO rbac_roles (id, tenant_id, name, description, is_system)
             VALUES (UUID(), 1, :name, :description, :is_system)'
        );

        foreach ($roles as [$name, $desc, $isSystem]) {
            $roleStmt->execute([':name' => $name, ':description' => $desc, ':is_system' => $isSystem]);
        }

        $successes[] = 'Created ' . count($roles) . ' default RBAC roles';
    } else {
        $successes[] = "RBAC roles already exist ($roleCount)";
    }
} catch (PDOException $e) {
    $errors[] = 'RBAC role seed: ' . $e->getMessage();
}

// ─── 6. Ensure RBAC modules and permissions are populated ──────────────
try {
    $moduleCount = (int) $pdo->query('SELECT COUNT(*) FROM rbac_modules')->fetchColumn();
    if ($moduleCount === 0) {
        $modules = [
            ['dashboard', 'Dashboard', 'fas fa-tachometer-alt', 1],
            ['orders', 'Orders', 'fas fa-shopping-cart', 2],
            ['inventory', 'Inventory', 'fas fa-boxes', 3],
            ['services', 'Services & Bookings', 'fas fa-wrench', 4],
            ['customers', 'Customers', 'fas fa-users', 5],
            ['accounting', 'Accounting', 'fas fa-calculator', 6],
            ['hr', 'Human Resources', 'fas fa-id-badge', 7],
            ['crm', 'CRM', 'fas fa-handshake', 8],
            ['procurement', 'Procurement', 'fas fa-truck', 9],
            ['reports', 'Reports & DSS', 'fas fa-chart-line', 10],
            ['settings', 'Settings', 'fas fa-cog', 11],
        ];

        $modStmt = $pdo->prepare(
            'INSERT INTO rbac_modules (slug, name, icon, sort_order, is_active) VALUES (:slug, :name, :icon, :sort, 1)'
        );

        foreach ($modules as [$slug, $name, $icon, $sort]) {
            $modStmt->execute([':slug' => $slug, ':name' => $name, ':icon' => $icon, ':sort' => $sort]);
        }
        $successes[] = 'Created ' . count($modules) . ' RBAC modules';

        // Create standard permissions for each module
        $actions = ['view', 'nav', 'create', 'edit', 'delete'];
        $permStmt = $pdo->prepare(
            'INSERT INTO rbac_permissions (module_id, action, permission_key, description)
             VALUES (:module_id, :action, :perm_key, :description)'
        );

        $allModules = $pdo->query('SELECT id, slug FROM rbac_modules ORDER BY sort_order')->fetchAll();
        $permCount = 0;
        foreach ($allModules as $mod) {
            foreach ($actions as $action) {
                $permKey = $mod['slug'] . '.' . $action;
                $description = ucfirst($action) . ' ' . $mod['slug'];
                $permStmt->execute([
                    ':module_id' => $mod['id'],
                    ':action' => $action,
                    ':perm_key' => $permKey,
                    ':description' => $description,
                ]);
                $permCount++;
            }
        }
        $successes[] = "Created $permCount RBAC permissions";

        // Assign all permissions to Manager role
        $managerRole = $pdo->query("SELECT id FROM rbac_roles WHERE name = 'Manager' AND tenant_id = 1 LIMIT 1")->fetch();
        if ($managerRole) {
            $allPerms = $pdo->query('SELECT id FROM rbac_permissions')->fetchAll(PDO::FETCH_COLUMN);
            $assignStmt = $pdo->prepare(
                'INSERT IGNORE INTO rbac_role_permissions (role_id, permission_id) VALUES (:role_id, :perm_id)'
            );
            foreach ($allPerms as $permId) {
                $assignStmt->execute([':role_id' => $managerRole['id'], ':perm_id' => $permId]);
            }
            $successes[] = 'Assigned all permissions to Manager role';
        }
    } else {
        $successes[] = "RBAC modules already exist ($moduleCount)";
    }
} catch (PDOException $e) {
    $errors[] = 'RBAC module/permission seed: ' . $e->getMessage();
}

// ─── 7. Assign RBAC roles to employees ─────────────────────────────────
try {
    $unassigned = $pdo->query("
        SELECT e.id AS staff_id, e.tenant_id, u.role AS system_role
        FROM employees e
        JOIN users u ON u.id = e.user_id
        LEFT JOIN rbac_user_roles ur ON ur.staff_id = e.id
        WHERE ur.id IS NULL
    ")->fetchAll();

    if (!empty($unassigned)) {
        $roleMap = [];
        $rolesResult = $pdo->query("SELECT id, name FROM rbac_roles WHERE tenant_id = 1")->fetchAll();
        foreach ($rolesResult as $r) {
            $roleMap[strtolower($r['name'])] = $r['id'];
        }

        $assignStmt = $pdo->prepare(
            'INSERT IGNORE INTO rbac_user_roles (id, tenant_id, staff_id, role_id, assigned_at, updated_at)
             VALUES (UUID(), :tenant_id, :staff_id, :role_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
        );

        $assigned = 0;
        foreach ($unassigned as $emp) {
            $targetRole = null;
            switch ($emp['system_role']) {
                case 'admin':
                case 'owner':
                case 'manager':
                    $targetRole = $roleMap['manager'] ?? null;
                    break;
                case 'staff':
                    $targetRole = $roleMap['staff'] ?? null;
                    break;
            }

            if ($targetRole) {
                $assignStmt->execute([
                    ':tenant_id' => $emp['tenant_id'],
                    ':staff_id' => $emp['staff_id'],
                    ':role_id' => $targetRole,
                ]);
                $assigned++;
            }
        }
        $successes[] = "Assigned RBAC roles to $assigned employees";
    } else {
        $successes[] = 'All employees already have RBAC role assignments';
    }
} catch (PDOException $e) {
    $errors[] = 'RBAC role assignment: ' . $e->getMessage();
}

// ─── Output results ────────────────────────────────────────────────────
echo "\n=== BUSINESS LOGIC FIX RESULTS ===\n\n";

if (!empty($successes)) {
    echo "SUCCESSES:\n";
    foreach ($successes as $s) {
        echo "  [OK] $s\n";
    }
}

if (!empty($errors)) {
    echo "\nERRORS:\n";
    foreach ($errors as $e) {
        echo "  [FAIL] $e\n";
    }
}

echo "\nDone.\n";
