# Database Fresh Rebuild Guide

## Overview
This guide walks you through completely rebuilding the `cavite_auto_dss` database from scratch using the migration system. This process:
- Drops ALL existing tables
- Re-runs all 14 migrations in order
- Applies repeatable migrations
- Runs the seeder to populate initial data

## Prerequisites
- XAMPP with Apache and MySQL running
- PHP accessible via command line
- Project located at `c:\xampp\htdocs\jc`

---

## Step-by-Step Instructions

### Step 1: Verify XAMPP Services
1. Open XAMPP Control Panel
2. Ensure **Apache** is running (green)
3. Ensure **MySQL** is running (green)
4. If not running, click the **Start** button for each service

### Step 2: Open Command Prompt
1. Press `Win + R`
2. Type `cmd` and press Enter
3. Navigate to project directory:
   ```cmd
   cd c:\xampp\htdocs\jc
   ```

### Step 3: Verify Database Connection (Optional)
Check if the database exists and is accessible:
```cmd
C:\xampp\mysql\bin\mysql.exe -u root -e "SHOW DATABASES LIKE 'cavite_auto_dss';"
```
You should see `cavite_auto_dss` in the output.

### Step 4: Run Fresh Database Rebuild
Execute the migration command:
```cmd
C:\xampp\php\php.exe migrate.php fresh --seed
```

### Step 5: Monitor the Output
You'll see output like this:
```
[INFO]  === Fresh Database: Dropping All Tables ===
[INFO]  DROPPED: app_business_events
[INFO]  DROPPED: users
... (46 tables total)
[INFO]  Dropped 46 table(s).

[INFO]  === Running Database Migrations ===
[INFO]  RUN: 20260315000000_initial_schema.sql
[INFO]  OK: 20260315000000_initial_schema.sql (554ms)
[INFO]  APPLIED: 20260315000000_initial_schema.sql
... (14 migrations total)

[INFO]  RUN: R__legacy_customer_schema_support.sql
[INFO]  OK: R__legacy_customer_schema_support.sql (1ms)
[INFO]  DONE: Versioned applied 14, repeatable applied/re-applied 1

[INFO]  === Running Seeder ===
<h1>Seeding Database...</h1>
<pre>
Cleared table: rbac_user_roles
Cleared table: users
... (cleared all tables)
--- Applying Schema Fixes ---
Default tenant seeded
Users seeded (admin/password123)
Shops seeded
Suppliers seeded
Customers seeded
Supplies seeded
Services Catalog seeded
Orders seeded
Service History seeded
Pending Orders seeded (2 items)
Today's Jobs seeded (2 items)
</pre>
[INFO]  SEED: completed.
```

### Step 6: Verify Success
The process is complete when you see:
- `[INFO]  SEED: completed.`
- No error messages
- Exit code: 0

---

## What Gets Created

### Tables (46 total)
Core tables: users, customers, shops, suppliers, orders, bookings, etc.
RBAC tables: rbac_roles, rbac_permissions, rbac_user_roles, etc.
Integration tables: shopping_cart, notifications, audit_logs, etc.

### Seed Data
- **Default tenant** for multi-tenant support
- **Admin user**: username `admin`, password `password123`
- **Sample shops** in Cavite
- **Sample suppliers**
- **Sample customers**
- **Supplies inventory**
- **Services catalog**
- **Sample orders** (2 pending items)
- **Today's jobs** (2 items)

---

## Troubleshooting

### Common Issues

#### 1. "Database connection failed"
**Solution**: Ensure MySQL is running in XAMPP Control Panel

#### 2. "Access denied for user 'root'@'localhost'"
**Solution**: Check if MySQL has a password set. Update `.env` file:
```env
DB_PASS=your_mysql_password
```

#### 3. "Permission denied" running PHP
**Solution**: Run Command Prompt as Administrator:
- Right-click Command Prompt
- Select "Run as administrator"

#### 4. Migration fails partway through
**Solution**: Run the fresh command again - it will restart from scratch

#### 5. Session warnings (harmless)
You may see warnings about `session_set_cookie_params()` - these are harmless and occur because the seeder runs via CLI. They don't affect functionality.

### Verification Commands
After completion, verify the database:

```cmd
# Check database exists
C:\xampp\mysql\bin\mysql.exe -u root -e "USE cavite_auto_dss; SHOW TABLES;"

# Check admin user exists
C:\xampp\mysql\bin\mysql.exe -u root cavite_auto_dss -e "SELECT username FROM users WHERE role = 'admin';"
```

---

## Alternative Methods

### Method 1: Browser Interface
You can also run migrations via browser:
```
http://localhost/jc/migrate.php?action=fresh&seed=1
```

### Method 2: Status Check First
To see current migration status before rebuilding:
```cmd
C:\xampp\php\php.exe migrate.php status
```

### Method 3: Apply Pending Only
If you want to keep existing data and only apply new migrations:
```cmd
C:\xampp\php\php.exe migrate.php up --seed
```

---

## After Completion

1. **Login**: Go to `http://localhost/jc/views/auth/unified_login.php`
2. **Credentials**: Use `admin` / `password123`
3. **Verify**: Check that all modules work correctly

---

## Quick Reference

```cmd
# Navigate to project
cd c:\xampp\htdocs\jc

# Fresh rebuild with seed
C:\xampp\php\php.exe migrate.php fresh --seed

# Status check
C:\xampp\php\php.exe migrate.php status

# Apply pending only
C:\xampp\php\php.exe migrate.php up --seed
```

---

**Note**: The fresh process is destructive - it will delete ALL existing data. Use with caution in production environments.
