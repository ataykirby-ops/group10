# Automatic Database Sync (XAMPP MySQL/MariaDB)

This project now includes a migration-based database sync system using Node.js.

## Recommended Architecture

Use a **hybrid migration strategy**:

1. **Versioned migrations** (`database/migrations`)
- One-time SQL files for schema history.
- Applied exactly once and tracked in `schema_migrations` table.
- Prevents duplicate table/column/index creation from re-running old files.

2. **Repeatable migrations** (`database/repeatable`)
- Re-applied automatically when file content changes.
- Good for idempotent SQL (views/procedures/safe scripts).

3. **Watcher for local development**
- Watches `.sql` files and runs sync on save.
- Gives near-automatic schema updates while developing.

## Required Tools/Libraries

- Node.js + pnpm
- XAMPP MySQL/MariaDB
- npm packages:
  - `mysql2`
  - `chokidar`
  - `dotenv`
  - `yargs`

## Folder Structure

- `scripts/db-migrate.js` - migration CLI
- `database/migrations/*.sql` - versioned migrations (one-time)
- `database/repeatable/*.sql` - repeatable migrations (re-run on change)
- `.env` - local DB connection values
- `.env.example` - sample environment config

## Step-by-Step Setup

1. Copy environment file:

```powershell
Copy-Item .env.example .env
```

2. Edit `.env` to match XAMPP MySQL:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_USER=root
DB_PASS=
DB_NAME=cavite_auto_dss
```

3. Check migration status:

```powershell
pnpm db:status
```

4. Apply pending migrations:

```powershell
pnpm db:sync
```

5. Start automatic sync watcher:

```powershell
pnpm db:watch
```

## Full Working Usage Example

Create a migration file:

```powershell
pnpm db:create add_customer_email_index
```

Edit the created file in `database/migrations`, example SQL:

```sql
ALTER TABLE customers
ADD INDEX idx_customers_email (email);
```

Apply it:

```powershell
pnpm db:sync
```

For repeatable objects, create a file in `database/repeatable`, example:

```sql
CREATE OR REPLACE VIEW v_customer_orders AS
SELECT c.id AS customer_id, c.first_name, c.last_name, COUNT(b.id) AS bookings
FROM customers c
LEFT JOIN bookings b ON b.customer_id = c.id
GROUP BY c.id, c.first_name, c.last_name;
```

When this file changes, `pnpm db:watch` re-applies it automatically.

## Baseline Existing Database (important for current projects)

If your local XAMPP DB already has tables and you are introducing migrations now:

1. Put your existing schema SQL file into `database/migrations` with timestamped filename.
2. Mark it as already applied (without executing it):

```powershell
pnpm db:baseline -- 20260315090000_initial_schema.sql
```

This avoids duplicate table creation errors and starts tracking safely.

## Commands

- `pnpm db:status` - show pending/changed migrations
- `pnpm db:sync` - apply pending versioned + changed repeatable migrations
- `pnpm db:watch` - auto-sync on SQL file changes
- `pnpm db:create -- <name>` - create timestamped migration file
- `pnpm db:baseline -- <filename.sql>` - mark a versioned migration as already applied

## Safety Rules

- Never edit an already applied versioned migration.
- Add a new versioned file for each schema change.
- Keep repeatable scripts idempotent (`CREATE OR REPLACE`, `DROP IF EXISTS`, etc.).
