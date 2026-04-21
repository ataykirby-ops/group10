#!/usr/bin/env node

const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const chokidar = require('chokidar');
const dotenv = require('dotenv');
const mysql = require('mysql2/promise');
const yargsFactory = require('yargs/yargs');
const { hideBin } = require('yargs/helpers');

dotenv.config({ quiet: true });

const PROJECT_ROOT = path.resolve(__dirname, '..');
const MIGRATIONS_DIR = path.join(PROJECT_ROOT, 'database', 'migrations');
const REPEATABLE_DIR = path.join(PROJECT_ROOT, 'database', 'repeatable');

function getDbConfig() {
  return {
    host: process.env.DB_HOST || '127.0.0.1',
    port: Number(process.env.DB_PORT || 3306),
    user: process.env.DB_USER || 'root',
    password: process.env.DB_PASS || '',
    database: process.env.DB_NAME || 'cavite_auto_dss',
    multipleStatements: true,
  };
}

function ensureDir(dirPath) {
  if (!fs.existsSync(dirPath)) {
    fs.mkdirSync(dirPath, { recursive: true });
  }
}

function listSqlFiles(dirPath, relativePrefix = '') {
  ensureDir(dirPath);

  const entries = fs.readdirSync(dirPath, { withFileTypes: true });
  const files = [];

  for (const entry of entries) {
    const nextRelative = relativePrefix ? `${relativePrefix}/${entry.name}` : entry.name;
    const absolute = path.join(dirPath, entry.name);

    if (entry.isDirectory()) {
      files.push(...listSqlFiles(absolute, nextRelative));
      continue;
    }

    if (entry.isFile() && entry.name.toLowerCase().endsWith('.sql')) {
      files.push(nextRelative);
    }
  }

  return files.sort((a, b) => a.localeCompare(b));
}

function checksum(content) {
  return crypto.createHash('sha256').update(content, 'utf8').digest('hex');
}

async function withConnection(fn) {
  const connection = await mysql.createConnection(getDbConfig());
  try {
    await connection.query("SET NAMES utf8mb4");
    await ensureMigrationTable(connection);
    return await fn(connection);
  } finally {
    await connection.end();
  }
}

async function ensureMigrationTable(connection) {
  const sql = `
    CREATE TABLE IF NOT EXISTS schema_migrations (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      name VARCHAR(255) NOT NULL,
      type ENUM('versioned', 'repeatable') NOT NULL,
      checksum CHAR(64) NOT NULL,
      applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY uq_schema_migrations_name_type (name, type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  `;
  await connection.query(sql);
}

async function getAppliedMap(connection, type) {
  const [rows] = await connection.query(
    'SELECT name, checksum, applied_at FROM schema_migrations WHERE type = ? ORDER BY name ASC',
    [type]
  );
  const result = new Map();
  for (const row of rows) {
    result.set(row.name, row);
  }
  return result;
}

async function applySqlFile(connection, absolutePath) {
  const sql = fs.readFileSync(absolutePath, 'utf8').trim();
  if (!sql) {
    return false;
  }
  await connection.query(sql);
  return true;
}

async function syncVersioned(connection) {
  const files = listSqlFiles(MIGRATIONS_DIR);
  const applied = await getAppliedMap(connection, 'versioned');
  let appliedCount = 0;

  for (const file of files) {
    const absolutePath = path.join(MIGRATIONS_DIR, file);
    const content = fs.readFileSync(absolutePath, 'utf8');
    const fileChecksum = checksum(content);
    const existing = applied.get(file);

    if (existing) {
      if (existing.checksum !== fileChecksum) {
        throw new Error(
          `Versioned migration changed after apply: ${file}. Create a new migration instead of editing old ones.`
        );
      }
      continue;
    }

    const hasSql = await applySqlFile(connection, absolutePath);
    await connection.query(
      'INSERT INTO schema_migrations (name, type, checksum) VALUES (?, ?, ?)',
      [file, 'versioned', fileChecksum]
    );

    if (hasSql) {
      console.log(`[versioned] Applied ${file}`);
      appliedCount += 1;
    } else {
      console.log(`[versioned] Marked empty ${file}`);
    }
  }

  return appliedCount;
}

async function syncRepeatable(connection) {
  const files = listSqlFiles(REPEATABLE_DIR);
  const applied = await getAppliedMap(connection, 'repeatable');
  let appliedCount = 0;

  for (const file of files) {
    const absolutePath = path.join(REPEATABLE_DIR, file);
    const content = fs.readFileSync(absolutePath, 'utf8');
    const fileChecksum = checksum(content);
    const existing = applied.get(file);

    if (existing && existing.checksum === fileChecksum) {
      continue;
    }

    const hasSql = await applySqlFile(connection, absolutePath);
    await connection.query(
      `
      INSERT INTO schema_migrations (name, type, checksum)
      VALUES (?, 'repeatable', ?)
      ON DUPLICATE KEY UPDATE checksum = VALUES(checksum), applied_at = CURRENT_TIMESTAMP
      `,
      [file, fileChecksum]
    );

    if (hasSql) {
      const action = existing ? 'Re-applied' : 'Applied';
      console.log(`[repeatable] ${action} ${file}`);
      appliedCount += 1;
    } else {
      console.log(`[repeatable] Marked empty ${file}`);
    }
  }

  return appliedCount;
}

async function runSync() {
  return withConnection(async (connection) => {
    const versioned = await syncVersioned(connection);
    const repeatable = await syncRepeatable(connection);
    console.log(`Sync complete. Versioned applied: ${versioned}, Repeatable applied/re-applied: ${repeatable}`);
  });
}

