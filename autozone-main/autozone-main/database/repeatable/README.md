# Repeatable Migrations

Place idempotent SQL scripts here.

These files are re-applied automatically whenever their content changes.

Good fits:
- Views (`CREATE OR REPLACE VIEW`)
- Stored procedures (`CREATE OR REPLACE` style where supported)
- Safe idempotent scripts
