<?php

declare(strict_types=1);

$dashboardView = __DIR__ . '/../views/customer/dashboard.php';
$contents = @file_get_contents($dashboardView);

if ($contents === false) {
    fwrite(STDERR, "Could not read customer dashboard view.\n");
    exit(1);
}

$htmlClosingTagCount = substr_count(strtolower($contents), '</html>');
if ($htmlClosingTagCount !== 1) {
    fwrite(STDERR, "Customer dashboard view should contain exactly one closing </html> tag, found {$htmlClosingTagCount}.\n");
    exit(1);
}

$lastHtmlClose = strripos($contents, '</html>');
$trailingContent = $lastHtmlClose === false ? '' : substr($contents, $lastHtmlClose + strlen('</html>'));
if (trim($trailingContent) !== '') {
    fwrite(STDERR, "Customer dashboard view has unexpected trailing markup after </html>.\n");
    exit(1);
}

fwrite(STDOUT, "Customer dashboard integrity regression test passed.\n");
