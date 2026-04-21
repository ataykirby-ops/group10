<?php

declare(strict_types=1);

$viewPath = __DIR__ . '/../views/admin/settings_roles.php';
$contents = @file_get_contents($viewPath);

if ($contents === false) {
    fwrite(STDERR, "Could not read settings roles view.\n");
    exit(1);
}

if (strpos($contents, 'id="staffPassword" name="password" type="password" minlength="8" autocomplete="new-password" required') === false) {
    fwrite(STDERR, "Staff password field should declare autocomplete=\"new-password\".\n");
    exit(1);
}

if (strpos($contents, 'id="staffEmail" name="email" type="email" autocomplete="username" required') === false) {
    fwrite(STDERR, "Staff email field should declare autocomplete=\"username\".\n");
    exit(1);
}

if (strpos($contents, '<form id="deleteStaffForm">') === false) {
    fwrite(STDERR, "Delete staff confirmation password should be wrapped in a form.\n");
    exit(1);
}

if (strpos($contents, 'id="deleteStaffUsername" type="text" autocomplete="username"') === false) {
    fwrite(STDERR, "Delete staff confirmation form should provide a username field for password-manager accessibility.\n");
    exit(1);
}

fwrite(STDOUT, "Settings roles password form regression test passed.\n");
