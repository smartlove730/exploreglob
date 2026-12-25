<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$templates = App\Models\WhatsappTemplate::where('category', 'UTILITY')->get();
echo json_encode($templates->toArray(), JSON_PRETTY_PRINT);
