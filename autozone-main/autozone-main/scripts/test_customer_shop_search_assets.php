<?php

declare(strict_types=1);

$pagePath = __DIR__ . '/../legacy_modules/customer_shops_search.php';
$assetPath = __DIR__ . '/../assets/images/placeholders/shop.svg';

$contents = @file_get_contents($pagePath);
if ($contents === false) {
    fwrite(STDERR, "Could not read customer shop search page.\n");
    exit(1);
}

if (strpos($contents, "/assets/images/placeholders/shop.png") !== false) {
    fwrite(STDERR, "Customer shop search page still uses a root-relative placeholder asset path.\n");
    exit(1);
}

if (strpos($contents, "base_url('assets/images/placeholders/shop.svg')") === false) {
    fwrite(STDERR, "Customer shop search page should use base_url() for the placeholder asset.\n");
    exit(1);
}

if (!is_file($assetPath)) {
    fwrite(STDERR, "Customer shop search placeholder asset is missing.\n");
    exit(1);
}

fwrite(STDOUT, "Customer shop search asset regression test passed.\n");
