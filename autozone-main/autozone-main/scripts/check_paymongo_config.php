<?php
require_once __DIR__ . '/../config/app.php';
echo "PAYMONGO_SECRET_KEY defined: " . (defined('PAYMONGO_SECRET_KEY') ? 'yes' : 'no') . PHP_EOL;
echo "PAYMONGO_SECRET_KEY value: '" . (defined('PAYMONGO_SECRET_KEY') ? PAYMONGO_SECRET_KEY : '') . "'" . PHP_EOL;
require_once __DIR__ . '/../app/Core/Autoloader.php';
use App\Services\PaymentGatewayService;
$gw = new PaymentGatewayService();
echo "gateway->isConfigured(): " . ($gw->isConfigured() ? 'true' : 'false') . PHP_EOL;
