# Versioned Migrations

Place one-time schema migrations in this folder.

Rules:
- Use timestamp prefix: `YYYYMMDDHHMMSS_name.sql`
- Do not edit files after they are applied
- Add new files for new schema changes

Example file name:
- `20260315093000_add_index_to_customers_email.sql`

## PHP Migrator (Portable Setup)

You can run all pending migrations with a single command:

- `C:\xampp\htdocs\jc\run_migrations.cmd`
- or `php migrate.php up`

Browser support:

- `/jc/migrate.php?action=up`

Useful actions:

- `php migrate.php status`
- `php migrate.php up --seed`
- `php migrate.php rollback --steps=1`

Rollback convention:

- Add a companion file with the same name plus `.down.sql`
- Example: `20260324103000_add_operations_integration_tables.down.sql`

Notes:

- Applied migrations are tracked in `schema_migrations` to prevent duplicates.
- Versioned migrations must not be edited after they are applied.
