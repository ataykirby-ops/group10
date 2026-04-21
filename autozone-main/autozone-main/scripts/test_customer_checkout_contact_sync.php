<?php

declare(strict_types=1);

$submitHandler = __DIR__ . '/../legacy_modules/modules/customer_checkout_submit.php';
$confirmationPage = __DIR__ . '/../legacy_modules/customer_order_confirmation.php';

$submitContents = @file_get_contents($submitHandler);
if ($submitContents === false) {
    fwrite(STDERR, "Could not read customer checkout submit handler.\n");
    exit(1);
}

if (strpos($submitContents, "\$_POST['delivery_phone']") === false) {
    fwrite(STDERR, "Checkout submit handler should read delivery_phone from the form.\n");
    exit(1);
}

if (strpos($submitContents, 'UPDATE customers SET') === false) {
    fwrite(STDERR, "Checkout submit handler should sync checkout contact fields back to the customer profile.\n");
    exit(1);
}

$confirmationContents = @file_get_contents($confirmationPage);
if ($confirmationContents === false) {
    fwrite(STDERR, "Could not read customer order confirmation page.\n");
    exit(1);
}

if (strpos($confirmationContents, 'Not provided') === false) {
    fwrite(STDERR, "Order confirmation page should show a fallback when a phone number is unavailable.\n");
    exit(1);
}

fwrite(STDOUT, "Customer checkout contact sync regression test passed.\n");
