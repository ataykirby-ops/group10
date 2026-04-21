# Database Setup (New Computer)

This guide explains how to initialize the database schema for this project on a new machine using the built-in PHP migrator.

## What this does

- Creates the database (if it does not exist)
- Runs all pending versioned migrations in order
- Runs repeatable migrations when needed
- Prevents duplicate migration execution using the `schema_migrations` table
- Optionally runs seed data

## Prerequisites

- Project files copied to the new computer
- MySQL or MariaDB running (for example via XAMPP)
- PHP available (XAMPP PHP is supported by the command wrapper)

## 1) Configure database credentials

Edit `config/app.php` and verify these constants:

- `DB_HOST`
- `DB_USER`
- `DB_PASS`
- `DB_NAME`
- `DB_CHARSET`

## 2) Open terminal in project root

Example path:

`C:\xampp\htdocs\jc`

## 3) Choose setup method on the new computer

### Option A: Import the current database snapshot

If you want the new computer to start from the exact current database state, import:

- `database/database/cavite_autos_dss.sql`

Example with XAMPP MySQL:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root cavite_auto_dss < database\database\cavite_autos_dss.sql
```

Notes:

- This snapshot includes the current schema and data from the live database.
- It also includes the `schema_migrations` table, so future migration runs stay in sync.

After import, verify with:

```powershell
.\run_migrations.cmd --no-pause status
```

Expected result:

- Pending versioned migrations: 0
- Changed versioned migrations (invalid): 0

### Option B: Build the database from migrations

Use this if you want the schema created strictly from migration files.

## 4) Run migrations (one command)

In PowerShell:

```powershell
.\run_migrations.cmd
```

This command runs `migrate.php up` and applies only pending migrations.

## Optional commands

### Run migrations with seed data

```powershell
.\run_migrations.cmd --seed
```

### Check migration status

```powershell
C:\xampp\php\php.exe migrate.php status
```

### Run in browser

Open:

`http://localhost/jc/migrate.php?action=up`

Optional seed in browser:

`http://localhost/jc/migrate.php?action=up&seed=1`

## Rollback support

Rollback is supported for versioned migrations that have a matching rollback file:

- Migration: `YYYYMMDDHHMMSS_name.sql`
- Rollback: `YYYYMMDDHHMMSS_name.down.sql`

Rollback command:

```powershell
C:\xampp\php\php.exe migrate.php rollback --steps=1
```

## Verification checklist

After setup, run:

```powershell
C:\xampp\php\php.exe migrate.php status
```

Expected result:

- Pending versioned migrations: 0
- Changed versioned migrations (invalid): 0

## Troubleshooting

### `php` command not found

Use the wrapper command:

```powershell
.\run_migrations.cmd
```

It auto-detects common XAMPP PHP paths before falling back to `php` in PATH.

### Access denied / cannot connect to database

- Confirm MySQL service is running
- Re-check DB credentials in `config/app.php`
- Ensure DB user has create/alter privileges

### Versioned migration changed after apply

Do not edit old applied versioned files. Create a new migration file instead.

## Files involved

- `migrate.php` (migration runner)
- `run_migrations.cmd` (Windows one-command wrapper)
- `database/database/cavite_autos_dss.sql` (current importable database snapshot)
- `database/database.sql` (synced mirror snapshot)
- `database/migrations/` (versioned migrations)
- `database/repeatable/` (repeatable migrations)
