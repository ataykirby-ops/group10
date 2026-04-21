<?php

declare(strict_types=1);

$pagePath = __DIR__ . '/../legacy_modules/customer_book_service.php';
$contents = @file_get_contents($pagePath);

if ($contents === false) {
    fwrite(STDERR, "Could not read customer booking page.\n");
    exit(1);
}

if (strpos($contents, 'updateAvailableServices()') !== false) {
    fwrite(STDERR, "Customer booking page still references removed updateAvailableServices() handler.\n");
    exit(1);
}

if (strpos($contents, "addEventListener('change', onShopChanged)") === false) {
    fwrite(STDERR, "Customer booking page should bind shop changes through onShopChanged().\n");
    exit(1);
}

fwrite(STDOUT, "Customer booking form handler regression test passed.\n");