async function runStatus() {
  return withConnection(async (connection) => {
    const versionedFiles = listSqlFiles(MIGRATIONS_DIR);
    const repeatableFiles = listSqlFiles(REPEATABLE_DIR);
    const versionedApplied = await getAppliedMap(connection, 'versioned');
    const repeatableApplied = await getAppliedMap(connection, 'repeatable');

    const pendingVersioned = [];
    const changedVersioned = [];
    const changedRepeatable = [];

    for (const file of versionedFiles) {
      const content = fs.readFileSync(path.join(MIGRATIONS_DIR, file), 'utf8');
      const fileChecksum = checksum(content);
      const existing = versionedApplied.get(file);
      if (!existing) {
        pendingVersioned.push(file);
      } else if (existing.checksum !== fileChecksum) {
        changedVersioned.push(file);
      }
    }

    for (const file of repeatableFiles) {
      const content = fs.readFileSync(path.join(REPEATABLE_DIR, file), 'utf8');
      const fileChecksum = checksum(content);
      const existing = repeatableApplied.get(file);
      if (!existing || existing.checksum !== fileChecksum) {
        changedRepeatable.push(file);
      }
    }

    console.log(`Pending versioned migrations: ${pendingVersioned.length}`);
    for (const file of pendingVersioned) {
      console.log(`  - ${file}`);
    }

    console.log(`Changed versioned migrations (invalid): ${changedVersioned.length}`);
    for (const file of changedVersioned) {
      console.log(`  - ${file}`);
    }

    console.log(`Changed/new repeatable migrations: ${changedRepeatable.length}`);
    for (const file of changedRepeatable) {
      console.log(`  - ${file}`);
    }
  });
}

function sanitizeMigrationName(name) {
  return name
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, '_')
    .replace(/^_+|_+$/g, '');
}

function buildTimestamp() {
  const d = new Date();
  const yyyy = d.getFullYear();
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  const dd = String(d.getDate()).padStart(2, '0');
  const hh = String(d.getHours()).padStart(2, '0');
  const mi = String(d.getMinutes()).padStart(2, '0');
  const ss = String(d.getSeconds()).padStart(2, '0');
  return `${yyyy}${mm}${dd}${hh}${mi}${ss}`;
}

function runCreate(name) {
  const safeName = sanitizeMigrationName(name || 'new_migration');
  const fileName = `${buildTimestamp()}_${safeName}.sql`;
  const target = path.join(MIGRATIONS_DIR, fileName);

  ensureDir(MIGRATIONS_DIR);
  const template = [
    '-- Versioned migration',
    '-- Do not edit after it has been applied',
    '',
    '-- Example:',
    '-- ALTER TABLE customers ADD COLUMN middle_name VARCHAR(100) NULL AFTER first_name;',
    '',
  ].join('\n');

  fs.writeFileSync(target, template, 'utf8');
  console.log(`Created ${target}`);
}

async function runBaseline(fileName) {
  if (!fileName) {
    throw new Error('Please provide a migration filename to baseline.');
  }

  const absolutePath = path.join(MIGRATIONS_DIR, fileName);
  if (!fs.existsSync(absolutePath)) {
    throw new Error(`Migration file not found: ${absolutePath}`);
  }

  const fileChecksum = checksum(fs.readFileSync(absolutePath, 'utf8'));

  return withConnection(async (connection) => {
    await connection.query(
      `
      INSERT INTO schema_migrations (name, type, checksum)
      VALUES (?, 'versioned', ?)
      ON DUPLICATE KEY UPDATE checksum = VALUES(checksum), applied_at = applied_at
      `,
      [fileName, fileChecksum]
    );
    console.log(`Baselined ${fileName}`);
  });
}

async function runWatch() {
  await runSync();

  let isSyncing = false;
  let syncQueued = false;

  const triggerSync = async () => {
    if (isSyncing) {
      syncQueued = true;
      return;
    }

    isSyncing = true;
    try {
      await runSync();
    } catch (error) {
      console.error(error.message || error);
    } finally {
      isSyncing = false;
      if (syncQueued) {
        syncQueued = false;
        await triggerSync();
      }
    }
  };

  const watcher = chokidar.watch([MIGRATIONS_DIR, REPEATABLE_DIR], {
    ignoreInitial: true,
    awaitWriteFinish: {
      stabilityThreshold: 300,
      pollInterval: 100,
    },
  });

  watcher.on('add', triggerSync);
  watcher.on('change', triggerSync);
  watcher.on('unlink', async (deletedPath) => {
    console.log(`File removed (not auto-reverted in DB): ${deletedPath}`);
  });

  console.log('Watching SQL files for changes...');
}

async function main() {
  const argv = yargsFactory(hideBin(process.argv))
    .scriptName('db-migrate')
    .command('sync', 'Apply pending versioned migrations and changed repeatable migrations')
    .command('watch', 'Watch migration SQL files and auto-sync on change')
    .command('status', 'Show migration sync status')
    .command('create <name>', 'Create a new timestamped versioned migration file')
    .command('baseline <file>', 'Mark an existing migration as already applied')
    .demandCommand(1, 'Provide a command: sync, watch, status, create, baseline')
    .help()
    .strict()
    .parse();

  const command = argv._[0];

  if (command === 'sync') {
    await runSync();
    return;
  }

  if (command === 'watch') {
    await runWatch();
    return;
  }

  if (command === 'status') {
    await runStatus();
    return;
  }

  if (command === 'create') {
    runCreate(argv.name);
    return;
  }

  if (command === 'baseline') {
    await runBaseline(argv.file);
    return;
  }

  throw new Error(`Unsupported command: ${command}`);
}

main().catch((error) => {
  console.error(error.message || error);
  process.exit(1);
});
