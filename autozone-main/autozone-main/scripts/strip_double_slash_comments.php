<?php


$apply = in_array('--apply', $argv);

$root = realpath(__DIR__ . '/..');
$skipDirs = ['.git', 'node_modules', 'vendor', 'scripts/strip_comments_backup'];
$exts = ['php','js','css','html','htm','json','txt','xml','inc','svg','shtml','map','md'];

function shouldProcess($file)
{
    global $exts;
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    return in_array(strtolower($ext), $exts);
}

function stripLine($line)
{
    $len = strlen($line);
    $in_single = $in_double = $in_back = false;
    $escaped = false;
    for ($i = 0; $i < $len; $i++) {
        $ch = $line[$i];
        if ($escaped) {
            $escaped = false;
            continue;
        }
        if ($ch === "\\") {
            $escaped = true;
            continue;
        }
        if ($ch === "'" && !$in_double && !$in_back) {
            $in_single = !$in_single;
            continue;
        }
        if ($ch === '"' && !$in_single && !$in_back) {
            $in_double = !$in_double;
            continue;
        }
        if ($ch === '`' && !$in_single && !$in_double) {
            $in_back = !$in_back;
            continue;
        }

        if ($ch === '/' && ($i + 1) < $len && $line[$i+1] === '/' && !$in_single && !$in_double && !$in_back) {
            $before = substr($line, max(0, $i-8), 8);
            if (preg_match('#(https?:|ftp:)$#i', $before)) {
                continue;
            }
            return rtrim(substr($line, 0, $i)) . PHP_EOL;
        }
    }
    return $line;
}

$changedFiles = 0;
$modified = [];

$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
foreach ($it as $fileinfo) {
    if ($fileinfo->isDir()) continue;
    $path = $fileinfo->getPathname();
    $relative = substr($path, strlen($root) + 1);

    foreach ($skipDirs as $d) {
        if (stripos($relative, $d . DIRECTORY_SEPARATOR) === 0) {
            continue 2;
        }
    }

    if (!shouldProcess($path)) continue;

    $orig = file_get_contents($path);
    $lines = preg_split('/\r?\n/', $orig);
    $outLines = [];
    $changed = false;
    foreach ($lines as $ln) {
        $new = stripLine($ln . "\n");
        $new = preg_replace('/\r?\n$/', '', $new);
        $outLines[] = $new;
        if ($new !== $ln) $changed = true;
    }

    if ($changed) {
        $changedFiles++;
        $modified[] = $relative;
        echo ($apply ? '[APPLY] ' : '[DRY-RUN] ') . $relative . PHP_EOL;
        if ($apply) {
            $bakDir = __DIR__ . '/strip_comments_backup/' . dirname($relative);
            if (!is_dir($bakDir)) mkdir($bakDir, 0777, true);
            $bakPath = __DIR__ . '/strip_comments_backup/' . $relative . '.bak';
            file_put_contents($bakPath, $orig);
            file_put_contents($path, implode(PHP_EOL, $outLines));
        }
    }
}

echo "\nProcessed files: " . $changedFiles . PHP_EOL;
if (!$apply) echo "Run with --apply to modify files (backups saved in scripts/strip_comments_backup/)." . PHP_EOL;

?>
