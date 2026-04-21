<?php

declare(strict_types=1);

$root = realpath(__DIR__ . '/..');
if ($root === false) {
    fwrite(STDERR, "Could not resolve repository root.\n");
    exit(1);
}

$legacyBrandToken = implode('', ['N', 'C', 'S', 'T']);
$legacyBrandPattern = '/(?<![A-Za-z0-9_])' . preg_quote($legacyBrandToken, '/') . '(?![A-Za-z0-9_])/i';
$ignoredPathSegments = [
    DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'node_modules' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . '.playwright-cli' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'output' . DIRECTORY_SEPARATOR,
];
$allowedExtensions = [
    'php',
    'md',
    'txt',
    'json',
    'sql',
    'js',
    'css',
    'cmd',
    'xml',
    'yml',
    'yaml',
    'env',
    'example',
];

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

$matches = [];

foreach ($iterator as $fileInfo) {
    if (!$fileInfo->isFile()) {
        continue;
    }

    $path = $fileInfo->getPathname();
    foreach ($ignoredPathSegments as $ignoredPathSegment) {
        if (strpos($path, $ignoredPathSegment) !== false) {
            continue 2;
        }
    }

    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($extension === '' || !in_array($extension, $allowedExtensions, true)) {
        continue;
    }

    $contents = @file($path);
    if ($contents === false) {
        $matches[] = 'Unreadable file: ' . $path;
        continue;
    }

    foreach ($contents as $lineNumber => $line) {
        if (!preg_match($legacyBrandPattern, $line)) {
            continue;
        }

        $matches[] = sprintf(
            '%s:%d:%s',
            str_replace($root . DIRECTORY_SEPARATOR, '', $path),
            $lineNumber + 1,
            trim($line)
        );
    }
}

if ($matches !== []) {
    fwrite(STDERR, "Found forbidden legacy brand references:\n");
    foreach ($matches as $match) {
        fwrite(STDERR, ' - ' . $match . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "No legacy brand references found.\n");
