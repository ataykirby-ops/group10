<?php

declare(strict_types=1);

$controllerPath = __DIR__ . '/../app/Controllers/Api/SearchController.php';
$shopPlaceholder = __DIR__ . '/../assets/images/placeholders/shop.svg';
$supplyPlaceholder = __DIR__ . '/../assets/images/placeholders/supply.svg';

$contents = @file_get_contents($controllerPath);
if ($contents === false) {
    fwrite(STDERR, "Could not read SearchController.\n");
    exit(1);
}

if (strpos($contents, "/assets/images/placeholders/shop.png") !== false) {
    fwrite(STDERR, "SearchController still uses a root-relative shop placeholder path.\n");
    exit(1);
}

if (strpos($contents, "/assets/images/placeholders/supply.png") !== false) {
    fwrite(STDERR, "SearchController still uses a root-relative supply placeholder path.\n");
    exit(1);
}

if (strpos($contents, "images/placeholders/shop.svg") === false) {
    fwrite(STDERR, "SearchController should reference the shop SVG placeholder asset.\n");
    exit(1);
}

if (strpos($contents, "images/placeholders/supply.svg") === false) {
    fwrite(STDERR, "SearchController should reference the supply SVG placeholder asset.\n");
    exit(1);
}

if (strpos($contents, "assetUrl(") === false) {
    fwrite(STDERR, "SearchController should use assetUrl() for placeholder fallbacks.\n");
    exit(1);
}

if (!is_file($shopPlaceholder)) {
    fwrite(STDERR, "Shop placeholder asset is missing.\n");
    exit(1);
}

if (!is_file($supplyPlaceholder)) {
    fwrite(STDERR, "Supply placeholder asset is missing.\n");
    exit(1);
}

fwrite(STDOUT, "Search API fallback asset regression test passed.\n");
