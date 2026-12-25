<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;

// 1. Test AUTHENTICATION template with name and otp
$payloadAuth = [
    'template_id' => 15,
    'number' => '9023088887',
    'name' => 'John Doe Auth',
    'otp' => '987654'
];

$requestAuth = Request::create('/api/v1/send-whatsapp-template', 'POST', $payloadAuth);
$responseAuth = app()->handle($requestAuth);
echo "Auth Status: " . $responseAuth->getStatusCode() . "\n";
echo "Auth Content: " . $responseAuth->getContent() . "\n";

// 2. Test UTILITY template with name and file
$payloadUtil = [
    'template_id' => 14,
    'number' => '9023088887',
    'name' => 'John Doe Util',
    'file' => '/home/llovearoraa/web/postzy.webzy.co.in/public_html/exploreglob/test.pdf'
];

$requestUtil = Request::create('/api/v1/send-whatsapp-template', 'POST', $payloadUtil);
$responseUtil = app()->handle($requestUtil);
echo "Util Status: " . $responseUtil->getStatusCode() . "\n";
echo "Util Content: " . $responseUtil->getContent() . "\n";
