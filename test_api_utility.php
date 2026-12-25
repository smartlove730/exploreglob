<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;

$payload = [
    'template_id' => 14,
    'number' => '9023088887',
    'name' => 'John Doe',
    'file' => '/home/llovearoraa/web/postzy.webzy.co.in/public_html/exploreglob/test.pdf'
];

$request = Request::create('/api/v1/send-whatsapp-template', 'POST', $payload);
$response = app()->handle($request);
echo "Status: " . $response->getStatusCode() . "\n";
echo "Content: " . $response->getContent() . "\n";
