#!/usr/bin/env node

const fs = require('fs');
const path = require('path');

const TARGET_METHODS = ['prepare', 'query', 'execute', 'fetch', 'fetchAll'];
const IGNORED_DIRS = new Set(['vendor', 'node_modules', '.git']);
const LEGACY_DB_BOOTSTRAP_PATTERNS = [
  /config\/db\.php/i,
  /legacy_modules\/config\/db\.php/i,
  /includes\/db\.php/i,
  /(^|\/)db\.php$/i,
];

function parseArgs(argv) {
  const args = argv.slice(2);
  let rootDir = '.';
  let suggestRefactor = false;
  let json = false;

  for (const arg of args) {
    if (arg === '--suggest-refactor') {
      suggestRefactor = true;
      continue;
    }

    if (arg === '--json') {
      json = true;
      continue;
    }

    if (!arg.startsWith('-') && rootDir === '.') {
      rootDir = arg;
    }
  }

  return {
    rootDir: path.resolve(process.cwd(), rootDir),
    suggestRefactor,
    json,
  };
}

function shouldIgnoreDir(dirName) {
  return IGNORED_DIRS.has(dirName);
}

function walkPhpFiles(rootDir) {
  const files = [];

  function walk(current) {
    const entries = fs.readdirSync(current, { withFileTypes: true });

    for (const entry of entries) {
      const fullPath = path.join(current, entry.name);

      if (entry.isDirectory()) {
        if (shouldIgnoreDir(entry.name)) {
          continue;
        }
        walk(fullPath);
        continue;
      }

      if (entry.isFile() && entry.name.toLowerCase().endsWith('.php')) {
        files.push(fullPath);
      }
    }
  }

  walk(rootDir);
  return files;
}

function escapeRegex(str) {
  return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function normalizeVar(rawVar) {
  return rawVar.replace(/\s+/g, '');
}

function buildFixSuggestion(variable, method) {
  if (variable.startsWith('$this->')) {
    return 'Ensure database connection is injected in constructor and assigned before use.';
  }

  if (variable === '$db' || variable === '$conn' || variable === '$connection') {
    return `Initialize ${variable} with new PDO(...) or Database::getConnection() before calling ${method}().`;
  }

  return `Ensure ${variable} is assigned to a valid PDO connection before calling ${method}().`;
}

function findAssignments(lines) {
  const assignments = new Map();

  function addAssignment(variable, lineNumber) {
    if (!assignments.has(variable)) {
      assignments.set(variable, []);
    }
    assignments.get(variable).push(lineNumber);
  }

  for (let i = 0; i < lines.length; i += 1) {
    const line = lines[i];

    const fnDeclMatch = line.match(/function\s+\w+\s*\(([^)]*)\)/i);
    if (fnDeclMatch) {
      const params = fnDeclMatch[1]
        .split(',')
        .map((p) => p.trim())
        .filter(Boolean);

      for (const param of params) {
        const varMatch = param.match(/(\$\w+)/);
        if (varMatch) {
          addAssignment(normalizeVar(varMatch[1]), i + 1);
        }
      }
    }

    const matches = [
      ...line.matchAll(/(\$this->\w+|\$\w+)\s*=\s*new\s+PDO\s*\(/g),
      ...line.matchAll(/(\$this->\w+|\$\w+)\s*=\s*[A-Za-z_\\][A-Za-z0-9_\\]*::getConnection\s*\(/g),
      ...line.matchAll(/(\$this->\w+|\$\w+)\s*=\s*\$\w+\s*->\s*getConnection\s*\(/g),
      ...line.matchAll(/(\$this->db|\$this->conn|\$this->connection)\s*=\s*[^;]+;/g),
    ];

    for (const match of matches) {
      const variable = normalizeVar(match[1]);
      addAssignment(variable, i + 1);
    }
  }

  return assignments;
}

function hasPriorAssignment(assignments, variable, lineNumber) {
  const lines = assignments.get(variable);
  if (!lines || lines.length === 0) {
    return false;
  }
  return lines.some((n) => n < lineNumber);
}

function hasAnyAssignment(assignments, variable) {
  const lines = assignments.get(variable);
  return Boolean(lines && lines.length > 0);
}

function normalizePathForMatch(rawPath) {
  return rawPath.replace(/\\/g, '/').toLowerCase();
}

function hasLegacyDbBootstrap(source) {
  const normalizedSource = normalizePathForMatch(source);

  const hasIncludeDb =
    /(?:require|require_once|include|include_once)\b[^;\n]*config\/db\.php/i.test(normalizedSource) ||
    /(?:require|require_once|include|include_once)\b[^;\n]*db\.php/i.test(normalizedSource) ||
    /config\/db\.php/i.test(normalizedSource);

  if (!hasIncludeDb) {
    return false;
  }

  const candidateMatches = normalizedSource.match(/[^\s'\"]*db\.php/g) || [];
  return candidateMatches.some((candidate) =>
    LEGACY_DB_BOOTSTRAP_PATTERNS.some((pattern) => pattern.test(candidate))
  );
}

function classUsesModelBase(source) {
  return /class\s+\w+\s+extends\s+Model\b/i.test(source);
}

function constructorCallsParent(source) {
  const ctor = constructorBlock(source);
  if (!ctor) {
    return true;
  }
  return /parent::__construct\s*\(/i.test(ctor);
}

function scanDbCalls(filePath, rootDir) {
  const source = fs.readFileSync(filePath, 'utf8');
  const lines = source.split(/\r?\n/);
  const findings = [];
  const assignments = findAssignments(lines);
  const hasBootstrapInclude = hasLegacyDbBootstrap(source);
  const modelBaseInit = classUsesModelBase(source) && constructorCallsParent(source);
  const methodRegex = TARGET_METHODS.join('|');
  const callPattern = new RegExp(`(\\$this->\\w+|\\$\\w+)\\s*->\\s*(${methodRegex})\\s*\\(`, 'g');

  for (let i = 0; i < lines.length; i += 1) {
    const line = lines[i];
    const trimmed = line.trim();

    if (trimmed.startsWith('//') || trimmed.startsWith('#') || trimmed.startsWith('*')) {
      continue;
    }

    const calls = [...line.matchAll(callPattern)];

    for (const call of calls) {
      const variable = normalizeVar(call[1]);
      const method = call[2];

      const looksLikeDbVar =
        /^\$this->(db|conn|connection|pdo)$/i.test(variable) ||
        /^\$(db|conn|connection|pdo)$/i.test(variable);

      if (!looksLikeDbVar) {
        continue;
      }

      const priorAssigned = hasPriorAssignment(assignments, variable, i + 1);
      const assignedSomewhere = hasAnyAssignment(assignments, variable);

      const implicitAssigned =
        (hasBootstrapInclude && /^\$(conn|db|connection|pdo)$/i.test(variable)) ||
        (modelBaseInit && /^\$this->(db|conn|connection|pdo)$/i.test(variable));

      if (!priorAssigned && !implicitAssigned) {
        const relative = path.relative(rootDir, filePath).split(path.sep).join('/');
        const reason = assignedSomewhere
          ? `${variable} is assigned, but not before this call`
          : `${variable} may be NULL`;

        findings.push({
          type: 'db-call-risk',
          file: relative,
          line: i + 1,
          code: trimmed,
          problem: reason,
          suggestion: buildFixSuggestion(variable, method),
        });
      }
    }
  }

  return { findings, source, lines };
}

function constructorBlock(source) {
  const ctorMatch = source.match(/function\s+__construct\s*\([^)]*\)\s*\{/i);
  if (!ctorMatch) {
    return null;
  }

  const start = source.indexOf(ctorMatch[0]);
  if (start < 0) {
    return null;
  }

  let depth = 0;
  let end = -1;
  for (let i = start; i < source.length; i += 1) {
    const ch = source[i];
    if (ch === '{') {
      depth += 1;
    } else if (ch === '}') {
      depth -= 1;
      if (depth === 0) {
        end = i;
        break;
      }
    }
  }

  if (end < 0) {
    return null;
  }

  return source.slice(start, end + 1);
}

function hasDbUsage(source) {
  return /(\$this->db|\$db|\$conn|\$connection|\$pdo)\s*->\s*(prepare|query|execute|fetch|fetchAll)\s*\(/i.test(source);
}

function isModelFile(relativePath, source) {
  return /Model\.php$/i.test(relativePath) || /class\s+\w*Model\b/i.test(source) || /\/Models\//.test(relativePath);
}

function scanModelConstructor(filePath, rootDir, source) {
  const relative = path.relative(rootDir, filePath).split(path.sep).join('/');

  if (!isModelFile(relative, source) || !hasDbUsage(source)) {
    return [];
  }

  const findings = [];

  if (classUsesModelBase(source) && constructorCallsParent(source)) {
    return findings;
  }

  const ctor = constructorBlock(source);

  if (!ctor) {
    findings.push({
      type: 'missing-constructor-db-init',
      file: relative,
      line: 1,
      code: 'class ...',
      problem: 'Model uses database calls but has no constructor',
      suggestion:
        'Add constructor injection: public function __construct($db) { $this->db = $db; }',
    });
    return findings;
  }

  const initializesDb =
    /\$this->(db|conn|connection|pdo)\s*=\s*\$\w+/i.test(ctor) ||
    /\$this->(db|conn|connection|pdo)\s*=\s*new\s+PDO\s*\(/i.test(ctor) ||
    /\$this->(db|conn|connection|pdo)\s*=\s*[A-Za-z_\\][A-Za-z0-9_\\]*::getConnection\s*\(/i.test(ctor);

  if (!initializesDb) {
    const ctorLine = source.slice(0, source.indexOf(ctor)).split(/\r?\n/).length;
    findings.push({
      type: 'constructor-missing-db-assignment',
      file: relative,
      line: ctorLine,
      code: 'function __construct(...) { ... }',
      problem: 'Constructor exists but does not initialize database connection property',
      suggestion:
        'Set $this->db (or equivalent) in constructor using injected dependency or Database::getConnection().',
    });
  }

  return findings;
}

function printFinding(finding, suggestRefactor) {
  console.log(`FILE: ${finding.file}`);
  console.log(`LINE: ${finding.line}`);
  console.log(`CODE: ${finding.code}`);
  console.log(`PROBLEM: ${finding.problem}`);
  console.log(`SUGGESTION: ${finding.suggestion}`);

  if (suggestRefactor) {
    console.log('REFACTOR: Consider replacing direct connection handling with Database::getConnection() and constructor injection.');
  }

  console.log('---');
}

function buildCentralizedDbRefactorGuide() {
  return [
    'Optional centralized Database refactor recommendation:',
    '1) Create a single Database provider class.',
    '2) Inject connection into models/services from controller/container.',
    '3) Remove ad-hoc new PDO() usage from business classes.',
    '',
    'Example:',
    'class Database {',
    '    private static $connection = null;',
    '',
    '    public static function getConnection(): PDO {',
    '        if (self::$connection === null) {',
    '            self::$connection = new PDO(/* DSN, user, pass */);',
    '            self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);',
    '        }',
    '        return self::$connection;',
    '    }',
    '}',
    '',
    'Then inject into models:',
    'public function __construct(PDO $db) {',
    '    $this->db = $db;',
    '}',
  ].join('\n');
}

function run() {
  const args = parseArgs(process.argv);

  if (!fs.existsSync(args.rootDir) || !fs.statSync(args.rootDir).isDirectory()) {
    console.error(`Invalid project directory: ${args.rootDir}`);
    process.exit(1);
  }

  const phpFiles = walkPhpFiles(args.rootDir);
  const findings = [];

  for (const file of phpFiles) {
    const dbScan = scanDbCalls(file, args.rootDir);
    findings.push(...dbScan.findings);
    findings.push(...scanModelConstructor(file, args.rootDir, dbScan.source));
  }

  if (args.json) {
    const payload = {
      scannedRoot: args.rootDir,
      scannedPhpFiles: phpFiles.length,
      findings: findings.length,
      details: findings,
    };
    console.log(JSON.stringify(payload, null, 2));
    return;
  }

  console.log('DB NULL RISK SCAN REPORT');
  console.log(`Scanned directory: ${args.rootDir}`);
  console.log(`PHP files scanned: ${phpFiles.length}`);
  console.log(`Potential risks found: ${findings.length}`);
  console.log('====================================');

  for (const finding of findings) {
    printFinding(finding, args.suggestRefactor);
  }

  const byType = findings.reduce((acc, finding) => {
    acc[finding.type] = (acc[finding.type] || 0) + 1;
    return acc;
  }, {});

  console.log('SUMMARY');
  console.log(`- db-call-risk: ${byType['db-call-risk'] || 0}`);
  console.log(`- missing-constructor-db-init: ${byType['missing-constructor-db-init'] || 0}`);
  console.log(`- constructor-missing-db-assignment: ${byType['constructor-missing-db-assignment'] || 0}`);

  if (args.suggestRefactor) {
    console.log('');
    console.log(buildCentralizedDbRefactorGuide());
  }
}

try {
  run();
} catch (error) {
  console.error(`Scan failed: ${error.message || error}`);
  process.exit(1);
}
